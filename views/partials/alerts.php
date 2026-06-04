<?php
declare(strict_types=1);

$__map = [
    'success' => 'success',
    'error'   => 'danger',
    'danger'  => 'danger',
    'warning' => 'warning',
    'info'    => 'info',
];

$__flashes = function_exists('get_flashes') ? get_flashes() : [];
foreach ($__flashes as $__f):
    $__type  = (string) ($__f['type'] ?? 'info');
    $__class = $__map[$__type] ?? 'info';
    $__msg   = e((string) ($__f['message'] ?? ''));
    ?>
    <div class="alert alert-<?= e($__class) ?> alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
        <?= $__msg ?>
    </div>
<?php endforeach; ?>
