<?php
declare(strict_types=1);

require_once CORE_PATH . '/Auth.php';
require_once MODELS_PATH . '/DashboardModel.php';
require_once MODELS_PATH . '/DoctorModel.php';

class DashboardController
{
    public function index(): void
    {
        Auth::requireRole('admin', 'doctor', 'patient');

        $user = Auth::currentUser();
        $uid  = (int) ($user['id'] ?? 0);
        $dash = new DashboardModel();

        switch (Auth::role()) {
            case 'admin':
                $stats        = $dash->adminCounts();
                $usersByRole  = $dash->usersByRole();
                $weekByStatus = $dash->appointmentsThisWeekByStatus();
                $latest       = $dash->adminLatestAppointments(5);
                require VIEWS_PATH . '/dashboard/admin.php';
                break;

            case 'doctor':
                $doctor    = (new DoctorModel())->findByUserId($uid);
                $hasProfile = $doctor !== null;
                if ($hasProfile) {
                    $doctorId = (int) $doctor['id'];
                    $stats    = $dash->doctorCounts($doctorId);
                    $today    = $dash->doctorToday($doctorId);
                    $upcoming = $dash->doctorUpcoming($doctorId, 10);
                }
                require VIEWS_PATH . '/dashboard/doctor.php';
                break;

            case 'patient':
                $stats    = $dash->patientCounts($uid);
                $upcoming = $dash->patientUpcoming($uid, 10);
                $recentRx = $dash->patientRecentPrescriptions($uid, 5);
                require VIEWS_PATH . '/dashboard/patient.php';
                break;

            default:

                http_response_code(403);
                require VIEWS_PATH . '/errors/403.php';
                break;
        }
    }
}
