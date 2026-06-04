<?php
declare(strict_types=1);

$pageTitle    = 'My Doctor Record';
$contentTitle = 'My Doctor Record';
$allDays      = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

$specCur = (int) $doctor['specialization_id'];
$photo   = (string) ($doctor['photo'] ?? '');
$avatar  = (string) ($doctor['user_avatar'] ?? '');
$photoUrl = $photo !== ''
    ? PUBLIC_URL . '/uploads/doctor_photos/' . rawurlencode($photo)
    : ($avatar !== '' ? PUBLIC_URL . '/uploads/avatars/' . rawurlencode($avatar) : '');
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">My Doctor Record</h3>
            </div>
            <form method="post" action="index.php?page=doctors&amp;action=update_own" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>

                    <?php if ($photoUrl !== ''): ?>
                        <div class="form-group">
                            <label class="d-block">Current Photo</label>
                            <img src="<?= e($photoUrl) ?>"
                                 alt="Doctor photo" class="img-thumbnail" style="max-width:120px;">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Account <span class="text-muted">(read-only)</span></label>
                        <input type="text" class="form-control" disabled
                               value="<?= e((string) ($doctor['user_name'] ?? '')) ?> (<?= e((string) ($doctor['user_email'] ?? '')) ?>)">
                        <small class="form-text text-muted">Change your name, phone, and avatar from <a href="index.php?page=profile">My Profile</a>.</small>
                    </div>

                    <div class="form-group">
                        <label for="specialization_id">Specialization</label>
                        <select id="specialization_id" name="specialization_id" class="form-control" required>
                            <option value="">-- Select specialization --</option>
                            <?php foreach ($specializations as $sp): ?>
                                <option value="<?= e((string) $sp['id']) ?>"
                                    <?= (int) $sp['id'] === $specCur ? 'selected' : '' ?>>
                                    <?= e((string) $sp['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="consultation_fee">Consultation Fee</label>
                        <input type="number" step="0.01" min="0" max="999999.99"
                               id="consultation_fee" name="consultation_fee" class="form-control"
                               required value="<?= e(number_format((float) $doctor['consultation_fee'], 2, '.', '')) ?>">
                    </div>

                    <div class="form-group">
                        <label class="d-block">Available Days</label>
                        <?php foreach ($allDays as $day): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox"
                                       id="day_<?= e($day) ?>" name="available_days[]"
                                       value="<?= e($day) ?>"
                                       <?= in_array($day, $selectedDays, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="day_<?= e($day) ?>"><?= e($day) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-group">
                        <label for="bio">Bio <span class="text-muted">(optional)</span></label>
                        <textarea id="bio" name="bio" class="form-control" rows="3"><?= e((string) ($doctor['bio'] ?? '')) ?></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label for="photo">Doctor Photo <span class="text-muted">(optional)</span></label>
                        <input type="file" id="photo" name="photo" class="form-control-file" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                        <small class="form-text text-muted">JPG or PNG only, max 1 MB. Replaces the current photo.</small>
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
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
