<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$admin = currentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(SITE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-xxl">
        <a class="navbar-brand fw-semibold" href="<?= e(SITE_URL) ?>/admin/dashboard.php">
            <i class="fa-brands fa-telegram me-2"></i><?= e(APP_NAME) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= e(SITE_URL) ?>/admin/dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'reminders' ? 'active' : '' ?>" href="<?= e(SITE_URL) ?>/reminders/index.php">Reminders</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>" href="<?= e(SITE_URL) ?>/users/index.php">Users</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'messages' ? 'active' : '' ?>" href="<?= e(SITE_URL) ?>/messages/index.php">Messages</a></li>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'logs' ? 'active' : '' ?>" href="<?= e(SITE_URL) ?>/logs/index.php">Logs</a></li>
            </ul>
            <div class="d-flex align-items-center text-white">
                <?php if ($admin): ?>
                    <span class="me-3 badge rounded-pill bg-white text-primary px-3 py-2"><i class="fa-solid fa-user-shield me-1"></i><?= e($admin['username']) ?></span>
                    <a class="btn btn-outline-light btn-sm px-3" href="<?= e(SITE_URL) ?>/admin/logout.php">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container-xxl py-4">
<?php if ($success = flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= e($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($error = flash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= e($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
