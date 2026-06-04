<?php
declare(strict_types=1);

$pageTitle    = 'Edit User';
$contentTitle = 'Edit User';

$eid      = (int) $editUser['id'];
$isActive = (int) $editUser['is_active'] === 1;
$avatar   = (string) ($editUser['avatar'] ?? '');
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Edit User #<?= e((string) $eid) ?></h3>
            </div>
            <form method="post" action="index.php?page=users&amp;action=update&amp;id=<?= e((string) $eid) ?>" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>

                    <?php if ($avatar !== ''): ?>
                        <div class="form-group">
                            <label class="d-block">Current Avatar</label>
                            <img src="<?= e(PUBLIC_URL . '/uploads/avatars/' . rawurlencode($avatar)) ?>"
                                 alt="Avatar" class="img-thumbnail" style="max-width:120px;">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control"
                               maxlength="120" required autofocus
                               value="<?= e((string) $editUser['name']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone <span class="text-muted">(optional)</span></label>
                        <input type="text" id="phone" name="phone" class="form-control"
                               maxlength="20" value="<?= e((string) ($editUser['phone'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="avatar">Avatar <span class="text-muted">(optional)</span></label>
                        <input type="file" id="avatar" name="avatar" class="form-control-file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <small class="form-text text-muted">JPG or PNG only, max 1 MB.</small>
                    </div>

                    <hr>

                    <div class="form-group">
                        <label>Email <span class="text-muted">(read-only)</span></label>
                        <input type="email" class="form-control" disabled
                               value="<?= e((string) $editUser['email']) ?>">
                    </div>

                    <div class="form-group">
                        <label>Role <span class="text-muted">(read-only)</span></label>
                        <input type="text" class="form-control text-capitalize" disabled
                               value="<?= e((string) $editUser['role']) ?>">
                    </div>

                    <div class="form-group mb-0">
                        <label class="d-block">Status</label>
                        <?php if ($isActive): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Inactive</span>
                        <?php endif; ?>
                        <small class="form-text text-muted">Change status from the users list.</small>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Changes
                    </button>
                    <a href="index.php?page=users" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
