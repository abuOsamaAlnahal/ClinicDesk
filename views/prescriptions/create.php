<?php
declare(strict_types=1);

$pageTitle    = 'Create Prescription';
$contentTitle = 'Create Prescription';
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">
                    Prescription for <?= e((string) ($appt['patient_name'] ?? '')) ?>
                    - <?= e(formatDate((string) $appt['appt_date'])) ?>
                    <?= e(formatTime((string) $appt['appt_time'])) ?>
                </h3>
            </div>
            <form method="post" action="index.php?page=prescriptions&amp;action=store" enctype="multipart/form-data">
                <div class="card-body">
                    <?= CSRF::field() ?>
                    <input type="hidden" name="appointment_id" value="<?= e((string) $appt['id']) ?>">

                    <div class="form-group">
                        <label for="diagnosis">Diagnosis</label>
                        <textarea id="diagnosis" name="diagnosis" class="form-control" rows="3" required autofocus></textarea>
                    </div>
                    <div class="form-group">
                        <label for="medications">Medications</label>
                        <textarea id="medications" name="medications" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes <span class="text-muted">(optional)</span></label>
                        <textarea id="notes" name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="pdf">Prescription PDF <span class="text-muted">(optional, max 3MB)</span></label>
                        <input type="file" id="pdf" name="pdf" class="form-control-file" accept="application/pdf">
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                    <a href="index.php?page=prescriptions" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
