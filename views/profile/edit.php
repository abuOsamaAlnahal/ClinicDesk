<?php
declare(strict_types=1);

$pageTitle    = 'My Profile';
$contentTitle = 'My Profile';
$avatar       = (string) ($profileUser['avatar'] ?? '');
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Profile Details</h3>
            </div>
            <form method="post" action="index.php?page=profile&amp;action=update" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>

                    <?php if ($avatar !== ''): ?>
                        <div class="form-group">
                            <label class="d-block">Current Photo</label>
                            <img src="<?= e(PUBLIC_URL . '/uploads/avatars/' . rawurlencode($avatar)) ?>"
                                 alt="Profile photo" class="img-thumbnail" style="max-width:120px;">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control"
                               maxlength="120" required autofocus
                               value="<?= e((string) $profileUser['name']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone <span class="text-muted">(optional)</span></label>
                        <input type="text" id="phone" name="phone" class="form-control"
                               maxlength="20" value="<?= e((string) ($profileUser['phone'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="avatar">Photo <span class="text-muted">(optional)</span></label>
                        <input type="file" id="avatar" name="avatar" class="form-control-file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <small class="form-text text-muted">JPG or PNG only, max 1 MB.</small>
                    </div>

                    <hr>
                    <div class="form-group">
                        <label>Email <span class="text-muted">(read-only)</span></label>
                        <input type="email" class="form-control" disabled value="<?= e((string) $profileUser['email']) ?>">
                    </div>
                    <div class="form-group mb-0">
                        <label>Role <span class="text-muted">(read-only)</span></label>
                        <input type="text" class="form-control text-capitalize" disabled value="<?= e((string) $profileUser['role']) ?>">
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save Changes
                    </button>
                    <a href="index.php?page=dashboard" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">Change Password</h3>
            </div>
            <form method="post" action="index.php?page=profile&amp;action=change_password">
                <div class="card-body">
                    <?= CSRF::field() ?>

                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password"
                               class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password"
                               class="form-control" minlength="8" required>
                        <small class="form-text text-muted">At least 8 characters.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="form-control" minlength="8" required>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key mr-1"></i> Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
