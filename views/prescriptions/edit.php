<?php
declare(strict_types=1);

$pageTitle    = 'Edit Prescription';
$contentTitle = 'Edit Prescription';

$pid      = (int) $presc['id'];
$hasFile  = !empty($presc['file_path']);
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    Prescription #<?= e((string) $pid) ?>
                    for <?= e((string) ($presc['patient_name'] ?? '')) ?>
                    - <?= e(formatDate((string) ($presc['appt_date'] ?? ''))) ?>
                    <?= e(formatTime((string) ($presc['appt_time'] ?? ''))) ?>
                </h3>
            </div>
            <form method="post" action="index.php?page=prescriptions&amp;action=update&amp;id=<?= e((string) $pid) ?>" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="id" value="<?= e((string) $pid) ?>">

                    <div class="form-group">
                        <label for="diagnosis">Diagnosis</label>
                        <textarea id="diagnosis" name="diagnosis" class="form-control" rows="3" required autofocus><?= e((string) $presc['diagnosis']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medications">Medications</label>
                        <textarea id="medications" name="medications" class="form-control" rows="3" required><?= e((string) $presc['medications']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes <span class="text-muted">(optional)</span></label>
                        <textarea id="notes" name="notes" class="form-control" rows="2"><?= e((string) ($presc['notes'] ?? '')) ?></textarea>
                    </div>

                    <div class="form-group mb-0">
                        <label for="pdf">Prescription PDF <span class="text-muted">(optional, max 3MB)</span></label>
                        <?php if ($hasFile): ?>
                            <div class="mb-2">
                                <a class="btn btn-default btn-sm"
                                   href="index.php?page=prescriptions&amp;action=download&amp;id=<?= e((string) $pid) ?>">
                                    <i class="fas fa-file-pdf mr-1"></i> Current file
                                </a>
                                <small class="text-muted ml-1">Uploading a new file replaces it.</small>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="pdf" name="pdf" class="form-control-file" accept="application/pdf">
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Changes</button>
                    <a href="index.php?page=prescriptions" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
