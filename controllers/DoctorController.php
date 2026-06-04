<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once CORE_PATH . '/ImageUpload.php';
require_once CORE_PATH . '/Paginator.php';
require_once MODELS_PATH . '/DoctorModel.php';
require_once MODELS_PATH . '/UserModel.php';
require_once MODELS_PATH . '/SpecializationModel.php';

class DoctorController
{
    private const MAX_NAME     = 120;
    private const MAX_EMAIL    = 180;
    private const MAX_PHONE    = 20;
    private const MIN_PASSWORD = 8;

    private DoctorModel $doctors;
    private UserModel $users;
    private SpecializationModel $specializations;

    public function __construct()
    {
        $this->doctors = new DoctorModel();
        $this->users = new UserModel();
        $this->specializations = new SpecializationModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin');

        $pageNum     = max(1, (int) ($_GET['p'] ?? 1));
        $total       = $this->doctors->countAll();
        $paginator   = new Paginator($total, ITEMS_PER_PAGE, $pageNum);
        $doctorsList = $this->doctors->getAllPaginated($paginator->offset());

        $user = Auth::currentUser();
        require VIEWS_PATH . '/doctors/index.php';
    }

    public function create(): void
    {
        Auth::requireRole('admin');

        $specializations = $this->specializations->getAll();

        $user = Auth::currentUser();
        require VIEWS_PATH . '/doctors/create.php';
    }

    public function store(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=doctors&action=create');
        }

        $name     = sanitize($_POST['name'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > self::MAX_NAME) {
            set_flash('error', 'Name is required and must be 120 characters or fewer.');
            redirect('index.php?page=doctors&action=create');
        }
        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'A valid email (max 180 characters) is required.');
            redirect('index.php?page=doctors&action=create');
        }
        if (strlen($password) < self::MIN_PASSWORD) {
            set_flash('error', 'Password is required and must be at least 8 characters.');
            redirect('index.php?page=doctors&action=create');
        }
        if ($phone !== '' && mb_strlen($phone) > self::MAX_PHONE) {
            set_flash('error', 'Phone must be 20 characters or fewer.');
            redirect('index.php?page=doctors&action=create');
        }
        if ($this->users->findByEmail($email) !== null) {
            set_flash('error', 'A user with that email already exists.');
            redirect('index.php?page=doctors&action=create');
        }

        $profile = $this->collectProfileFields();
        if (isset($profile['error'])) {
            set_flash('error', $profile['error']);
            redirect('index.php?page=doctors&action=create');
        }

        $upload = ImageUpload::doctorPhoto();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=doctors&action=create');
        }

        try {
            $this->doctors->createWithUser(
                [
                    'name'      => $name,
                    'email'     => $email,
                    'password'  => password_hash($password, PASSWORD_BCRYPT),
                    'role'      => 'doctor',
                    'phone'     => $phone === '' ? null : $phone,
                    'is_active' => 1,
                ],
                [
                    'specialization_id' => $profile['data']['specialization_id'],
                    'bio'               => $profile['data']['bio'],
                    'consultation_fee'  => $profile['data']['consultation_fee'],
                    'available_days'    => $profile['data']['available_days'],
                    'photo'             => $upload['filename'] ?? null,
                ]
            );
        } catch (\Throwable $e) {
            if (isset($upload['filename'])) {
                ImageUpload::deleteDoctorPhoto($upload['filename']);
            }
            set_flash('error', 'Could not create the doctor. Please try again.');
            redirect('index.php?page=doctors&action=create');
        }

        set_flash('success', 'Doctor account and profile created.');
        redirect('index.php?page=doctors');
    }

    public function edit(): void
    {
        Auth::requireRole('admin');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Invalid doctor.');
            redirect('index.php?page=doctors');
        }

        $doctor = $this->doctors->findById($id);
        if ($doctor === null) {
            set_flash('error', 'Doctor not found.');
            redirect('index.php?page=doctors');
        }

        $specializations = $this->specializations->getAll();
        $selectedDays    = $this->doctors->getAvailableDays($id);

        $user = Auth::currentUser();
        require VIEWS_PATH . '/doctors/edit.php';
    }

    public function update(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=doctors');
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $existingDoctor = $id > 0 ? $this->doctors->findById($id) : null;
        if ($id <= 0 || $existingDoctor === null) {
            set_flash('error', 'Doctor not found.');
            redirect('index.php?page=doctors');
        }

        $profile = $this->collectProfileFields();
        if (isset($profile['error'])) {
            set_flash('error', $profile['error']);
            redirect('index.php?page=doctors&action=edit&id=' . $id);
        }

        $upload = ImageUpload::doctorPhoto();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=doctors&action=edit&id=' . $id);
        }

        $updateData = [
            'specialization_id' => $profile['data']['specialization_id'],
            'bio'               => $profile['data']['bio'],
            'consultation_fee'  => $profile['data']['consultation_fee'],
            'available_days'    => $profile['data']['available_days'],
        ];
        if (isset($upload['filename'])) {
            $updateData['photo'] = $upload['filename'];
        }

        try {
            $this->doctors->update($id, $updateData);
        } catch (\Throwable $e) {
            if (isset($upload['filename'])) {
                ImageUpload::deleteDoctorPhoto($upload['filename']);
            }
            set_flash('error', 'Could not update the doctor profile. Please try again.');
            redirect('index.php?page=doctors&action=edit&id=' . $id);
        }

        if (isset($upload['filename']) && !empty($existingDoctor['photo'])) {
            ImageUpload::deleteDoctorPhoto((string) $existingDoctor['photo']);
        }

        set_flash('success', 'Doctor profile updated.');
        redirect('index.php?page=doctors');
    }

    public function delete(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=doctors');
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0 || $this->doctors->findById($id) === null) {
            set_flash('error', 'Doctor not found.');
            redirect('index.php?page=doctors');
        }

        if (!$this->doctors->isSafeToDelete($id)) {
            set_flash('error', 'Cannot delete: this doctor has appointments.');
            redirect('index.php?page=doctors');
        }

        if ($this->doctors->delete($id)) {
            set_flash('success', 'Doctor profile deleted. The user account was kept.');
        } else {
            set_flash('error', 'Could not delete the doctor profile.');
        }
        redirect('index.php?page=doctors');
    }

    public function editOwn(): void
    {
        Auth::requireRole('doctor');

        $uid    = (int) (Auth::currentUser()['id'] ?? 0);
        $doctor = $this->doctors->findByUserId($uid);
        if ($doctor === null) {
            set_flash('error', 'You do not have a doctor profile yet. Please contact an administrator.');
            redirect('index.php?page=dashboard');
        }

        $specializations = $this->specializations->getAll();
        $selectedDays    = $this->doctors->getAvailableDays((int) $doctor['id']);

        $user = Auth::currentUser();
        require VIEWS_PATH . '/doctors/edit_own.php';
    }

    public function updateOwn(): void
    {
        Auth::requireRole('doctor');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=doctors&action=edit_own');
        }

        $uid    = (int) (Auth::currentUser()['id'] ?? 0);
        $doctor = $this->doctors->findByUserId($uid);
        if ($doctor === null) {
            set_flash('error', 'You do not have a doctor profile yet.');
            redirect('index.php?page=dashboard');
        }
        $id = (int) $doctor['id'];

        $profile = $this->collectProfileFields();
        if (isset($profile['error'])) {
            set_flash('error', $profile['error']);
            redirect('index.php?page=doctors&action=edit_own');
        }

        $upload = ImageUpload::doctorPhoto();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=doctors&action=edit_own');
        }

        $updateData = [
            'specialization_id' => $profile['data']['specialization_id'],
            'bio'               => $profile['data']['bio'],
            'consultation_fee'  => $profile['data']['consultation_fee'],
            'available_days'    => $profile['data']['available_days'],
        ];
        if (isset($upload['filename'])) {
            $updateData['photo'] = $upload['filename'];
        }

        try {
            $this->doctors->update($id, $updateData);
        } catch (\Throwable $e) {
            if (isset($upload['filename'])) {
                ImageUpload::deleteDoctorPhoto($upload['filename']);
            }
            set_flash('error', 'Could not update your doctor record. Please try again.');
            redirect('index.php?page=doctors&action=edit_own');
        }

        if (isset($upload['filename']) && !empty($doctor['photo'])) {
            ImageUpload::deleteDoctorPhoto((string) $doctor['photo']);
        }

        set_flash('success', 'Your doctor record was updated.');
        redirect('index.php?page=doctors&action=edit_own');
    }

    private function collectProfileFields(): array
    {
        return $this->doctors->validateProfile([
            'specialization_id' => $_POST['specialization_id'] ?? null,
            'consultation_fee'  => $_POST['consultation_fee'] ?? null,
            'available_days'    => $_POST['available_days'] ?? [],
            'bio'               => $_POST['bio'] ?? null,
        ]);
    }
}
