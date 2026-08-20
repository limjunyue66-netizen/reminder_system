<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

global $pdo;

$token = sanitize($_GET['token'] ?? ($_POST['token'] ?? ''));
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$validReset = null;

if ($tokenHash !== '') {
    $stmt = $pdo->prepare(
        'SELECT pr.id, pr.admin_id, a.username
         FROM password_resets pr
         INNER JOIN admins a ON a.id = pr.admin_id
         WHERE pr.token_hash = :token_hash AND pr.used_at IS NULL AND pr.expires_at > NOW()
         ORDER BY pr.created_at DESC
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => $tokenHash]);
    $validReset = $stmt->fetch();
}

if (isPost()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('error', 'Invalid security token.');
        redirect(SITE_URL . '/admin/reset_password.php?token=' . urlencode($token));
    }

    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!$validReset) {
        flash('error', 'Reset link is invalid or expired.');
        redirect(SITE_URL . '/admin/forgot_password.php');
    }

    if ($password === '' || strlen($password) < 8 || $password !== $confirm) {
        flash('error', 'Password must be at least 8 characters and match the confirmation.');
        redirect(SITE_URL . '/admin/reset_password.php?token=' . urlencode($token));
    }

    $pdo->beginTransaction();
    $update = $pdo->prepare('UPDATE admins SET password = :password WHERE id = :id');
    $update->execute([
        ':password' => password_hash($password, PASSWORD_BCRYPT),
        ':id' => $validReset['admin_id'],
    ]);

    $markUsed = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
    $markUsed->execute([':id' => $validReset['id']]);
    $pdo->commit();

    flash('success', 'Password reset successfully. Please log in.');
    redirect(SITE_URL . '/admin/login.php');
}

$pageTitle = 'Reset Password';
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
<body class="bg-primary-subtle">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-7 col-lg-4">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <i class="fa-solid fa-unlock-keyhole fa-3x text-primary mb-2"></i>
                        <h1 class="h4 mb-0">Reset Password</h1>
                    </div>
                    <?php if ($error = flash('error')): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($validReset): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" name="password" class="form-control" required minlength="8">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required minlength="8">
                            </div>
                            <button class="btn btn-primary w-100">Update Password</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger mb-0">Reset link is invalid or expired.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
