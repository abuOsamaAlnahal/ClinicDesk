<?php
declare(strict_types=1);

$pageTitle    = 'Doctors';
$contentTitle = 'Doctors';
require VIEWS_PATH . '/partials/header.php';
?>
<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">All Doctors</h3>
        <a href="index.php?page=doctors&amp;action=create" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus mr-1"></i> Add Doctor
        </a>
    </div>

    <div class="card-body p-0">
        <?php if (empty($doctorsList)): ?>
            <div class="p-4 text-center text-muted">
                No doctor profiles yet. Use <strong>Add Doctor</strong> to create one.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:70px;">#</th>
                        <th>Doctor</th>
                        <th>Email</th>
                        <th>Specialization</th>
                        <th style="width:120px;">Fee</th>
                        <th>Available Days</th>
                        <th style="width:160px;" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctorsList as $row): ?>
                        <?php $rid = (int) $row['id']; ?>
                        <tr>
                            <td><?= e((string) $rid) ?></td>
                            <td>
                                <?php
                                $rowImg = !empty($row['photo'])
                                    ? PUBLIC_URL . '/uploads/doctor_photos/' . rawurlencode((string) $row['photo'])
                                    : (!empty($row['user_avatar'])
                                        ? PUBLIC_URL . '/uploads/avatars/' . rawurlencode((string) $row['user_avatar'])
                                        : '');
                                ?>
                                <?php if ($rowImg !== ''): ?>
                                    <img src="<?= e($rowImg) ?>"
                                         alt="" class="img-circle mr-2" style="width:32px;height:32px;object-fit:cover;">
                                <?php endif; ?>
                                <?= e((string) ($row['user_name'] ?? '')) ?>
                            </td>
                            <td><?= e((string) ($row['user_email'] ?? '')) ?></td>
                            <td>
                                <span class="badge badge-info"><?= e((string) ($row['specialization_name'] ?? '')) ?></span>
                            </td>
                            <td><?= e(number_format((float) $row['consultation_fee'], 2)) ?></td>
                            <td>
                                <?php foreach (array_filter(array_map('trim', explode(',', (string) $row['available_days']))) as $day): ?>
                                    <span class="badge badge-light border"><?= e($day) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-right">
                                <a href="index.php?page=doctors&amp;action=edit&amp;id=<?= e((string) $rid) ?>"
                                   class="btn btn-default btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="post"
                                      action="index.php?page=doctors&amp;action=delete&amp;id=<?= e((string) $rid) ?>"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this doctor profile? The user account will be kept.');">
                                    <?= CSRF::field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php
    $pagerPage  = 'doctors';
    $pagerLabel = 'doctors';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
