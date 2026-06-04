<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= e(ADMINLTE_URL) ?>/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= e(ADMINLTE_URL) ?>/dist/css/adminlte.min.css">
</head>
<body class="hold-transition login-page">
    <div class="login-box">
        <div class="card card-outline card-primary">
            <div class="card-header text-center">
                <a href="index.php?page=auth&amp;action=login" class="h1"><b>Clinic</b>Desk</a>
            </div>
            <div class="card-body">
                <p class="login-box-msg">Sign in to start your session</p>

                <?php require VIEWS_PATH . '/partials/alerts.php'; ?>

                <form method="post" action="index.php?page=auth&amp;action=login">
                    <?= CSRF::field() ?>

                    <div class="input-group mb-3">
                        <input type="email" name="email" class="form-control"
                               placeholder="Email" required autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-envelope"></span></div>
                        </div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password" class="form-control"
                               placeholder="Password" required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-lock"></span></div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="<?= e(ADMINLTE_URL) ?>/plugins/jquery/jquery.min.js"></script>
    <script src="<?= e(ADMINLTE_URL) ?>/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(ADMINLTE_URL) ?>/dist/js/adminlte.min.js"></script>
</body>
</html>
