<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/admin/dashboard.php');
}

global $pdo;
$resetLink = null;

if (isPost()) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        flash('error', 'Invalid security token.');
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch();

        if ($admin) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 900);

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS password_resets (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    admin_id INT UNSIGNED NOT NULL,
                    token_hash CHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME NULL DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_password_resets_admin (admin_id),
                    INDEX idx_password_resets_token (token_hash)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );

            $insert = $pdo->prepare('INSERT INTO password_resets (admin_id, token_hash, expires_at) VALUES (:admin_id, :token_hash, :expires_at)');
            $insert->execute([
                ':admin_id' => $admin['id'],
                ':token_hash' => $tokenHash,
                ':expires_at' => $expiresAt,
            ]);

            $resetLink = SITE_URL . '/admin/reset_password.php?token=' . $token;
        }

        flash('success', 'If the account exists, a reset link will be shown below.');
    }
}

$pageTitle = 'Forgot Password';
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
                        <i class="fa-solid fa-key fa-3x text-primary mb-2"></i>
                        <h1 class="h4 mb-0">Forgot Password</h1>
                    </div>
                    <?php if ($success = flash('success')): ?>
                        <div class="alert alert-success"><?= e($success) ?></div>
                    <?php endif; ?>
                    <?php if ($error = flash('error')): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>
                    <?php if ($resetLink): ?>
                        <div class="alert alert-info">
                            Reset link:
                            <div class="mt-2 text-break"><a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a></div>
                        </div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <button class="btn btn-primary w-100">Generate Reset Link</button>
                        <a href="<?= e(SITE_URL) ?>/admin/login.php" class="btn btn-link w-100">Back to login</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
