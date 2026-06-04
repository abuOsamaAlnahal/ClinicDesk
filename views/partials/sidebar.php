<?php
declare(strict_types=1);

$sbUser = (isset($user) && is_array($user)) ? $user : Auth::currentUser();
$sbName = e((string) ($sbUser['name'] ?? ''));
$sbRole = (string) ($sbUser['role'] ?? '');

$currentPage = isset($_GET['page']) ? (string) $_GET['page'] : 'dashboard';

$menus = [
    'admin' => [
        ['dashboard', 'Dashboard', 'fas fa-tachometer-alt'],
        ['users', 'Users', 'fas fa-users'],
        ['doctors', 'Doctors', 'fas fa-user-md'],
        ['specializations', 'Specializations', 'fas fa-stethoscope'],
        ['appointments', 'Appointments', 'fas fa-calendar-check'],
        ['prescriptions', 'Prescriptions', 'fas fa-file-prescription'],
        ['reports', 'Reports', 'fas fa-chart-bar'],
    ],
    'doctor' => [
        ['dashboard', 'Dashboard', 'fas fa-tachometer-alt'],
        ['appointments', 'My Appointments', 'fas fa-calendar-check'],
        ['prescriptions', 'Prescriptions', 'fas fa-file-prescription'],
        ['doctors', 'My Doctor Record', 'fas fa-user-md', 'edit_own'],
        ['profile', 'My Profile', 'fas fa-id-card'],
    ],
    'patient' => [
        ['dashboard', 'Dashboard', 'fas fa-tachometer-alt'],
        ['appointments', 'My Appointments', 'fas fa-calendar-check'],
        ['prescriptions', 'My Prescriptions', 'fas fa-file-prescription'],
        ['profile', 'My Profile', 'fas fa-id-card'],
    ],
];

$items = $menus[$sbRole] ?? [['dashboard', 'Dashboard', 'fas fa-tachometer-alt']];
?>
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="index.php?page=dashboard" class="brand-link text-center">
        <span class="brand-text font-weight-light"><b>Clinic</b>Desk</span>
    </a>

    <div class="sidebar">
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="info">
                <span class="d-block text-white"><?= $sbName ?></span>
                <span class="d-block text-muted small text-capitalize"><?= e($sbRole) ?></span>
            </div>
        </div>

        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <?php foreach ($items as $item): ?>
                    <?php
                    $page   = $item[0];
                    $label  = $item[1];
                    $icon   = $item[2];
                    $action = $item[3] ?? '';
                    $href   = 'index.php?page=' . $page . ($action !== '' ? '&action=' . $action : '');
                    ?>
                    <li class="nav-item">
                        <a href="<?= e($href) ?>"
                           class="nav-link<?= $page === $currentPage ? ' active' : '' ?>">
                            <i class="nav-icon <?= e($icon) ?>"></i>
                            <p><?= e($label) ?></p>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</aside>
