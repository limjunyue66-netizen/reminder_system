<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

if (!isPost()) {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$username = sanitize($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
    exit;
}

global $pdo;
$stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = :username LIMIT 1');
$stmt->execute([':username' => $username]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid login credentials.']);
    exit;
}

loginAdmin($admin);
echo json_encode([
    'success' => true,
    'message' => 'Login successful.',
    'redirect' => SITE_URL . '/admin/dashboard.php',
]);
