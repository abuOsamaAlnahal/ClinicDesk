<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once MODELS_PATH . '/UserModel.php';

class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('index.php?page=dashboard');
        }
        require VIEWS_PATH . '/auth/login.php';
    }

    public function login(): void
    {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            set_flash('error', 'Invalid or expired form token. Please try again.');
            redirect('index.php?page=auth&action=login');
        }

        $email    = filter_var(sanitize($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');

        $user = $email !== '' ? $this->users->findByEmail($email) : null;

        if ($user === null || !password_verify($password, (string) $user['password'])) {
            set_flash('error', 'Invalid credentials');
            redirect('index.php?page=auth&action=login');
        }

        if ((int) $user['is_active'] !== 1) {
            set_flash('error', 'Account suspended. Contact admin.');
            redirect('index.php?page=auth&action=login');
        }

        Auth::login($user);
        redirect('index.php?page=dashboard');
    }

    public function logout(): void
    {
        if (!CSRF::validateToken($_POST['csrf_token'] ?? null)) {
            redirect('index.php?page=auth&action=login');
        }

        Auth::logout();
        set_flash('success', 'You have been logged out.');
        redirect('index.php?page=auth&action=login');
    }
}
