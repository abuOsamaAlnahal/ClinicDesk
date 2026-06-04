<?php
declare(strict_types=1);

$pageTitle    = 'Patient Dashboard';
$contentTitle = 'Patient Dashboard';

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
<div class="row">
    <div class="col-lg-2 col-6">
        <div class="small-box bg-secondary">
            <div class="inner"><h3><?= e((string) ($stats['total'] ?? 0)) ?></h3><p>Total</p></div>
            <div class="icon"><i class="fas fa-calendar"></i></div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3><?= e((string) ($stats['pending'] ?? 0)) ?></h3><p>Pending</p></div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-primary">
            <div class="inner"><h3><?= e((string) ($stats['confirmed'] ?? 0)) ?></h3><p>Confirmed</p></div>
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3><?= e((string) ($stats['completed'] ?? 0)) ?></h3><p>Completed</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-dark">
            <div class="inner"><h3><?= e((string) ($stats['cancelled'] ?? 0)) ?></h3><p>Cancelled</p></div>
            <div class="icon"><i class="fas fa-ban"></i></div>
        </div>
    </div>
    <div class="col-lg-2 col-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3><?= e((string) ($stats['prescriptions'] ?? 0)) ?></h3><p>Prescriptions</p></div>
            <div class="icon"><i class="fas fa-file-prescription"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex align-items-center">
                <h3 class="card-title mb-0">Upcoming Appointments</h3>
                <a href="index.php?page=appointments&amp;action=create" class="btn btn-primary btn-sm ml-auto">
                    <i class="fas fa-calendar-plus mr-1"></i> Book
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcoming)): ?>
                    <div class="p-4 text-center text-muted">No upcoming appointments.</div>
                <?php else: ?>
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Specialization</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($upcoming as $a): ?>
                                <tr>
                                    <td><?= e(formatDate((string) $a['appt_date'])) ?></td>
                                    <td><?= e(formatTime((string) $a['appt_time'])) ?></td>
                                    <td><?= e((string) ($a['doctor_name'] ?? '')) ?></td>
                                    <td><?= e((string) ($a['specialization_name'] ?? '')) ?></td>
                                    <td><?= dash_badge((string) $a['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Recent Prescriptions</h3></div>
            <div class="card-body p-0">
                <?php if (empty($recentRx)): ?>
                    <div class="p-4 text-center text-muted">No prescriptions yet.</div>
                <?php else: ?>
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Date</th><th>Doctor</th><th>Diagnosis</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($recentRx as $p): ?>
                                <tr>
                                    <td><?= e(formatDate((string) $p['appt_date'])) ?></td>
                                    <td><?= e((string) ($p['doctor_name'] ?? '')) ?></td>
                                    <td><?= e((string) $p['diagnosis']) ?></td>
                                    <td class="text-right">
                                        <?php if (!empty($p['file_path'])): ?>
                                            <a class="btn btn-default btn-sm"
                                               href="index.php?page=prescriptions&amp;action=download&amp;id=<?= e((string) $p['id']) ?>">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
