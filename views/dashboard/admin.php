<?php
declare(strict_types=1);

$pageTitle    = 'Admin Dashboard';
$contentTitle = 'Admin Dashboard';

if (!function_exists('dash_badge')) {
    function dash_badge(string $status): string
    {
        $map = ['pending' => 'warning', 'confirmed' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
        $cls = $map[$status] ?? 'secondary';
        return '<span class="badge badge-' . $cls . ' text-capitalize">' . e($status) . '</span>';
    }
}

$box = static function (int $value, string $label, string $bg, string $icon): void {
    ?>
    <div class="col-lg-3 col-6">
        <div class="small-box <?= e($bg) ?>">
            <div class="inner">
                <h3><?= e((string) $value) ?></h3>
                <p><?= e($label) ?></p>
            </div>
            <div class="icon"><i class="fas <?= e($icon) ?>"></i></div>
        </div>
    </div>
    <?php
};

$usersByRole  = $usersByRole ?? [];
$weekByStatus = $weekByStatus ?? [];

require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <?php

    $box((int) ($stats['total_users'] ?? 0), 'Users', 'bg-info', 'fa-users');
    $box((int) ($usersByRole['doctor'] ?? 0), 'Doctors', 'bg-primary', 'fa-user-md');
    $box((int) ($usersByRole['patient'] ?? 0), 'Patients', 'bg-success', 'fa-user-injured');
    $box((int) ($stats['appointments_today'] ?? 0), 'Today', 'bg-teal', 'fa-calendar-day');
    $box((int) ($stats['total_appointments'] ?? 0), 'Appointments', 'bg-secondary', 'fa-calendar-check');
    $box((int) ($stats['pending_appointments'] ?? 0), 'Pending', 'bg-warning', 'fa-hourglass-half');
    $box((int) ($stats['completed_appointments'] ?? 0), 'Completed', 'bg-success', 'fa-check-circle');
    $box((int) ($stats['total_prescriptions'] ?? 0), 'Prescriptions', 'bg-danger', 'fa-file-prescription');
    ?>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title mb-0">This Week by Status</h3></div>
    <div class="card-body">
        <div class="row">
            <?php foreach (['pending' => 'warning', 'confirmed' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'] as $st => $cls): ?>
                <div class="col-md-3 col-6">
                    <div class="info-box">
                        <span class="info-box-icon bg-<?= e($cls) ?>"><i class="fas fa-calendar-week"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-capitalize"><?= e($st) ?></span>
                            <span class="info-box-number"><?= e((string) ($weekByStatus[$st] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title mb-0">Latest Appointments</h3></div>
    <div class="card-body p-0">
        <?php if (empty($latest)): ?>
            <div class="p-4 text-center text-muted">No appointments yet.</div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest as $a): ?>
                        <tr>
                            <td><?= e((string) $a['id']) ?></td>
                            <td><?= e((string) ($a['patient_name'] ?? '')) ?></td>
                            <td><?= e((string) ($a['doctor_name'] ?? '')) ?></td>
                            <td><?= e(formatDate((string) $a['appt_date'])) ?></td>
                            <td><?= e(formatTime((string) $a['appt_time'])) ?></td>
                            <td><?= dash_badge((string) $a['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
