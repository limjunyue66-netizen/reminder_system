<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM reminders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$reminder = $stmt->fetch();

if (!$reminder) {
    flash('error', 'Reminder not found.');
    redirect(SITE_URL . '/reminders/index.php');
}

$messageStmt = $pdo->prepare('SELECT sort_order, message_text FROM reminder_messages WHERE reminder_id = :id ORDER BY sort_order ASC, id ASC');
$messageStmt->execute([':id' => $id]);
$reminderMessages = $messageStmt->fetchAll();

$recipientStmt = $pdo->prepare('SELECT chat_id FROM reminder_recipients WHERE reminder_id = :id ORDER BY id ASC');
$recipientStmt->execute([':id' => $id]);
$selectedChatIds = array_column($recipientStmt->fetchAll(), 'chat_id');

$usersList = $pdo->query('SELECT name, chat_id FROM users ORDER BY name ASC')->fetchAll();
$reminder['scheduled_time'] = str_replace(' ', 'T', substr((string) $reminder['scheduled_time'], 0, 16));
if (!array_key_exists('bot_token', $reminder) || sanitize($reminder['bot_token']) === '') {
    $reminder['bot_token'] = TELEGRAM_BOT_TOKEN;
}
$pageTitle = 'Edit Reminder';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/form.php';
include __DIR__ . '/../includes/footer.php';
