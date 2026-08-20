<?php
declare(strict_types=1);

function loginAdmin(array $admin): void
{
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['last_activity'] = time();
    session_regenerate_id(true);
}

function logoutAdmin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
    }

    session_destroy();
}

function currentAdmin(): ?array
{
    global $pdo;

    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logoutAdmin();
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!$admin) {
        logoutAdmin();
        return null;
    }

    $_SESSION['last_activity'] = time();

    return $admin;
}

function isLoggedIn(): bool
{
    return currentAdmin() !== null;
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        redirect(SITE_URL . '/admin/login.php');
    }
}
