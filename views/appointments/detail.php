<?php
declare(strict_types=1);

$pageTitle    = 'Appointment Detail';
$contentTitle = 'Appointment Detail';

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

$aid    = (int) $appt['id'];
$status = (string) $appt['status'];

require VIEWS_PATH . '/partials/header.php';
?>
<div class="mb-3">
    <a href="index.php?page=appointments" class="btn btn-default btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back to list
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Appointment #<?= e((string) $aid) ?></h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <tbody>
                        <tr><th style="width:200px;">Status</th><td><?= appt_status_badge($status) ?></td></tr>
                        <tr><th>Patient</th><td><?= e((string) ($appt['patient_name'] ?? '')) ?></td></tr>
                        <tr><th>Doctor</th><td><?= e((string) ($appt['doctor_name'] ?? '')) ?></td></tr>
                        <tr><th>Specialization</th><td><?= e((string) ($appt['specialization_name'] ?? '')) ?></td></tr>
                        <tr><th>Date</th><td><?= e(formatDate((string) $appt['appt_date'])) ?></td></tr>
                        <tr><th>Time</th><td><?= e(formatTime((string) $appt['appt_time'])) ?></td></tr>
                        <tr><th>Reason</th><td><?= e((string) ($appt['reason'] ?? '')) ?: '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th>Doctor Notes</th><td><?= e((string) ($appt['doctor_notes'] ?? '')) ?: '<span class="text-muted">-</span>' ?></td></tr>
                        <tr><th>Created</th><td><?= e(formatDate((string) ($appt['created_at'] ?? ''), 'Y-m-d H:i')) ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">Actions</h3></div>
            <div class="card-body">
                <?php

                if ($prescription !== null):
                    ?>
                    <a class="btn btn-outline-secondary btn-block mb-2"
                       href="index.php?page=prescriptions">
                        <i class="fas fa-file-prescription mr-1"></i> View in Prescriptions
                    </a>
                    <?php if (!empty($prescription['file_path'])): ?>
                        <a class="btn btn-default btn-block mb-2"
                           href="index.php?page=prescriptions&amp;action=download&amp;id=<?= e((string) $prescription['id']) ?>">
                            <i class="fas fa-file-pdf mr-1"></i> Download Prescription PDF
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($role === 'patient'): ?>
                    <?php if (in_array($status, ['pending', 'confirmed'], true)): ?>
                        <form method="post"
                              action="index.php?page=appointments&amp;action=cancel&amp;id=<?= e((string) $aid) ?>"
                              onsubmit="return confirm('Cancel this appointment?');">
                            <?= CSRF::field() ?>
                            <button type="submit" class="btn btn-warning btn-block">Cancel Appointment</button>
                        </form>
                    <?php else: ?>
                        <p class="text-muted mb-0">No actions available.</p>
                    <?php endif; ?>

                <?php elseif ($role === 'doctor'): ?>
                    <?php if ($status === 'cancelled'): ?>
                        <p class="text-muted mb-0">This appointment is cancelled.</p>
                    <?php else: ?>
                        <form method="post"
                              action="index.php?page=appointments&amp;action=update_status&amp;id=<?= e((string) $aid) ?>">
                            <?= CSRF::field() ?>
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <?php foreach (['confirmed', 'completed', 'cancelled'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>>
                                            <?= e(ucfirst($st)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="doctor_notes">Notes</label>
                                <textarea id="doctor_notes" name="doctor_notes" class="form-control" rows="3"
                                          maxlength="5000"><?= e((string) ($appt['doctor_notes'] ?? '')) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Save</button>
                        </form>

                        <?php if ($status === 'completed'): ?>
                            <?php if ($prescription === null): ?>
                                <a class="btn btn-outline-primary btn-block mt-2"
                                   href="index.php?page=prescriptions&amp;action=create&amp;appointment_id=<?= e((string) $aid) ?>">
                                    <i class="fas fa-file-prescription mr-1"></i> Add Prescription
                                </a>
                            <?php else: ?>
                                <a class="btn btn-outline-primary btn-block mt-2"
                                   href="index.php?page=prescriptions&amp;action=edit&amp;id=<?= e((string) $prescription['id']) ?>">
                                    <i class="fas fa-edit mr-1"></i> Edit Prescription
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php else: ?>
                    <?php if ($status === 'cancelled'): ?>
                        <p class="text-muted mb-0">This appointment is cancelled and can no longer be changed.</p>
                    <?php else: ?>
                        <form method="post"
                              action="index.php?page=appointments&amp;action=update_status&amp;id=<?= e((string) $aid) ?>">
                            <?= CSRF::field() ?>
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>>
                                            <?= e(ucfirst($st)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Update Status</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
