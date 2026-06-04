<?php
declare(strict_types=1);

class ErrorHandler
{

    public static function register(): void
    {
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleException(\Throwable $e): void
    {
        self::logThrowable($e);
        self::render500();
    }

    public static function handleShutdown(): void
    {
        $err = error_get_last();
        if ($err === null) {
            return;
        }
        $fatalMask = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR;
        if (($err['type'] & $fatalMask) === 0) {
            return;
        }

        error_log(sprintf(
            'ClinicDesk fatal: %s in %s:%d',
            $err['message'],
            $err['file'],
            $err['line']
        ));
        self::render500();
    }

    private static function logThrowable(\Throwable $e): void
    {
        error_log(sprintf(
            'ClinicDesk uncaught %s: %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
    }

    private static function render500(): void
    {
        if (headers_sent()) {
            return;
        }

        foreach (headers_list() as $header) {
            $h = strtolower($header);
            if (strpos($h, 'content-disposition: attachment') !== false
                || strpos($h, 'content-type: application/pdf') !== false
                || strpos($h, 'content-type: text/csv') !== false) {
                return;
            }
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');

        $view = defined('VIEWS_PATH') ? VIEWS_PATH . '/errors/500.php' : '';
        if ($view !== '' && is_file($view)) {
            require $view;
        } else {
            echo 'Internal Server Error';
        }
    }
}
