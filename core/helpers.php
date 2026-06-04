<?php
declare(strict_types=1);

if (!function_exists('e')) {

    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('sanitize')) {

    function sanitize(mixed $value): string
    {
        return trim((string) $value);
    }
}

if (!function_exists('redirect')) {

    function redirect(string $to): void
    {
        $isAbsolute = preg_match('#^https?://#i', $to) === 1 || str_starts_with($to, '/');
        if (!$isAbsolute && defined('BASE_URL')) {
            $to = rtrim(BASE_URL, '/') . '/' . ltrim($to, '/');
        }
        header('Location: ' . $to);
        exit;
    }
}

if (!function_exists('formatDate')) {

    function formatDate(?string $date, string $format = 'Y-m-d'): string
    {
        if ($date === null || $date === '') {
            return '';
        }
        $ts = strtotime($date);
        return $ts !== false ? date($format, $ts) : '';
    }
}

if (!function_exists('formatTime')) {

    function formatTime(?string $time, string $format = 'H:i'): string
    {
        if ($time === null || $time === '') {
            return '';
        }
        $ts = strtotime($time);
        return $ts !== false ? date($format, $ts) : '';
    }
}

if (!function_exists('set_flash')) {

    function set_flash(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('get_flashes')) {

    function get_flashes(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return is_array($flashes) ? $flashes : [];
    }
}
