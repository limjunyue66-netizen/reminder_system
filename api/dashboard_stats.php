<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

header('Content-Type: application/json');

global $pdo;

$counts = [];
foreach ([
    'total_reminders' => 'SELECT COUNT(*) FROM reminders',
    'pending_reminders' => "SELECT COUNT(*) FROM reminders WHERE status = 'pending'",
    'sent_reminders' => "SELECT COUNT(*) FROM reminders WHERE status = 'sent'",
    'failed_reminders' => "SELECT COUNT(*) FROM reminders WHERE status = 'failed'",
    'partial_reminders' => "SELECT COUNT(*) FROM reminders WHERE status = 'partial'",
    'total_users' => 'SELECT COUNT(*) FROM users',
] as $key => $sql) {
    $counts[$key] = (int) $pdo->query($sql)->fetchColumn();
}

echo json_encode(['success' => true, 'data' => $counts]);
