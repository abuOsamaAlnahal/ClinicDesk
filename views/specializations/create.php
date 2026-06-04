<?php
declare(strict_types=1);

$pageTitle    = 'Add Specialization';
$contentTitle = 'Add Specialization';
require VIEWS_PATH . '/partials/header.php';
?>
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">New Specialization</h3>
            </div>
            <form method="post" action="index.php?page=specializations&amp;action=store">
                <div class="card-body">
                    <?= CSRF::field() ?>
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" class="form-control"
                               maxlength="100" required autofocus
                               placeholder="e.g. Cardiology">
                        <small class="form-text text-muted">Maximum 100 characters.</small>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-1"></i> Save
                    </button>
                    <a href="index.php?page=specializations" class="btn btn-default">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require VIEWS_PATH . '/partials/footer.php'; ?>
