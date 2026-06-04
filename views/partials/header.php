<?php
declare(strict_types=1);

$pageTitle     = $pageTitle ?? APP_NAME;
$contentTitle  = $contentTitle ?? '';
$useDataTables = $useDataTables ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>

    <link rel="stylesheet" href="<?= e(ADMINLTE_URL) ?>/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= e(ADMINLTE_URL) ?>/dist/css/adminlte.min.css">
    <?php if ($useDataTables): ?>
    <link rel="stylesheet" href="<?= e(ADMINLTE_URL) ?>/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
    <?php endif; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <?php require VIEWS_PATH . '/partials/navbar.php'; ?>
    <?php require VIEWS_PATH . '/partials/sidebar.php'; ?>

    <div class="content-wrapper">
        <?php if ($contentTitle !== ''): ?>
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 h3"><?= e($contentTitle) ?></h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php?page=dashboard">Home</a></li>
                            <li class="breadcrumb-item active"><?= e($contentTitle) ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <section class="content pt-3">
            <div class="container-fluid">
                <?php require VIEWS_PATH . '/partials/alerts.php'; ?>
