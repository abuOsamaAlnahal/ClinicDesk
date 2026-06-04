<?php
declare(strict_types=1);

$pageTitle    = 'Users';
$contentTitle = 'Users';

$roleBadges = [
    'admin'   => 'badge-danger',
    'doctor'  => 'badge-info',
    'patient' => 'badge-secondary',
];
$currentId    = (int) ($user['id'] ?? 0);
$filterValues = $filterValues ?? ['role' => '', 'q' => ''];

$pairs = [];
foreach (['role', 'q'] as $k) {
    if (($filterValues[$k] ?? '') !== '') {
        $pairs[] = $k . '=' . rawurlencode((string) $filterValues[$k]);
    }
}
$pagerQs = $pairs === [] ? '' : '&amp;' . implode('&amp;', $pairs);

require VIEWS_PATH . '/partials/header.php';
?>
<div class="card card-outline card-primary">
    <div class="card-header"><h3 class="card-title mb-0">Filters</h3></div>
    <form method="get" action="index.php" class="card-body">
        <input type="hidden" name="page" value="users">
        <div class="form-row">
            <div class="form-group col-md-3">
                <label for="f_role">Role</label>
                <select id="f_role" name="role" class="form-control">
                    <option value="">All roles</option>
                    <?php foreach (['admin', 'doctor', 'patient'] as $r): ?>
                        <option value="<?= e($r) ?>" <?= ($filterValues['role'] ?? '') === $r ? 'selected' : '' ?>>
                            <?= e(ucfirst($r)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-5">
                <label for="f_q">Search name or email</label>
                <input type="text" id="f_q" name="q" class="form-control"
                       value="<?= e((string) ($filterValues['q'] ?? '')) ?>" placeholder="Name or email">
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter mr-1"></i> Apply</button>
        <a href="index.php?page=users" class="btn btn-default btn-sm">Reset</a>
    </form>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title mb-0">All Users</h3>
        <a href="index.php?page=users&amp;action=create" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus mr-1"></i> Add User
        </a>
    </div>

    <div class="card-body p-0">
        <?php if (empty($usersList)): ?>
            <div class="p-4 text-center text-muted">
                No users found. Use <strong>Add User</strong> to create one.
            </div>
        <?php else: ?>
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:70px;">#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th style="width:100px;">Role</th>
                        <th>Phone</th>
                        <th style="width:90px;">Status</th>
                        <th style="width:170px;" class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usersList as $row): ?>
                        <?php
                        $rid       = (int) $row['id'];
                        $isActive  = (int) $row['is_active'] === 1;
                        $roleClass = $roleBadges[$row['role']] ?? 'badge-secondary';
                        $isSelf    = $rid === $currentId;
                        ?>
                        <tr>
                            <td><?= e((string) $rid) ?></td>
                            <td><?= e((string) $row['name']) ?></td>
                            <td><?= e((string) $row['email']) ?></td>
                            <td><span class="badge <?= e($roleClass) ?> text-capitalize"><?= e((string) $row['role']) ?></span></td>
                            <td><?= e((string) ($row['phone'] ?? '')) ?></td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <a href="index.php?page=users&amp;action=edit&amp;id=<?= e((string) $rid) ?>"
                                   class="btn btn-default btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <?php if ($isSelf): ?>
                                    <span class="badge badge-light ml-1">You</span>
                                <?php else: ?>
                                    <form method="post"
                                          action="index.php?page=users&amp;action=toggle&amp;id=<?= e((string) $rid) ?>"
                                          class="d-inline"
                                          onsubmit="return confirm('<?= $isActive ? 'Deactivate' : 'Activate' ?> this user?');">
                                        <?= CSRF::field() ?>
                                        <button type="submit"
                                                class="btn btn-sm <?= $isActive ? 'btn-warning' : 'btn-success' ?>">
                                            <?= $isActive ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php
    $pagerPage  = 'users';
    $pagerLabel = 'users';
    require VIEWS_PATH . '/partials/pagination.php';
    ?>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
