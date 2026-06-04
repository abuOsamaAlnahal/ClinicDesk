<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once CORE_PATH . '/ImageUpload.php';
require_once MODELS_PATH . '/UserModel.php';

class ProfileController
{
    private const MAX_NAME     = 120;
    private const MAX_PHONE    = 20;
    private const MIN_PASSWORD = 8;

    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function edit(): void
    {
        Auth::requireRole('doctor', 'patient');

        $sessionUser = Auth::currentUser();
        $profileUser = $this->users->findById((int) ($sessionUser['id'] ?? 0));
        if ($profileUser === null) {
            set_flash('error', 'Profile not found.');
            redirect('index.php?page=dashboard');
        }

        $user = $sessionUser;
        require VIEWS_PATH . '/profile/edit.php';
    }

    public function update(): void
    {
        Auth::requireRole('doctor', 'patient');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=profile');
        }

        $sessionUser = Auth::currentUser();
        $id = (int) ($sessionUser['id'] ?? 0);
        $profileUser = $this->users->findById($id);
        if ($profileUser === null) {
            set_flash('error', 'Profile not found.');
            redirect('index.php?page=dashboard');
        }

        $name = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if ($name === '' || mb_strlen($name) > self::MAX_NAME) {
            set_flash('error', 'Name is required and must be 120 characters or fewer.');
            redirect('index.php?page=profile');
        }
        if ($phone !== '' && mb_strlen($phone) > self::MAX_PHONE) {
            set_flash('error', 'Phone must be 20 characters or fewer.');
            redirect('index.php?page=profile');
        }

        $data = [
            'name' => $name,
            'phone' => $phone === '' ? null : $phone,
        ];

        $upload = ImageUpload::avatar();
        if (isset($upload['error'])) {
            set_flash('error', $upload['error']);
            redirect('index.php?page=profile');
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
            set_flash('error', 'Could not update your profile. Please try again.');
            redirect('index.php?page=profile');
        }

        if (isset($upload['filename'])) {
            ImageUpload::deleteAvatar($profileUser['avatar'] ?? null);
        }

        $_SESSION['user']['name'] = $name;
        set_flash('success', 'Profile updated.');
        redirect('index.php?page=profile');
    }

    public function changePassword(): void
    {
        Auth::requireRole('doctor', 'patient');

        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=profile');
        }

        $sessionUser = Auth::currentUser();
        $id          = (int) ($sessionUser['id'] ?? 0);
        $profileUser = $this->users->findById($id);
        if ($profileUser === null) {
            set_flash('error', 'Profile not found.');
            redirect('index.php?page=dashboard');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) $profileUser['password'])) {
            set_flash('error', 'Your current password is incorrect.');
            redirect('index.php?page=profile');
        }
        if (strlen($new) < self::MIN_PASSWORD) {
            set_flash('error', 'New password must be at least 8 characters.');
            redirect('index.php?page=profile');
        }
        if ($new !== $confirm) {
            set_flash('error', 'New password and confirmation do not match.');
            redirect('index.php?page=profile');
        }

        try {
            $this->users->updatePassword($id, password_hash($new, PASSWORD_BCRYPT));
        } catch (\Throwable $e) {
            set_flash('error', 'Could not update your password. Please try again.');
            redirect('index.php?page=profile');
        }

        set_flash('success', 'Password updated.');
        redirect('index.php?page=profile');
    }
}
