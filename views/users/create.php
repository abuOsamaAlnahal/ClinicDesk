<?php
declare(strict_types=1);

$pageTitle    = 'Add User';
$contentTitle = 'Add User';
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">New User</h3>
            </div>
            <form method="post" action="index.php?page=users&amp;action=store" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>

                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control"
                               maxlength="120" required autofocus placeholder="Full name">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               maxlength="180" required placeholder="user@example.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               minlength="8" required placeholder="At least 8 characters">
                        <small class="form-text text-muted">Minimum 8 characters.</small>
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" class="form-control" required>
                            <option value="">-- Select role --</option>
                            <option value="admin">Admin</option>
                            <option value="doctor">Doctor</option>
                            <option value="patient">Patient</option>
                        </select>
                    </div>

                    <div id="doctor-fields" class="d-none">
                        <div class="form-group">
                            <label for="specialization_id">Specialization</label>
                            <select id="specialization_id" name="specialization_id" class="form-control">
                                <option value="">-- Select specialization --</option>
                                <?php foreach (($specializations ?? []) as $s): ?>
                                    <option value="<?= e((string) $s['id']) ?>"><?= e((string) $s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="consultation_fee">Consultation Fee</label>
                            <input type="number" id="consultation_fee" name="consultation_fee" class="form-control"
                                   min="0" max="999999.99" step="0.01" placeholder="0.00">
                        </div>

                        <div class="form-group">
                            <label class="d-block">Available Days</label>
                            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $day): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox"
                                           id="day_<?= e($day) ?>" name="available_days[]" value="<?= e($day) ?>">
                                    <label class="form-check-label" for="day_<?= e($day) ?>"><?= e($day) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="form-group">
                            <label for="bio">Bio <span class="text-muted">(optional)</span></label>
                            <textarea id="bio" name="bio" class="form-control" rows="2"></textarea>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone <span class="text-muted">(optional)</span></label>
                        <input type="text" id="phone" name="phone" class="form-control"
                               maxlength="20" placeholder="Phone number">
                    </div>

                    <div class="form-group mb-0">
                        <label for="avatar">Avatar <span class="text-muted">(optional)</span></label>
                        <input type="file" id="avatar" name="avatar" class="form-control-file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <small class="form-text text-muted">JPG or PNG only, max 1 MB.</small>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save
                    </button>
                    <a href="index.php?page=users" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        var role = document.getElementById('role');
        var fields = document.getElementById('doctor-fields');
        function sync() {
            fields.classList.toggle('d-none', role.value !== 'doctor');
        }
        role.addEventListener('change', sync);
        sync();
    })();
</script>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
