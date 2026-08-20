<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

if (PHP_SAPI !== 'cli') {
    $secret = $_GET['secret'] ?? '';
    if (!is_string($secret) || !hash_equals(CRON_SECRET, $secret)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

set_time_limit(0);
ignore_user_abort(true);

global $pdo;

$dueStmt = $pdo->prepare("SELECT * FROM reminders WHERE scheduled_time <= NOW() AND status = 'pending' ORDER BY scheduled_time ASC");
$dueStmt->execute();
$dueReminders = $dueStmt->fetchAll();

$summary = [
    'processed' => 0,
    'sent' => 0,
    'failed' => 0,
    'partial' => 0,
];

foreach ($dueReminders as $reminder) {
    $summary['processed']++;

    $messageStmt = $pdo->prepare('SELECT message_text, sort_order FROM reminder_messages WHERE reminder_id = :id ORDER BY sort_order ASC, id ASC');
    $messageStmt->execute([':id' => $reminder['id']]);
    $messages = $messageStmt->fetchAll();

    $recipientStmt = $pdo->prepare('SELECT chat_id FROM reminder_recipients WHERE reminder_id = :id ORDER BY id ASC');
    $recipientStmt->execute([':id' => $reminder['id']]);
    $recipients = $recipientStmt->fetchAll();

    if (!$messages || !$recipients) {
        $pdo->prepare("UPDATE reminders SET status = 'failed' WHERE id = :id")->execute([':id' => $reminder['id']]);
        $summary['failed']++;
        continue;
    }

    $sentCount = 0;
    $failedCount = 0;
    $senderToken = sanitize($reminder['bot_token'] ?? '');
    if ($senderToken === '') {
        $senderToken = TELEGRAM_BOT_TOKEN;
    }

    foreach ($recipients as $recipient) {
        foreach ($messages as $message) {
            $result = sendTelegramMessageByToken($senderToken, $recipient['chat_id'], $message['message_text']);
            $logStmt = $pdo->prepare(
                'INSERT INTO message_logs (reminder_id, chat_id, message_text, status, error_message, sent_time)
                 VALUES (:reminder_id, :chat_id, :message_text, :status, :error_message, NOW())'
            );
            $logStmt->execute([
                ':reminder_id' => $reminder['id'],
                ':chat_id' => $recipient['chat_id'],
                ':message_text' => $message['message_text'],
                ':status' => $result['ok'] ? 'sent' : 'failed',
                ':error_message' => $result['ok'] ? null : substr((string) $result['error'], 0, 255),
            ]);

            if ($result['ok']) {
                $sentCount++;
            } else {
                $failedCount++;
            }

            usleep(500000);
        }
    }

    if ($sentCount > 0 && $failedCount === 0) {
        $status = 'sent';
        $summary['sent']++;
    } elseif ($sentCount === 0 && $failedCount > 0) {
        $status = 'failed';
        $summary['failed']++;
    } else {
        $status = 'partial';
        $summary['partial']++;
    }

    $pdo->prepare('UPDATE reminders SET status = :status WHERE id = :id')->execute([
        ':status' => $status,
        ':id' => $reminder['id'],
    ]);
}

$output = sprintf(
    "Processed: %d, Sent: %d, Failed: %d, Partial: %d\n",
    $summary['processed'],
    $summary['sent'],
    $summary['failed'],
    $summary['partial']
);

if (PHP_SAPI === 'cli') {
    echo $output;
} else {
    header('Content-Type: text/plain');
    echo $output;
}
