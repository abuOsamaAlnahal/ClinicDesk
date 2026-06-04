<?php
declare(strict_types=1);

$pageTitle     = 'Specializations';
$contentTitle  = 'Specializations';
$useDataTables = true;
require VIEWS_PATH . '/partials/header.php';
?>
<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">All Specializations</h3>
        <a href="index.php?page=specializations&amp;action=create" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus mr-1"></i> Add Specialization
        </a>
    </div>

    <div class="card-body">
        <?php if (empty($specializations)): ?>
            <div class="p-4 text-center text-muted">
                No specializations yet. Use <strong>Add Specialization</strong> to create one.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0 datatable" style="width:100%;">
                <thead>
                    <tr>
                        <th style="width:80px;">#</th>
                        <th>Name</th>
                        <th style="width:120px;" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($specializations as $row): ?>
                        <tr>
                            <td><?= e((string) $row['id']) ?></td>
                            <td><?= e((string) $row['name']) ?></td>
                            <td class="text-right">
                                <form method="post" action="index.php?page=specializations&amp;action=delete"
                                      onsubmit="return confirm('Delete this specialization?');"
                                      class="d-inline">
                                    <?= CSRF::field() ?>
                                    <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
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
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
