<?php
declare(strict_types=1);

$pageTitle    = 'Doctor Dashboard';
$contentTitle = 'Doctor Dashboard';

if (!function_exists('dash_badge')) {
    function dash_badge(string $status): string
    {
        $map = ['pending' => 'warning', 'confirmed' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
        $cls = $map[$status] ?? 'secondary';
        return '<span class="badge badge-' . $cls . ' text-capitalize">' . e($status) . '</span>';
    }
}

require VIEWS_PATH . '/partials/header.php';
?>
<?php if (empty($hasProfile)): ?>
    <div class="alert alert-info">
        <h5 class="mb-1"><i class="icon fas fa-info-circle"></i> No doctor profile yet</h5>
        Your account does not have a doctor profile. Please ask an administrator to
        create one before you can manage appointments and prescriptions.
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-info">
                <div class="inner"><h3><?= e((string) ($stats['today_count'] ?? 0)) ?></h3><p>Today</p></div>
                <div class="icon"><i class="fas fa-calendar-day"></i></div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-teal">
                <div class="inner"><h3><?= e((string) ($stats['month_count'] ?? 0)) ?></h3><p>This Month</p></div>
                <div class="icon"><i class="fas fa-calendar-alt"></i></div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3><?= e((string) ($stats['pending_count'] ?? 0)) ?></h3><p>Pending</p></div>
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-primary">
                <div class="inner"><h3><?= e((string) ($stats['confirmed_count'] ?? 0)) ?></h3><p>Confirmed</p></div>
                <div class="icon"><i class="fas fa-calendar-check"></i></div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3><?= e((string) ($stats['completed_count'] ?? 0)) ?></h3><p>Completed</p></div>
                <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="small-box bg-danger">
                <div class="inner"><h3><?= e((string) ($stats['prescriptions_count'] ?? 0)) ?></h3><p>Prescriptions</p></div>
                <div class="icon"><i class="fas fa-file-prescription"></i></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Today's Appointments</h3></div>
                <div class="card-body p-0">
                    <?php if (empty($today)): ?>
                        <div class="p-4 text-center text-muted">No appointments today.</div>
                    <?php else: ?>
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Time</th><th>Patient</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($today as $a): ?>
                                    <tr>
                                        <td><?= e(formatTime((string) $a['appt_time'])) ?></td>
                                        <td><?= e((string) ($a['patient_name'] ?? '')) ?></td>
                                        <td><?= dash_badge((string) $a['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Upcoming Appointments</h3></div>
                <div class="card-body p-0">
                    <?php if (empty($upcoming)): ?>
                        <div class="p-4 text-center text-muted">No upcoming appointments.</div>
                    <?php else: ?>
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($upcoming as $a): ?>
                                    <tr>
                                        <td><?= e(formatDate((string) $a['appt_date'])) ?></td>
                                        <td><?= e(formatTime((string) $a['appt_time'])) ?></td>
                                        <td><?= e((string) ($a['patient_name'] ?? '')) ?></td>
                                        <td><?= dash_badge((string) $a['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
