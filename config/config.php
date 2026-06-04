<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

define('CONFIG_PATH', BASE_PATH . '/config');
define('CORE_PATH', BASE_PATH . '/core');
define('MODELS_PATH', BASE_PATH . '/models');
define('CONTROLLERS_PATH', BASE_PATH . '/controllers');
define('VIEWS_PATH', BASE_PATH . '/views');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('UPLOADS_PATH', PUBLIC_PATH . '/uploads');

define('AVATAR_UPLOAD_PATH', UPLOADS_PATH . '/avatars');
define('DOCTOR_PHOTO_UPLOAD_PATH', UPLOADS_PATH . '/doctor_photos');
define('PRESCRIPTION_UPLOAD_PATH', UPLOADS_PATH . '/prescriptions');

define('DB_CONFIG_FILE', CONFIG_PATH . '/database.php');

define('STORAGE_PATH', BASE_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

if (!is_dir(LOG_PATH)) {
    @mkdir(LOG_PATH, 0775, true);
}
ini_set('error_log', LOG_PATH . '/php_errors.log');

define('APP_NAME', 'ClinicDesk');

define('BASE_URL', '/ClinicDesk/');

define('PUBLIC_URL', rtrim(BASE_URL, '/') . '/public');
define('ADMINLTE_URL', PUBLIC_URL . '/assets/adminlte');

define('ITEMS_PER_PAGE', 10);

define('MAX_UPLOAD_SIZE', 1 * 1024 * 1024);
define('MAX_PRESCRIPTION_SIZE', 3 * 1024 * 1024);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png']);
define('ALLOWED_PRESCRIPTION_EXT', ['pdf']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
}

require_once CORE_PATH . '/helpers.php';

require_once CORE_PATH . '/ErrorHandler.php';
ErrorHandler::register();
