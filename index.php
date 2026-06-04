<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/CSRF.php';
require_once CONTROLLERS_PATH . '/AuthController.php';
require_once CONTROLLERS_PATH . '/DashboardController.php';
require_once CONTROLLERS_PATH . '/SpecializationController.php';
require_once CONTROLLERS_PATH . '/UserController.php';
require_once CONTROLLERS_PATH . '/DoctorController.php';
require_once CONTROLLERS_PATH . '/AppointmentController.php';
require_once CONTROLLERS_PATH . '/PrescriptionController.php';
require_once CONTROLLERS_PATH . '/ReportController.php';
require_once CONTROLLERS_PATH . '/ProfileController.php';

Auth::start();

function not_found(): void
{
    http_response_code(404);
    require VIEWS_PATH . '/errors/404.php';
    exit;
}

$page   = isset($_GET['page'])   ? trim((string) $_GET['page'])   : 'auth';
$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

switch ($page) {
    case 'auth':
        $controller = new AuthController();
        if ($action === '' || $action === 'login') {
            if ($method === 'POST') {
                $controller->login();
            } else {
                $controller->showLogin();
            }
        } elseif ($action === 'logout') {

            if ($method === 'POST') {
                $controller->logout();
            } else {
                not_found();
            }
        } else {
            not_found();
        }
        break;

    case 'dashboard':
        $controller = new DashboardController();
        if ($action === '' || $action === 'index') {
            $controller->index();
        } else {
            not_found();
        }
        break;

    case 'specializations':
        $controller = new SpecializationController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'create':
                $controller->create();
                break;
            case 'store':

                $method === 'POST' ? $controller->store() : not_found();
                break;
            case 'delete':

                $method === 'POST' ? $controller->delete() : not_found();
                break;
            default:
                not_found();
        }
        break;

    case 'users':
        $controller = new UserController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'create':
                $controller->create();
                break;
            case 'store':
                $method === 'POST' ? $controller->store() : not_found();
                break;
            case 'edit':
                $controller->edit();
                break;
            case 'update':
                $method === 'POST' ? $controller->update() : not_found();
                break;
            case 'toggle':
                $method === 'POST' ? $controller->toggle() : not_found();
                break;
            default:
                not_found();
        }
        break;

    case 'doctors':
        $controller = new DoctorController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'create':
                $controller->create();
                break;
            case 'store':
                $method === 'POST' ? $controller->store() : not_found();
                break;
            case 'edit':
                $controller->edit();
                break;
            case 'update':
                $method === 'POST' ? $controller->update() : not_found();
                break;
            case 'delete':
                $method === 'POST' ? $controller->delete() : not_found();
                break;
            case 'edit_own':

                $controller->editOwn();
                break;
            case 'update_own':
                $method === 'POST' ? $controller->updateOwn() : not_found();
                break;
            default:
                not_found();
        }
        break;

    case 'appointments':
        $controller = new AppointmentController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'show':
                $controller->show();
                break;
            case 'create':
                $controller->create();
                break;
            case 'store':
                $method === 'POST' ? $controller->store() : not_found();
                break;
            case 'cancel':
                $method === 'POST' ? $controller->cancel() : not_found();
                break;
            case 'update_status':
                $method === 'POST' ? $controller->updateStatus() : not_found();
                break;
            default:
                not_found();
        }
        break;

    case 'prescriptions':
        $controller = new PrescriptionController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'create':
                $controller->create();
                break;
            case 'store':
                $method === 'POST' ? $controller->store() : not_found();
                break;
            case 'edit':
                $controller->edit();
                break;
            case 'update':
                $method === 'POST' ? $controller->update() : not_found();
                break;
            case 'download':

                $controller->download();
                break;
            default:
                not_found();
        }
        break;

    case 'reports':
        $controller = new ReportController();
        switch ($action) {
            case '':
            case 'index':
                $controller->index();
                break;
            case 'export_csv':
                $controller->exportCsv();
                break;
            default:
                not_found();
        }
        break;

    case 'profile':
        $controller = new ProfileController();
        switch ($action) {
            case '':
            case 'edit':
                $controller->edit();
                break;
            case 'update':
                $method === 'POST' ? $controller->update() : not_found();
                break;
            case 'change_password':
                $method === 'POST' ? $controller->changePassword() : not_found();
                break;
            default:
                not_found();
        }
        break;

    default:
        not_found();
}
