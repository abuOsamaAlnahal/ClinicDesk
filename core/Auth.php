<?php
declare(strict_types=1);

class Auth
{

    public static function start(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'   => (int) ($user['id'] ?? 0),
            'name' => (string) ($user['name'] ?? ''),
            'role' => (string) ($user['role'] ?? ''),
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    public static function check(): bool
    {
        self::start();
        return isset($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] > 0;
    }

    public static function currentUser(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    public static function role(): string
    {
        $user = self::currentUser();
        return (string) ($user['role'] ?? '');
    }

    public static function requireRole(string ...$roles): void
    {
        if (!self::check()) {
            redirect('index.php?page=auth&action=login');
        }

        if ($roles !== [] && !in_array(self::role(), $roles, true)) {
            http_response_code(403);
            require VIEWS_PATH . '/errors/403.php';
            exit;
        }
    }
}
