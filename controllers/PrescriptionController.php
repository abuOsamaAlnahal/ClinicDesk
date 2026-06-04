<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once MODELS_PATH . '/PrescriptionModel.php';
require_once MODELS_PATH . '/AppointmentModel.php';
require_once MODELS_PATH . '/DoctorModel.php';

class PrescriptionController
{
    private const MAX_DIAGNOSIS   = 5000;
    private const MAX_MEDICATIONS = 5000;
    private const MAX_NOTES       = 5000;

    private PrescriptionModel $prescriptions;
    private AppointmentModel $appointments;
    private DoctorModel $doctors;

    public function __construct()
    {
        $this->prescriptions = new PrescriptionModel();
        $this->appointments = new AppointmentModel();
        $this->doctors = new DoctorModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin', 'doctor', 'patient');

        $user = Auth::currentUser();
        $role = Auth::role();
        $uid  = (int) ($user['id'] ?? 0);

        if ($role === 'patient') {
            $prescriptions = $this->prescriptions->getByPatient($uid);
        } elseif ($role === 'doctor') {
            $profile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
            $prescriptions = $profile > 0 ? $this->prescriptions->getByDoctor($profile) : [];
        } else {
            $prescriptions = $this->prescriptions->getAll();
        }

        require VIEWS_PATH . '/prescriptions/index.php';
    }

    public function create(): void
    {
        Auth::requireRole('doctor');

        $appointmentId = (int) ($_GET['appointment_id'] ?? 0);
        $appt = $this->requireOwnedCompletedAppointment($appointmentId);

        if ($this->prescriptions->findByAppointmentId($appointmentId) !== null) {
            set_flash('error', 'This appointment already has a prescription.');
            redirect('index.php?page=prescriptions');
        }

        $user = Auth::currentUser();
        require VIEWS_PATH . '/prescriptions/create.php';
    }

    public function store(): void
    {
        Auth::requireRole('doctor');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=prescriptions');
        }

        $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
        $this->requireOwnedCompletedAppointment($appointmentId);

        if ($this->prescriptions->findByAppointmentId($appointmentId) !== null) {
            set_flash('error', 'This appointment already has a prescription.');
            redirect('index.php?page=prescriptions');
        }

        $fields = $this->collectFields();
        if (isset($fields['error'])) {
            set_flash('error', $fields['error']);
            redirect('index.php?page=prescriptions&action=create&appointment_id=' . $appointmentId);
        }

        $upload = $this->handleUpload();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=prescriptions&action=create&appointment_id=' . $appointmentId);
        }

        try {
            $this->prescriptions->create([
                'appointment_id' => $appointmentId,
                'diagnosis'      => $fields['data']['diagnosis'],
                'medications'    => $fields['data']['medications'],
                'notes'          => $fields['data']['notes'],
                'file_path'      => $upload['file'],
            ]);
        } catch (\Throwable $e) {
            if ($upload['file'] !== null) {
                $this->deleteStoredFile($upload['file']);
            }
            set_flash('error', 'Could not save the prescription. Please try again.');
            redirect('index.php?page=prescriptions&action=create&appointment_id=' . $appointmentId);
        }

        set_flash('success', 'Prescription saved.');
        redirect('index.php?page=prescriptions');
    }

    public function edit(): void
    {
        Auth::requireRole('doctor');

        $id    = (int) ($_GET['id'] ?? 0);
        $presc = $this->requireOwnedPrescription($id);

        $user = Auth::currentUser();
        require VIEWS_PATH . '/prescriptions/edit.php';
    }

    public function update(): void
    {
        Auth::requireRole('doctor');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=prescriptions');
        }

        $id    = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $presc = $this->requireOwnedPrescription($id);

        $fields = $this->collectFields();
        if (isset($fields['error'])) {
            set_flash('error', $fields['error']);
            redirect('index.php?page=prescriptions&action=edit&id=' . $id);
        }

        $upload = $this->handleUpload();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=prescriptions&action=edit&id=' . $id);
        }

        $data = [
            'diagnosis'   => $fields['data']['diagnosis'],
            'medications' => $fields['data']['medications'],
            'notes'       => $fields['data']['notes'],
        ];

        if ($upload['file'] !== null) {
            $data['file_path'] = $upload['file'];
        }

        try {
            $this->prescriptions->update($id, $data);
        } catch (\Throwable $e) {
            if ($upload['file'] !== null) {
                $this->deleteStoredFile($upload['file']);
            }
            set_flash('error', 'Could not update the prescription. Please try again.');
            redirect('index.php?page=prescriptions&action=edit&id=' . $id);
        }

        if ($upload['file'] !== null && !empty($presc['file_path'])) {
            $this->deleteStoredFile((string) $presc['file_path']);
        }

        set_flash('success', 'Prescription updated.');
        redirect('index.php?page=prescriptions');
    }

    public function download(): void
    {
        Auth::requireRole('admin', 'doctor', 'patient');

        $id = (int) ($_GET['id'] ?? 0);
        $presc = $id > 0 ? $this->prescriptions->findById($id) : null;
        if ($presc === null || !$this->canAccess($presc)) {
            http_response_code(404);
            require VIEWS_PATH . '/errors/404.php';
            exit;
        }

        if (empty($presc['file_path'])) {
            set_flash('error', 'No file is attached to this prescription.');
            redirect('index.php?page=prescriptions');
        }

        $stored  = basename((string) $presc['file_path']);
        $baseDir = realpath(PRESCRIPTION_UPLOAD_PATH);
        $full    = realpath(PRESCRIPTION_UPLOAD_PATH . DIRECTORY_SEPARATOR . $stored);

        if ($baseDir === false || $full === false
            || strncmp($full, $baseDir . DIRECTORY_SEPARATOR, strlen($baseDir) + 1) !== 0
            || !is_file($full)) {
            set_flash('error', 'The prescription file could not be found.');
            redirect('index.php?page=prescriptions');
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="prescription-' . (int) $presc['id'] . '.pdf"');
        header('Content-Length: ' . (string) filesize($full));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($full);
        exit;
    }

    private function requireOwnedCompletedAppointment(int $appointmentId): array
    {
        $uid     = (int) (Auth::currentUser()['id'] ?? 0);
        $profile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
        $appt    = $appointmentId > 0 ? $this->appointments->findById($appointmentId) : null;

        if ($appt === null || $profile <= 0 || (int) $appt['doctor_id'] !== $profile) {
            set_flash('error', 'Appointment not found.');
            redirect('index.php?page=prescriptions');
        }
        if ((string) $appt['status'] !== 'completed') {
            set_flash('error', 'A prescription can only be created for a completed appointment.');
            redirect('index.php?page=prescriptions');
        }
        return $appt;
    }

    private function requireOwnedPrescription(int $id): array
    {
        $uid     = (int) (Auth::currentUser()['id'] ?? 0);
        $profile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
        $presc   = $id > 0 ? $this->prescriptions->findById($id) : null;

        if ($presc === null || $profile <= 0 || (int) $presc['doctor_id'] !== $profile) {
            set_flash('error', 'Prescription not found.');
            redirect('index.php?page=prescriptions');
        }
        return $presc;
    }

    private function canAccess(array $presc): bool
    {
        $user = Auth::currentUser();
        $role = Auth::role();
        $uid  = (int) ($user['id'] ?? 0);

        if ($role === 'admin') {
            return true;
        }
        if ($role === 'patient') {
            return (int) $presc['patient_id'] === $uid;
        }
        if ($role === 'doctor') {
            $profile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
            return $profile > 0 && (int) $presc['doctor_id'] === $profile;
        }
        return false;
    }

    private function collectFields(): array
    {
        $diagnosis   = sanitize($_POST['diagnosis'] ?? '');
        $medications = sanitize($_POST['medications'] ?? '');
        $notes       = sanitize($_POST['notes'] ?? '');

        if ($diagnosis === '' || mb_strlen($diagnosis) > self::MAX_DIAGNOSIS) {
            return ['error' => 'Diagnosis is required.'];
        }
        if ($medications === '' || mb_strlen($medications) > self::MAX_MEDICATIONS) {
            return ['error' => 'Medications are required.'];
        }
        if (mb_strlen($notes) > self::MAX_NOTES) {
            return ['error' => 'Notes are too long.'];
        }

        return ['data' => [
            'diagnosis'   => $diagnosis,
            'medications' => $medications,
            'notes'       => $notes === '' ? null : $notes,
        ]];
    }

    private function handleUpload(): array
    {
        $f = $_FILES['pdf'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['file' => null];
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'The file upload failed. Please try again.'];
        }
        if (($f['size'] ?? 0) <= 0 || $f['size'] > MAX_PRESCRIPTION_SIZE) {
            return ['error' => 'The PDF must be 3MB or smaller.'];
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            return ['error' => 'Invalid upload.'];
        }
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_PRESCRIPTION_EXT, true)) {
            return ['error' => 'Only PDF files are allowed.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if ($finfo->file($f['tmp_name']) !== 'application/pdf') {
            return ['error' => 'Only PDF files are allowed.'];
        }
        $fh   = fopen($f['tmp_name'], 'rb');
        $head = $fh ? (string) fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if (strncmp($head, '%PDF-', 5) !== 0) {
            return ['error' => 'The file does not look like a valid PDF.'];
        }

        $name = 'rx_' . bin2hex(random_bytes(16)) . '.pdf';
        $dest = PRESCRIPTION_UPLOAD_PATH . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            return ['error' => 'Could not save the uploaded file.'];
        }
        return ['file' => $name];
    }

    private function deleteStoredFile(string $storedName): void
    {
        $stored  = basename($storedName);
        $baseDir = realpath(PRESCRIPTION_UPLOAD_PATH);
        $full    = realpath(PRESCRIPTION_UPLOAD_PATH . DIRECTORY_SEPARATOR . $stored);
        if ($baseDir !== false && $full !== false
            && strncmp($full, $baseDir . DIRECTORY_SEPARATOR, strlen($baseDir) + 1) === 0
            && is_file($full)) {
            @unlink($full);
        }
    }
}
