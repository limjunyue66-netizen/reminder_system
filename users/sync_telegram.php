<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

if (!isPost() || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    flash('error', 'Invalid request.');
    redirect(SITE_URL . '/users/index.php');
}

global $pdo;

$result = fetchTelegramChatsFromUpdates();
if (!$result['ok']) {
    flash('error', 'Failed to fetch Telegram updates: ' . ($result['error'] ?? 'Unknown error'));
    redirect(SITE_URL . '/users/index.php');
}

$chats = $result['chats'];
if (!$chats) {
    flash('error', 'No chats found yet. Ask users to send a message to your bot first.');
    redirect(SITE_URL . '/users/index.php');
}

$selectStmt = $pdo->prepare('SELECT id FROM users WHERE chat_id = :chat_id LIMIT 1');
$insertStmt = $pdo->prepare('INSERT INTO users (name, chat_id) VALUES (:name, :chat_id)');
$updateStmt = $pdo->prepare('UPDATE users SET name = :name WHERE chat_id = :chat_id');

$created = 0;
$updated = 0;

foreach ($chats as $chat) {
    $name = sanitize($chat['name'] ?? '');
    $chatId = sanitize($chat['chat_id'] ?? '');
    if ($name === '' || $chatId === '') {
        continue;
    }

    $selectStmt->execute([':chat_id' => $chatId]);
    $exists = $selectStmt->fetch();

    if ($exists) {
        $updateStmt->execute([
            ':name' => $name,
            ':chat_id' => $chatId,
        ]);
        $updated++;
    } else {
        $insertStmt->execute([
            ':name' => $name,
            ':chat_id' => $chatId,
        ]);
        $created++;
    }
}

flash('success', "Telegram sync complete. Added {$created}, updated {$updated}.");
redirect(SITE_URL . '/users/index.php');
