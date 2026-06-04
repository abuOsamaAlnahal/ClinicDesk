<?php
declare(strict_types=1);

$pageTitle     = 'Prescriptions';
$contentTitle  = 'Prescriptions';
$useDataTables = true;
$role = Auth::role();

if (!function_exists('rx_download_cell')) {
    function rx_download_cell(array $row): string
    {
        if (empty($row['file_path'])) {
            return '<span class="text-muted">No file</span>';
        }
        $id = (int) $row['id'];
        return '<a class="btn btn-default btn-sm" href="index.php?page=prescriptions&amp;action=download&amp;id='
            . e((string) $id) . '"><i class="fas fa-file-pdf mr-1"></i>PDF</a>';
    }
}

require VIEWS_PATH . '/partials/header.php';
?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title mb-0">
            <?= $role === 'patient' ? 'My Prescriptions' : ($role === 'doctor' ? 'My Prescriptions' : 'All Prescriptions') ?>
        </h3>
    </div>
    <div class="card-body">
        <?php if (empty($prescriptions)): ?>
            <div class="p-4 text-center text-muted">No prescriptions found.</div>
        <?php else: ?>
            <table class="table table-hover mb-0 datatable" style="width:100%;">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <?php if ($role === 'doctor'): ?>
                            <th>Patient</th>
                        <?php elseif ($role === 'admin'): ?>
                            <th>Patient</th>
                            <th>Doctor</th>
                        <?php else: ?>
                            <th>Doctor</th>
                        <?php endif; ?>
                        <th>Date</th>
                        <th>Diagnosis</th>
                        <th>Medications</th>
                        <th>Notes</th>
                        <th style="width:200px;" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prescriptions as $row): ?>
                        <?php $pid = (int) $row['id']; ?>
                        <tr>
                            <td><?= e((string) $pid) ?></td>
                            <?php if ($role === 'doctor'): ?>
                                <td><?= e((string) ($row['patient_name'] ?? '')) ?></td>
                            <?php elseif ($role === 'admin'): ?>
                                <td><?= e((string) ($row['patient_name'] ?? '')) ?></td>
                                <td><?= e((string) ($row['doctor_name'] ?? '')) ?></td>
                            <?php else: ?>
                                <td><?= e((string) ($row['doctor_name'] ?? '')) ?></td>
                            <?php endif; ?>
                            <td><?= e(formatDate((string) ($row['appt_date'] ?? ''))) ?></td>
                            <td><?= e((string) $row['diagnosis']) ?></td>
                            <td><?= e((string) $row['medications']) ?></td>
                            <td><?= e((string) ($row['notes'] ?? '')) ?></td>
                            <td class="text-right">
                                <?php if ($role === 'doctor'): ?>
                                    <a class="btn btn-default btn-sm"
                                       href="index.php?page=prescriptions&amp;action=edit&amp;id=<?= e((string) $pid) ?>">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </a>
                                <?php endif; ?>
                                <?= rx_download_cell($row) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
