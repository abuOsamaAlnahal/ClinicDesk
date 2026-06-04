<?php
declare(strict_types=1);

$pageTitle    = 'Appointments';
$contentTitle = 'Appointments';

if (!function_exists('appt_status_badge')) {
    function appt_status_badge(string $status): string
    {
        $map = [
            'pending'   => 'warning',
            'confirmed' => 'info',
            'completed' => 'success',
            'cancelled' => 'secondary',
        ];
        $cls = $map[$status] ?? 'secondary';
        return '<span class="badge badge-' . $cls . ' text-capitalize">' . e($status) . '</span>';
    }
}

$filterValues = $filterValues ?? [];

$pairs = [];
foreach (['status', 'doctor_id', 'patient_name', 'date_from', 'date_to'] as $k) {
    if (($filterValues[$k] ?? '') !== '') {
        $pairs[] = $k . '=' . rawurlencode((string) $filterValues[$k]);
    }
}
$pagerQs = $pairs === [] ? '' : '&amp;' . implode('&amp;', $pairs);

$todayAppointments = $todayAppointments ?? [];

require VIEWS_PATH . '/partials/header.php';
?>
<?php if ($role === 'patient'): ?>
    <div class="mb-3">
        <a href="index.php?page=appointments&amp;action=create" class="btn btn-primary">
            <i class="fas fa-calendar-plus mr-1"></i> Book Appointment
        </a>
    </div>
<?php endif; ?>

<?php if ($role === 'doctor'): ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-calendar-day mr-1"></i> Today's Schedule</h3>
        </div>
        <div class="card-body p-0">
            <?php if (empty($todayAppointments)): ?>
                <div class="p-4 text-center text-muted">No appointments scheduled for today.</div>
            <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:90px;">Time</th>
                            <th>Patient</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Reason</th>
                            <th style="width:80px;" class="text-right">View</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($todayAppointments as $t): ?>
                            <tr>
                                <td><?= e(formatTime((string) $t['appt_time'])) ?></td>
                                <td><?= e((string) ($t['patient_name'] ?? '')) ?></td>
                                <td><?= e((string) ($t['patient_phone'] ?? '')) ?></td>
                                <td><?= appt_status_badge((string) $t['status']) ?></td>
                                <td><?= e((string) ($t['reason'] ?? '')) ?></td>
                                <td class="text-right">
                                    <a class="btn btn-default btn-sm"
                                       href="index.php?page=appointments&amp;action=show&amp;id=<?= e((string) $t['id']) ?>">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (in_array($role, ['admin', 'doctor', 'patient'], true)): ?>
    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title mb-0">Filters</h3></div>
        <form method="get" action="index.php" class="card-body">
            <input type="hidden" name="page" value="appointments">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="f_status">Status</label>
                    <select id="f_status" name="status" class="form-control">
                        <option value="">All</option>
                        <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($filterValues['status'] ?? '') === $st ? 'selected' : '' ?>>
                                <?= e(ucfirst($st)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($role === 'admin'): ?>
                <div class="form-group col-md-3">
                    <label for="f_doctor">Doctor</label>
                    <select id="f_doctor" name="doctor_id" class="form-control">
                        <option value="">All</option>
                        <?php foreach (($doctorsForFilter ?? []) as $d): ?>
                            <option value="<?= e((string) $d['id']) ?>"
                                <?= (string) ($filterValues['doctor_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>>
                                <?= e((string) ($d['user_name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="f_patient">Patient Name</label>
                    <input type="text" id="f_patient" name="patient_name" class="form-control"
                           value="<?= e((string) ($filterValues['patient_name'] ?? '')) ?>">
                </div>
                <?php endif; ?>
                <div class="form-group col-md-2">
                    <label for="f_from">From</label>
                    <input type="date" id="f_from" name="date_from" class="form-control"
                           value="<?= e((string) ($filterValues['date_from'] ?? '')) ?>">
                </div>
                <div class="form-group col-md-2">
                    <label for="f_to">To</label>
                    <input type="date" id="f_to" name="date_to" class="form-control"
                           value="<?= e((string) ($filterValues['date_to'] ?? '')) ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-filter mr-1"></i> Apply
            </button>
            <a href="index.php?page=appointments" class="btn btn-default btn-sm">Reset</a>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">
            <?= $role === 'patient' ? 'My Appointments' : ($role === 'doctor' ? 'My Schedule' : 'All Appointments') ?>
        </h3>
    </div>

    <div class="card-body p-0">
        <?php if (empty($appointments)): ?>
            <div class="p-4 text-center text-muted">No appointments found.</div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <?php if ($role === 'doctor'): ?>
                            <th>Patient</th>
                            <th>Phone</th>
                        <?php else: ?>
                            <?php if ($role === 'admin'): ?><th>Patient</th><?php endif; ?>
                            <th>Doctor</th>
                            <th>Specialization</th>
                        <?php endif; ?>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Reason</th>
                        <th>Notes</th>
                        <th style="width:250px;" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $a): ?>
                        <?php
                        $aid    = (int) $a['id'];
                        $status = (string) $a['status'];
                        ?>
                        <tr>
                            <td><?= e((string) $aid) ?></td>
                            <?php if ($role === 'doctor'): ?>
                                <td><?= e((string) ($a['patient_name'] ?? '')) ?></td>
                                <td><?= e((string) ($a['patient_phone'] ?? '')) ?></td>
                            <?php else: ?>
                                <?php if ($role === 'admin'): ?>
                                    <td><?= e((string) ($a['patient_name'] ?? '')) ?></td>
                                <?php endif; ?>
                                <td><?= e((string) ($a['doctor_name'] ?? '')) ?></td>
                                <td><?= e((string) ($a['specialization_name'] ?? '')) ?></td>
                            <?php endif; ?>
                            <td><?= e(formatDate((string) $a['appt_date'])) ?></td>
                            <td><?= e(formatTime((string) $a['appt_time'])) ?></td>
                            <td><?= appt_status_badge($status) ?></td>
                            <td><?= e((string) ($a['reason'] ?? '')) ?></td>
                            <td><?= e((string) ($a['doctor_notes'] ?? '')) ?></td>

                            <td class="text-right">
                                <a class="btn btn-default btn-sm btn-block mb-1"
                                   href="index.php?page=appointments&amp;action=show&amp;id=<?= e((string) $aid) ?>">
                                    <i class="fas fa-eye mr-1"></i> View
                                </a>
                                <?php if ($role === 'patient'): ?>
                                    <?php if (in_array($status, ['pending', 'confirmed'], true)): ?>
                                        <form method="post"
                                              action="index.php?page=appointments&amp;action=cancel&amp;id=<?= e((string) $aid) ?>"
                                              onsubmit="return confirm('Cancel this appointment?');">
                                            <?= CSRF::field() ?>
                                            <button type="submit" class="btn btn-warning btn-sm btn-block">Cancel</button>
                                        </form>
                                    <?php endif; ?>
                                <?php elseif ($role === 'doctor' && $status !== 'cancelled'): ?>
                                    <form method="post"
                                          action="index.php?page=appointments&amp;action=update_status&amp;id=<?= e((string) $aid) ?>">
                                        <?= CSRF::field() ?>
                                        <div class="input-group input-group-sm">
                                            <select name="status" class="form-control form-control-sm">
                                                <?php foreach (['confirmed', 'completed', 'cancelled'] as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>>
                                                        <?= e(ucfirst($st)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="input-group-append">
                                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                            </div>
                                        </div>
                                        <input type="text" name="doctor_notes" class="form-control form-control-sm mt-1"
                                               maxlength="5000" placeholder="Notes"
                                               value="<?= e((string) ($a['doctor_notes'] ?? '')) ?>">
                                    </form>
                                    <?php if ($status === 'completed'): ?>
                                        <a class="btn btn-outline-primary btn-sm btn-block mt-1"
                                           href="index.php?page=prescriptions&amp;action=create&amp;appointment_id=<?= e((string) $aid) ?>">
                                            <i class="fas fa-file-prescription mr-1"></i> Prescription
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php
    $pagerPage  = 'appointments';
    $pagerLabel = 'appointments';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
