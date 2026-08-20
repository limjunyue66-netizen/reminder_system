<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

if (!isPost()) {
    redirect(SITE_URL . '/users/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    flash('error', 'Invalid security token.');
    redirect(SITE_URL . '/users/index.php');
}

global $pdo;

$id = (int) ($_POST['id'] ?? 0);
$name = sanitize($_POST['name'] ?? '');
$chatId = sanitize($_POST['chat_id'] ?? '');
$tokenFromForm = sanitize($_POST['telegram_bot_token'] ?? '');

if ($chatId === '' && $tokenFromForm !== '' && $id === 0) {
    $resolved = fetchLatestPrivateChatFromToken($tokenFromForm);
    if (!$resolved['ok']) {
        flash('error', (string) ($resolved['error'] ?? 'Unable to fetch chat ID from Telegram.'));
        redirect(SITE_URL . '/users/form.php');
    }

    $chatId = sanitize($resolved['chat_id'] ?? '');
    if ($name === '') {
        $name = sanitize($resolved['name'] ?? '');
    }
}

if ($name === '' || $chatId === '') {
    flash('error', 'Name and chat ID are required. You can also provide bot token to auto-fetch chat ID.');
    redirect(SITE_URL . '/users/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

$check = $pdo->prepare('SELECT id FROM users WHERE chat_id = :chat_id AND id <> :id LIMIT 1');
$check->execute([
    ':chat_id' => $chatId,
    ':id' => $id,
]);

if ($check->fetch()) {
    flash('error', 'Chat ID already exists.');
    redirect(SITE_URL . '/users/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

if ($id > 0) {
    $stmt = $pdo->prepare('UPDATE users SET name = :name, chat_id = :chat_id WHERE id = :id');
    $stmt->execute([
        ':name' => $name,
        ':chat_id' => $chatId,
        ':id' => $id,
    ]);
    flash('success', 'User updated successfully.');
} else {
    $stmt = $pdo->prepare('INSERT INTO users (name, chat_id) VALUES (:name, :chat_id)');
    $stmt->execute([
        ':name' => $name,
        ':chat_id' => $chatId,
    ]);
    flash('success', 'User created successfully.');
}

redirect(SITE_URL . '/users/index.php');
