<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once CORE_PATH . '/Paginator.php';
require_once MODELS_PATH . '/AppointmentModel.php';
require_once MODELS_PATH . '/DoctorModel.php';
require_once MODELS_PATH . '/PrescriptionModel.php';

class AppointmentController
{
    private const MAX_REASON      = 255;
    private const STATUSES        = ['pending', 'confirmed', 'completed', 'cancelled'];
    private const DOCTOR_STATUSES = ['confirmed', 'completed', 'cancelled'];
    private const CANCELLABLE     = ['pending', 'confirmed'];
    private const TIME_SLOTS      = [
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
        '15:00', '15:30', '16:00',
    ];

    private AppointmentModel $appointments;
    private DoctorModel $doctors;
    private PrescriptionModel $prescriptions;

    public function __construct()
    {
        $this->appointments = new AppointmentModel();
        $this->doctors = new DoctorModel();
        $this->prescriptions = new PrescriptionModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin', 'doctor', 'patient');

        $user    = Auth::currentUser();
        $role    = Auth::role();
        $uid     = (int) ($user['id'] ?? 0);
        $pageNum = max(1, (int) ($_GET['p'] ?? 1));

        $doctorsForFilter = [];
        $todayAppointments = [];
        [$filters, $filterValues] = $this->collectFilters($role);

        if ($role === 'patient') {
            $total        = $this->appointments->countFiltered('patient', $uid, $filters);
            $paginator    = new Paginator($total, ITEMS_PER_PAGE, $pageNum);
            $appointments = $this->appointments->getByPatient($uid, $paginator->offset(), $filters);
        } elseif ($role === 'doctor') {
            $doctor        = $this->doctors->findByUserId($uid);
            $doctorProfile = (int) ($doctor['id'] ?? 0);
            $total         = $doctorProfile > 0
                ? $this->appointments->countFiltered('doctor', $doctorProfile, $filters)
                : 0;
            $paginator     = new Paginator($total, ITEMS_PER_PAGE, $pageNum);
            $appointments  = $doctorProfile > 0
                ? $this->appointments->getByDoctor($doctorProfile, $paginator->offset(), $filters)
                : [];

            $todayAppointments = $doctorProfile > 0
                ? $this->appointments->getTodayByDoctor($doctorProfile)
                : [];
        } else {
            $total            = $this->appointments->countFiltered('all', 0, $filters);
            $paginator        = new Paginator($total, ITEMS_PER_PAGE, $pageNum);
            $appointments     = $this->appointments->getAll($paginator->offset(), $filters);
            $doctorsForFilter = $this->doctors->getAll();
        }

        require VIEWS_PATH . '/appointments/index.php';
    }

    public function show(): void
    {
        Auth::requireRole('admin', 'doctor', 'patient');

        $user = Auth::currentUser();
        $role = Auth::role();
        $uid  = (int) ($user['id'] ?? 0);

        $id   = (int) ($_GET['id'] ?? 0);
        $appt = $id > 0 ? $this->appointments->findById($id) : null;
        if ($appt === null) {
            set_flash('error', 'Appointment not found.');
            redirect('index.php?page=appointments');
        }

        if ($role === 'patient' && (int) $appt['patient_id'] !== $uid) {
            set_flash('error', 'Appointment not found.');
            redirect('index.php?page=appointments');
        }
        if ($role === 'doctor') {
            $doctorProfile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
            if ($doctorProfile <= 0 || (int) $appt['doctor_id'] !== $doctorProfile) {
                set_flash('error', 'Appointment not found.');
                redirect('index.php?page=appointments');
            }
        }

        $prescription = $this->prescriptions->findByAppointmentId($id);

        require VIEWS_PATH . '/appointments/detail.php';
    }

    public function create(): void
    {
        Auth::requireRole('patient');

        $doctors = array_values(array_filter(
            $this->doctors->getAll(),
            static fn ($d) => (int) ($d['user_is_active'] ?? 0) === 1
        ));
        $timeSlots = self::TIME_SLOTS;

        $user = Auth::currentUser();
        require VIEWS_PATH . '/appointments/create.php';
    }

    public function store(): void
    {
        Auth::requireRole('patient');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=appointments&action=create');
        }

        $user     = Auth::currentUser();
        $patientId = (int) ($user['id'] ?? 0);

        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $date     = sanitize($_POST['appt_date'] ?? '');
        $time     = sanitize($_POST['appt_time'] ?? '');
        $reason   = sanitize($_POST['reason'] ?? '');

        $doctor = $doctorId > 0 ? $this->doctors->findById($doctorId) : null;
        if ($doctor === null || (int) ($doctor['user_is_active'] ?? 0) !== 1) {
            set_flash('error', 'Please select a valid doctor.');
            redirect('index.php?page=appointments&action=create');
        }

        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($dateObj === false || $dateObj->format('Y-m-d') !== $date) {
            set_flash('error', 'Please provide a valid appointment date.');
            redirect('index.php?page=appointments&action=create');
        }
        if ($dateObj < new DateTimeImmutable('today')) {
            set_flash('error', 'The appointment date cannot be in the past.');
            redirect('index.php?page=appointments&action=create');
        }

        if (!in_array($time, self::TIME_SLOTS, true)) {
            set_flash('error', 'Please choose a valid appointment time slot.');
            redirect('index.php?page=appointments&action=create');
        }

        if (mb_strlen($reason) > self::MAX_REASON) {
            set_flash('error', 'Reason must be 255 characters or fewer.');
            redirect('index.php?page=appointments&action=create');
        }

        $weekday   = $dateObj->format('D');
        $available = $this->doctors->getAvailableDays($doctorId);
        if (!in_array($weekday, $available, true)) {
            set_flash('error', 'The selected doctor is not available on that day.');
            redirect('index.php?page=appointments&action=create');
        }

        if ($this->appointments->hasConflict($doctorId, $date, $time)) {
            set_flash('error', 'That time slot is already booked. Please choose another.');
            redirect('index.php?page=appointments&action=create');
        }

        try {
            $ok = $this->appointments->book([
                'patient_id' => $patientId,
                'doctor_id'  => $doctorId,
                'appt_date'  => $date,
                'appt_time'  => $time,
                'reason'     => $reason === '' ? null : $reason,
                'status'     => 'pending',
            ]);
        } catch (\Throwable $e) {

            set_flash('error', 'That time slot is already booked. Please choose another.');
            redirect('index.php?page=appointments&action=create');
        }

        if (!$ok) {
            set_flash('error', 'That time slot is already booked. Please choose another.');
            redirect('index.php?page=appointments&action=create');
        }

        set_flash('success', 'Appointment booked. It is pending confirmation.');
        redirect('index.php?page=appointments');
    }

    public function cancel(): void
    {
        Auth::requireRole('patient');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=appointments');
        }

        $user = Auth::currentUser();
        $uid  = (int) ($user['id'] ?? 0);
        $id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

        $appt = $id > 0 ? $this->appointments->findById($id) : null;

        if ($appt === null || (int) $appt['patient_id'] !== $uid) {
            set_flash('error', 'Appointment not found.');
            redirect('index.php?page=appointments');
        }
        if (!in_array((string) $appt['status'], self::CANCELLABLE, true)) {
            set_flash('error', 'This appointment can no longer be cancelled.');
            redirect('index.php?page=appointments');
        }

        if ($this->appointments->updateStatus($id, 'cancelled')) {
            set_flash('success', 'Appointment cancelled.');
        } else {
            set_flash('error', 'Could not cancel the appointment.');
        }
        redirect('index.php?page=appointments');
    }

    public function updateStatus(): void
    {
        Auth::requireRole('doctor', 'admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=appointments');
        }

        $role   = Auth::role();
        $id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        $notes  = sanitize($_POST['doctor_notes'] ?? '');

        $appt = $id > 0 ? $this->appointments->findById($id) : null;
        if ($appt === null) {
            set_flash('error', 'Appointment not found.');
            redirect('index.php?page=appointments');
        }

        if ($role === 'doctor') {
            $uid           = (int) (Auth::currentUser()['id'] ?? 0);
            $doctorProfile = (int) ($this->doctors->findByUserId($uid)['id'] ?? 0);
            if ($doctorProfile <= 0 || (int) $appt['doctor_id'] !== $doctorProfile) {
                set_flash('error', 'Appointment not found.');
                redirect('index.php?page=appointments');
            }
            $allowedStatuses = self::DOCTOR_STATUSES;
        } else {
            $allowedStatuses = self::STATUSES;
        }

        if (!in_array($status, $allowedStatuses, true)) {
            set_flash('error', 'Please choose a valid status.');
            redirect('index.php?page=appointments');
        }

        if ((string) $appt['status'] === 'cancelled') {
            set_flash('error', 'This appointment is cancelled and can no longer be changed.');
            redirect('index.php?page=appointments');
        }
        if (mb_strlen($notes) > 5000) {
            set_flash('error', 'Notes are too long.');
            redirect('index.php?page=appointments');
        }

        if ($this->appointments->updateStatus($id, $status, $notes)) {
            set_flash('success', 'Appointment updated.');
        } else {
            set_flash('error', 'Could not update the appointment.');
        }
        redirect('index.php?page=appointments');
    }

    private function collectFilters(string $role): array
    {
        $filters = [];
        $values  = [
            'status'     => '',
            'doctor_id'  => '',
            'patient_name' => '',
            'date_from'  => '',
            'date_to'    => '',
        ];

        $status = sanitize($_GET['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $filters['status'] = $status;
            $values['status']  = $status;
        }

        $doctorId = (int) ($_GET['doctor_id'] ?? 0);
        if ($role === 'admin' && $doctorId > 0) {
            $filters['doctor_id'] = $doctorId;
            $values['doctor_id']  = (string) $doctorId;
        }

        $patientName = sanitize($_GET['patient_name'] ?? '');
        if ($role === 'admin' && $patientName !== '') {
            $filters['patient_name'] = $patientName;
            $values['patient_name']  = $patientName;
        }

        $dateFrom = sanitize($_GET['date_from'] ?? '');
        if ($this->isValidDate($dateFrom)) {
            $filters['from'] = $dateFrom;
            $values['date_from'] = $dateFrom;
        }

        $dateTo = sanitize($_GET['date_to'] ?? '');
        if ($this->isValidDate($dateTo)) {
            $filters['to'] = $dateTo;
            $values['date_to'] = $dateTo;
        }

        return [$filters, $values];
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
