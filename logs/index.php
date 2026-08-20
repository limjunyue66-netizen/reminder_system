<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;

$pageTitle = 'Message Logs';
$activePage = 'logs';

$qTitle = sanitize($_GET['title'] ?? '');
$qChat = sanitize($_GET['chat_id'] ?? '');
$qMessage = sanitize($_GET['message'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');

$where = [];
$params = [];

if ($qTitle !== '') {
    $where[] = 'r.title LIKE :title';
    $params[':title'] = '%' . $qTitle . '%';
}

if ($qChat !== '') {
    $where[] = 'ml.chat_id LIKE :chat_id';
    $params[':chat_id'] = '%' . $qChat . '%';
}

if ($qMessage !== '') {
    $where[] = 'ml.message_text LIKE :message';
    $params[':message'] = '%' . $qMessage . '%';
}

if ($status !== '' && in_array($status, ['sent', 'failed'], true)) {
    $where[] = 'ml.status = :status';
    $params[':status'] = $status;
}

if ($filter === 'today') {
    $where[] = 'DATE(ml.sent_time) = CURDATE()';
} elseif ($filter === 'past7days') {
    $where[] = 'ml.sent_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
}

$sql = 'SELECT ml.*, r.title, r.scheduled_time
        FROM message_logs ml
        INNER JOIN reminders r ON r.id = ml.reminder_id';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY ml.sent_time DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Message Logs</h1>
    <a href="<?= e(SITE_URL) ?>/reminders/index.php" class="btn btn-outline-primary">Back to Reminders</a>
</div>

<form class="card card-body shadow-sm border-0 mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-3"><input type="text" name="title" value="<?= e($qTitle) ?>" class="form-control" placeholder="Reminder title"></div>
        <div class="col-md-3"><input type="text" name="chat_id" value="<?= e($qChat) ?>" class="form-control" placeholder="Chat ID"></div>
        <div class="col-md-3"><input type="text" name="message" value="<?= e($qMessage) ?>" class="form-control" placeholder="Message content"></div>
        <div class="col-md-1">
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="sent" <?= $status === 'sent' ? 'selected' : '' ?>>Sent</option>
                <option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="filter" class="form-select">
                <option value="">All time</option>
                <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="past7days" <?= $filter === 'past7days' ? 'selected' : '' ?>>Past 7 days</option>
            </select>
        </div>
        <div class="col-12">
            <button class="btn btn-outline-primary">Apply Filter</button>
        </div>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Reminder</th>
                <th>Chat ID</th>
                <th>Message</th>
                <th>Status</th>
                <th>Sent Time</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e($log['title']) ?></td>
                    <td><?= e($log['chat_id']) ?></td>
                    <td><?= e($log['message_text']) ?></td>
                    <td><?= getStatusBadge($log['status']) ?></td>
                    <td><?= e(formatDateTime($log['sent_time'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$logs): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No logs found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
