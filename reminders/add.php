<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;

$usersList = $pdo->query('SELECT name, chat_id FROM users ORDER BY name ASC')->fetchAll();
$reminder = ['id' => 0, 'title' => '', 'scheduled_time' => '', 'bot_token' => TELEGRAM_BOT_TOKEN];
$reminderMessages = [];
$selectedChatIds = [];
$pageTitle = 'Add Reminder';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/form.php';
include __DIR__ . '/../includes/footer.php';
