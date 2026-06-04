<?php
declare(strict_types=1);

$pageTitle    = 'Book Appointment';
$contentTitle = 'Book Appointment';
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-7">
        <?php if (empty($doctors)): ?>
            <div class="alert alert-info">
                <h5 class="mb-0"><i class="icon fas fa-info-circle"></i> No doctors are available yet</h5>
                Please check back later.
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">New Appointment</h3>
                </div>
                <form method="post" action="index.php?page=appointments&amp;action=store">
                    <div class="card-body">
                        <?= CSRF::field() ?>

                        <div class="form-group">
                            <label for="doctor_id">Doctor</label>
                            <select id="doctor_id" name="doctor_id" class="form-control" required autofocus>
                                <option value="">-- Select doctor --</option>
                                <?php foreach ($doctors as $d): ?>
                                    <option value="<?= e((string) $d['id']) ?>">
                                        <?= e((string) ($d['user_name'] ?? '')) ?>
                                        - <?= e((string) ($d['specialization_name'] ?? '')) ?>
                                        - Fee <?= e(number_format((float) $d['consultation_fee'], 2)) ?>
                                        (<?= e((string) $d['available_days']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">
                                The days shown in parentheses are when each doctor is available.
                            </small>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="appt_date">Date</label>
                                <input type="date" id="appt_date" name="appt_date" class="form-control"
                                       min="<?= e(date('Y-m-d')) ?>" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="appt_time">Time</label>
                                <select id="appt_time" name="appt_time" class="form-control" required>
                                    <option value="">-- Select time --</option>
                                    <?php foreach ($timeSlots as $slot): ?>
                                        <option value="<?= e($slot) ?>"><?= e($slot) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="reason">Reason <span class="text-muted">(optional)</span></label>
                            <textarea id="reason" name="reason" class="form-control" rows="3"
                                      maxlength="255" placeholder="Briefly describe your reason"></textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-plus mr-1"></i> Book
                        </button>
                        <a href="index.php?page=appointments" class="btn btn-default">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
