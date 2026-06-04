<?php
declare(strict_types=1);

$pageTitle     = 'Reports';
$contentTitle  = 'Appointment Report';
$useDataTables = true;

if (!function_exists('rep_badge')) {
    function rep_badge(string $status): string
    {
        $map = ['pending' => 'warning', 'confirmed' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'];
        $cls = $map[$status] ?? 'secondary';
        return '<span class="badge badge-' . $cls . ' text-capitalize">' . e($status) . '</span>';
    }
}

$exportPairs = [];
foreach (['status', 'doctor_id', 'patient_name', 'start_date', 'end_date'] as $k) {
    if (($filterValues[$k] ?? '') !== '') {
        $exportPairs[] = $k . '=' . rawurlencode((string) $filterValues[$k]);
    }
}
$exportQs = $exportPairs === [] ? '' : '&amp;' . implode('&amp;', $exportPairs);

require VIEWS_PATH . '/partials/header.php';
?>
<div class="card card-outline card-primary">
    <div class="card-header"><h3 class="card-title mb-0">Filters</h3></div>
    <form method="get" action="index.php" class="card-body">
        <input type="hidden" name="page" value="reports">
        <div class="form-row">
            <div class="form-group col-md-3">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">All</option>
                    <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($filterValues['status'] ?? '') === $st ? 'selected' : '' ?>>
                            <?= e(ucfirst($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-3">
                <label for="doctor_id">Doctor</label>
                <select id="doctor_id" name="doctor_id" class="form-control">
                    <option value="">All</option>
                    <?php foreach ($doctorsList as $d): ?>
                        <option value="<?= e((string) $d['id']) ?>"
                            <?= (string) ($filterValues['doctor_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>>
                            <?= e((string) ($d['user_name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-2">
                <label for="patient_name">Patient Name</label>
                <input type="text" id="patient_name" name="patient_name" class="form-control"
                       value="<?= e((string) ($filterValues['patient_name'] ?? '')) ?>">
            </div>
            <div class="form-group col-md-2">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" class="form-control" required
                       value="<?= e((string) ($filterValues['start_date'] ?? '')) ?>">
            </div>
            <div class="form-group col-md-2">
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" class="form-control" required
                       value="<?= e((string) ($filterValues['end_date'] ?? '')) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter mr-1"></i> Apply</button>
        <a href="index.php?page=reports" class="btn btn-default btn-sm">Reset</a>
        <a href="index.php?page=reports&amp;action=export_csv<?= $exportQs ?>" class="btn btn-success btn-sm">
            <i class="fas fa-file-csv mr-1"></i> Export CSV
        </a>
    </form>
</div>

<div class="row">
    <?php foreach (['pending' => 'warning', 'confirmed' => 'info', 'completed' => 'success', 'cancelled' => 'secondary'] as $st => $cls): ?>
        <div class="col-md-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-<?= e($cls) ?>"><i class="fas fa-calendar-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text text-capitalize"><?= e($st) ?></span>
                    <span class="info-box-number"><?= e((string) ($statusCounts[$st] ?? 0)) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">Results</h3>
        <span class="ml-auto text-muted small"><?= e((string) count($rows)) ?> row(s)</span>
    </div>
    <div class="card-body">
        <?php if (empty($rows)): ?>
            <div class="p-4 text-center text-muted">No appointments match the selected filters.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 datatable" style="width:100%;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Specialization</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Reason</th>
                            <th>Notes</th>
                            <th>Rx</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?= e((string) $r['id']) ?></td>
                                <td>
                                    <?= e((string) ($r['patient_name'] ?? '')) ?><br>
                                    <small class="text-muted"><?= e((string) ($r['patient_email'] ?? '')) ?></small>
                                </td>
                                <td>
                                    <?= e((string) ($r['doctor_name'] ?? '')) ?><br>
                                    <small class="text-muted"><?= e((string) ($r['doctor_email'] ?? '')) ?></small>
                                </td>
                                <td><?= e((string) ($r['specialization_name'] ?? '')) ?></td>
                                <td><?= e(formatDate((string) $r['appt_date'])) ?></td>
                                <td><?= e(formatTime((string) $r['appt_time'])) ?></td>
                                <td><?= rep_badge((string) $r['status']) ?></td>
                                <td><?= e((string) ($r['reason'] ?? '')) ?></td>
                                <td><?= e((string) ($r['doctor_notes'] ?? '')) ?></td>
                                <td>
                                    <?php if ((int) ($r['has_prescription'] ?? 0) === 1): ?>
                                        <span class="badge badge-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(formatDate((string) $r['created_at'], 'Y-m-d H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
