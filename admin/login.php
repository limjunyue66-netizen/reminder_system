<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/admin/dashboard.php');
}

$pageTitle = 'Admin Login';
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
<body class="auth-page">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card auth-card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="fa-brands fa-telegram fa-3x text-primary"></i>
                        </div>
                        <h1 class="h3 mb-1 page-title"><?= e(APP_NAME) ?></h1>
                        <p class="text-muted mb-0">Admin sign in</p>
                    </div>
                    <?php if ($success = flash('success')): ?>
                        <div class="alert alert-success"><?= e($success) ?></div>
                    <?php endif; ?>
                    <?php if ($error = flash('error')): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <div id="pageAlerts"></div>
                    <form id="loginForm" data-action="<?= e(SITE_URL) ?>/api/login.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control form-control-lg" required autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group input-group-lg">
                                <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
                                <button class="btn btn-outline-secondary" type="button" data-toggle-password="#password">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <button class="btn btn-primary w-100 py-2" type="submit">Login</button>
                    </form>
                    <div class="text-center mt-3">
                        <a href="<?= e(SITE_URL) ?>/admin/forgot_password.php">Forgot Password?</a>
                    </div>
                </div>
            </div>
            <div class="text-center text-muted small mt-3">
                Default admin: admin / Admin@1234
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(SITE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
