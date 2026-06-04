<?php
declare(strict_types=1);

$navUser = (isset($user) && is_array($user)) ? $user : Auth::currentUser();
$navName = e((string) ($navUser['name'] ?? ''));
$navRole = e((string) ($navUser['role'] ?? ''));
?>
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
    </ul>

    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#">
                <i class="fas fa-user-circle"></i>
                <span class="d-none d-sm-inline ml-1"><?= $navName ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <span class="dropdown-item-text text-muted small">
                    Signed in as <strong><?= $navName ?></strong><br>
                    Role: <?= $navRole ?>
                </span>
                <div class="dropdown-divider"></div>
                <form method="post" action="index.php?page=auth&amp;action=logout" class="px-2 py-1">
                    <?= CSRF::field() ?>
                    <button type="submit" class="btn btn-default btn-block btn-sm">
                        <i class="fas fa-sign-out-alt mr-1"></i> Logout
                    </button>
                </form>
            </div>
        </li>
    </ul>
</nav>
