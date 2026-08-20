<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

if (!isPost() || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    flash('error', 'Invalid request.');
    redirect(SITE_URL . '/reminders/index.php');
}

global $pdo;

$id = (int) ($_POST['id'] ?? 0);
$title = sanitize($_POST['title'] ?? '');
$scheduledTimeInput = sanitize($_POST['scheduled_time'] ?? '');
$botToken = sanitize($_POST['bot_token'] ?? '');
$scheduledTimestamp = $scheduledTimeInput !== '' ? strtotime($scheduledTimeInput) : false;
$scheduledTime = $scheduledTimestamp !== false ? date('Y-m-d H:i:00', $scheduledTimestamp) : '';
$recipientChatIds = arrayValueList($_POST['recipient_chat_ids'] ?? []);
$messageTexts = $_POST['message_text'] ?? [];
$sortOrders = $_POST['sort_order'] ?? [];
$isEdit = $id > 0;

$messages = [];
foreach ($messageTexts as $index => $text) {
    $message = sanitize($text);
    if ($message === '') {
        continue;
    }
    $messages[] = [
        'sort_order' => max(1, (int) ($sortOrders[$index] ?? $index + 1)),
        'message_text' => $message,
    ];
}

if ($title === '' || $scheduledTime === '' || $botToken === '' || !$recipientChatIds || !$messages) {
    flash('error', 'Title, schedule, sender bot token, at least one recipient, and at least one message are required.');
    redirect(SITE_URL . '/reminders/' . ($id > 0 ? 'edit.php?id=' . $id : 'add.php'));
}

if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,}$/', $botToken)) {
    flash('error', 'Invalid sender bot token format.');
    redirect(SITE_URL . '/reminders/' . ($id > 0 ? 'edit.php?id=' . $id : 'add.php'));
}

usort($messages, static function (array $left, array $right): int {
    return $left['sort_order'] <=> $right['sort_order'];
});

$pdo->beginTransaction();

if ($id > 0) {
    $stmt = $pdo->prepare('UPDATE reminders SET title = :title, scheduled_time = :scheduled_time, bot_token = :bot_token WHERE id = :id');
    $stmt->execute([
        ':title' => $title,
        ':scheduled_time' => $scheduledTime,
        ':bot_token' => $botToken,
        ':id' => $id,
    ]);

    $pdo->prepare('DELETE FROM reminder_messages WHERE reminder_id = :id')->execute([':id' => $id]);
    $pdo->prepare('DELETE FROM reminder_recipients WHERE reminder_id = :id')->execute([':id' => $id]);
} else {
    $stmt = $pdo->prepare('INSERT INTO reminders (title, scheduled_time, bot_token, status) VALUES (:title, :scheduled_time, :bot_token, :status)');
    $stmt->execute([
        ':title' => $title,
        ':scheduled_time' => $scheduledTime,
        ':bot_token' => $botToken,
        ':status' => 'pending',
    ]);
    $id = (int) $pdo->lastInsertId();
}

$messageStmt = $pdo->prepare('INSERT INTO reminder_messages (reminder_id, message_text, sort_order) VALUES (:reminder_id, :message_text, :sort_order)');
foreach ($messages as $message) {
    $messageStmt->execute([
        ':reminder_id' => $id,
        ':message_text' => $message['message_text'],
        ':sort_order' => $message['sort_order'],
    ]);
}

$recipientStmt = $pdo->prepare('INSERT INTO reminder_recipients (reminder_id, chat_id) VALUES (:reminder_id, :chat_id)');
foreach ($recipientChatIds as $chatId) {
    $recipientStmt->execute([
        ':reminder_id' => $id,
        ':chat_id' => $chatId,
    ]);
}

$pdo->commit();

flash('success', $isEdit ? 'Reminder updated successfully.' : 'Reminder created successfully.');
redirect(SITE_URL . '/reminders/index.php');
