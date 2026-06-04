<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once CORE_PATH . '/ImageUpload.php';
require_once CORE_PATH . '/Paginator.php';
require_once MODELS_PATH . '/UserModel.php';
require_once MODELS_PATH . '/DoctorModel.php';
require_once MODELS_PATH . '/SpecializationModel.php';

class UserController
{
    private const MAX_NAME     = 120;
    private const MAX_EMAIL    = 180;
    private const MAX_PHONE    = 20;
    private const MIN_PASSWORD = 8;
    private const ROLES        = ['admin', 'doctor', 'patient'];

    private UserModel $users;
    private DoctorModel $doctors;
    private SpecializationModel $specializations;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->doctors = new DoctorModel();
        $this->specializations = new SpecializationModel();
    }

    public function index(): void
    {
        Auth::requireRole('admin');

        $pageNum = max(1, (int) ($_GET['p'] ?? 1));

        $roleFilter = sanitize($_GET['role'] ?? '');
        if (!in_array($roleFilter, self::ROLES, true)) {
            $roleFilter = '';
        }
        $search = sanitize($_GET['q'] ?? '');

        $total     = $this->users->countAll($roleFilter, $search);
        $paginator = new Paginator($total, ITEMS_PER_PAGE, $pageNum);
        $usersList = $this->users->getAllPaginated($paginator->offset(), $roleFilter, $search);

        $filterValues = ['role' => $roleFilter, 'q' => $search];

        $user = Auth::currentUser();
        require VIEWS_PATH . '/users/index.php';
    }

    public function create(): void
    {
        Auth::requireRole('admin');

        $specializations = $this->specializations->getAll();

        $user = Auth::currentUser();
        require VIEWS_PATH . '/users/create.php';
    }

    public function store(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=users&action=create');
        }

        $name     = sanitize($_POST['name'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $role     = sanitize($_POST['role'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > self::MAX_NAME) {
            set_flash('error', 'Name is required and must be 120 characters or fewer.');
            redirect('index.php?page=users&action=create');
        }
        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL
            || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'A valid email (max 180 characters) is required.');
            redirect('index.php?page=users&action=create');
        }
        if (strlen($password) < self::MIN_PASSWORD) {
            set_flash('error', 'Password is required and must be at least 8 characters.');
            redirect('index.php?page=users&action=create');
        }
        if (!in_array($role, self::ROLES, true)) {
            set_flash('error', 'Please choose a valid role.');
            redirect('index.php?page=users&action=create');
        }
        if ($phone !== '' && mb_strlen($phone) > self::MAX_PHONE) {
            set_flash('error', 'Phone must be 20 characters or fewer.');
            redirect('index.php?page=users&action=create');
        }

        if ($this->users->findByEmail($email) !== null) {
            set_flash('error', 'A user with that email already exists.');
            redirect('index.php?page=users&action=create');
        }

        $profile = null;
        if ($role === 'doctor') {
            $profile = $this->doctors->validateProfile([
                'specialization_id' => $_POST['specialization_id'] ?? null,
                'consultation_fee'  => $_POST['consultation_fee'] ?? null,
                'available_days'    => $_POST['available_days'] ?? [],
                'bio'               => $_POST['bio'] ?? null,
            ]);
            if (isset($profile['error'])) {
                set_flash('error', $profile['error']);
                redirect('index.php?page=users&action=create');
            }
        }

        $upload = ImageUpload::avatar();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=users&action=create');
        }

        try {
            if ($role === 'doctor') {
                $this->doctors->createWithUser(
                    [
                        'name'      => $name,
                        'email'     => $email,
                        'password'  => password_hash($password, PASSWORD_BCRYPT),
                        'role'      => 'doctor',
                        'phone'     => $phone === '' ? null : $phone,
                        'avatar'    => $upload['filename'] ?? null,
                        'is_active' => 1,
                    ],
                    [
                        'specialization_id' => $profile['data']['specialization_id'],
                        'bio'               => $profile['data']['bio'],
                        'consultation_fee'  => $profile['data']['consultation_fee'],
                        'available_days'    => $profile['data']['available_days'],
                        'photo'             => null,
                    ]
                );
            } else {
                $this->users->create([
                    'name'     => $name,
                    'email'    => $email,
                    'password' => password_hash($password, PASSWORD_BCRYPT),
                    'role'     => $role,
                    'phone'    => $phone === '' ? null : $phone,
                    'avatar'   => $upload['filename'] ?? null,
                ]);
            }
        } catch (\Throwable $e) {
            if (isset($upload['filename'])) {
                ImageUpload::deleteAvatar($upload['filename']);
            }
            set_flash('error', 'Could not create the user. Please try again.');
            redirect('index.php?page=users&action=create');
        }

        set_flash('success', $role === 'doctor' ? 'Doctor account and profile created.' : 'User created.');
        redirect('index.php?page=users');
    }

    public function edit(): void
    {
        Auth::requireRole('admin');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Invalid user.');
            redirect('index.php?page=users');
        }

        $editUser = $this->users->findById($id);
        if ($editUser === null) {
            set_flash('error', 'User not found.');
            redirect('index.php?page=users');
        }

        $user = Auth::currentUser();
        require VIEWS_PATH . '/users/edit.php';
    }

    public function update(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=users');
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Invalid user.');
            redirect('index.php?page=users');
        }
        $existing = $this->users->findById($id);
        if ($existing === null) {
            set_flash('error', 'User not found.');
            redirect('index.php?page=users');
        }

        $name  = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if ($name === '' || mb_strlen($name) > self::MAX_NAME) {
            set_flash('error', 'Name is required and must be 120 characters or fewer.');
            redirect('index.php?page=users&action=edit&id=' . $id);
        }
        if ($phone !== '' && mb_strlen($phone) > self::MAX_PHONE) {
            set_flash('error', 'Phone must be 20 characters or fewer.');
            redirect('index.php?page=users&action=edit&id=' . $id);
        }

        $data = [
            'name'  => $name,
            'phone' => $phone === '' ? null : $phone,
        ];

        $upload = ImageUpload::avatar();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=users&action=edit&id=' . $id);
        }
        if (isset($upload['filename'])) {
            $data['avatar'] = $upload['filename'];
        }

        try {
            $this->users->update($id, $data);
        } catch (\Throwable $e) {
            if (isset($upload['filename'])) {
                ImageUpload::deleteAvatar($upload['filename']);
            }
            set_flash('error', 'Could not update the user. Please try again.');
            redirect('index.php?page=users&action=edit&id=' . $id);
        }

        if (isset($upload['filename'])) {
            ImageUpload::deleteAvatar($existing['avatar'] ?? null);
        }

        set_flash('success', 'User updated.');
        redirect('index.php?page=users');
    }

    public function toggle(): void
    {
        Auth::requireRole('admin');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=users');
        }

        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Invalid user.');
            redirect('index.php?page=users');
        }

        $current = Auth::currentUser();
        if ((int) ($current['id'] ?? 0) === $id) {
            set_flash('error', 'You cannot change the active status of your own account.');
            redirect('index.php?page=users');
        }

        if ($this->users->findById($id) === null) {
            set_flash('error', 'User not found.');
            redirect('index.php?page=users');
        }

        if ($this->users->toggleActive($id)) {
            set_flash('success', 'User status updated.');
        } else {
            set_flash('error', 'Could not update user status.');
        }
        redirect('index.php?page=users');
    }
}
