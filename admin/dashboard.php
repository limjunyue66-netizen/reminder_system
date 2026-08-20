<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
global $pdo;

$stats = [
    'total_reminders' => (int) $pdo->query('SELECT COUNT(*) FROM reminders')->fetchColumn(),
    'pending_reminders' => (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE status = 'pending'")->fetchColumn(),
    'sent_reminders' => (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE status = 'sent'")->fetchColumn(),
    'failed_reminders' => (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE status = 'failed'")->fetchColumn(),
    'partial_reminders' => (int) $pdo->query("SELECT COUNT(*) FROM reminders WHERE status = 'partial'")->fetchColumn(),
    'total_users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
];

$recentReminders = $pdo->query(
    'SELECT r.id, r.title, r.scheduled_time, r.status,
            COUNT(DISTINCT rr.chat_id) AS recipient_count,
            COUNT(DISTINCT rm.id) AS message_count
     FROM reminders r
     LEFT JOIN reminder_recipients rr ON rr.reminder_id = r.id
     LEFT JOIN reminder_messages rm ON rm.reminder_id = r.id
     GROUP BY r.id
     ORDER BY r.created_at DESC
     LIMIT 5'
)->fetchAll();

$recentLogs = $pdo->query(
    'SELECT ml.*, r.title
     FROM message_logs ml
     INNER JOIN reminders r ON r.id = ml.reminder_id
     ORDER BY ml.sent_time DESC
     LIMIT 10'
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div id="pageAlerts"></div>
<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => $value): ?>
        <div class="col-6 col-lg-2">
            <div class="card card-stat">
                <div class="card-body">
                    <div class="text-muted small text-uppercase"><?= e(str_replace('_', ' ', $label)) ?></div>
                    <div class="fs-4 fw-semibold"><?= (int) $value ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>Recent Reminders</strong>
                <a href="<?= e(SITE_URL) ?>/reminders/add.php" class="btn btn-primary btn-sm">New Reminder</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr>
                        <th>Title</th>
                        <th>Schedule</th>
                        <th>Recipients</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentReminders as $reminder): ?>
                        <tr>
                            <td><?= e($reminder['title']) ?></td>
                            <td><?= e(formatDateTime($reminder['scheduled_time'])) ?></td>
                            <td><?= (int) $reminder['recipient_count'] ?> / <?= (int) $reminder['message_count'] ?></td>
                            <td><?= getStatusBadge($reminder['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentReminders): ?>
                        <tr><td colspan="4" class="text-center text-muted">No reminders yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <strong>Recent Message Logs</strong>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                    <tr>
                        <th>Reminder</th>
                        <th>Chat ID</th>
                        <th>Status</th>
                        <th>Time</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td><?= e($log['title']) ?></td>
                            <td><?= e($log['chat_id']) ?></td>
                            <td><?= getStatusBadge($log['status']) ?></td>
                            <td><?= e(formatDateTime($log['sent_time'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentLogs): ?>
                        <tr><td colspan="4" class="text-center text-muted">No message logs yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
