<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;
$pageTitle = 'Reminders';
$activePage = 'reminders';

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
    $where[] = 'EXISTS (SELECT 1 FROM reminder_recipients rr2 WHERE rr2.reminder_id = r.id AND rr2.chat_id LIKE :chat_id)';
    $params[':chat_id'] = '%' . $qChat . '%';
}

if ($qMessage !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM reminder_messages rm2 WHERE rm2.reminder_id = r.id AND rm2.message_text LIKE :message)';
    $params[':message'] = '%' . $qMessage . '%';
}

if ($status !== '' && in_array($status, ['pending', 'sent', 'failed', 'partial'], true)) {
    $where[] = 'r.status = :status';
    $params[':status'] = $status;
}

if ($filter === 'today') {
    $where[] = 'DATE(r.scheduled_time) = CURDATE()';
} elseif ($filter === 'pending') {
    $where[] = "r.status = 'pending'";
} elseif ($filter === 'sent') {
    $where[] = "r.status = 'sent'";
} elseif ($filter === 'failed') {
    $where[] = "r.status = 'failed'";
} elseif ($filter === 'past7days') {
    $where[] = 'r.scheduled_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
}

$sql = 'SELECT r.id, r.title, r.scheduled_time, r.status,
               COUNT(DISTINCT rr.chat_id) AS recipient_count,
               COUNT(DISTINCT rm.id) AS message_count,
               GROUP_CONCAT(DISTINCT rr.chat_id ORDER BY rr.chat_id SEPARATOR ", ") AS chat_ids
        FROM reminders r
        LEFT JOIN reminder_recipients rr ON rr.reminder_id = r.id
        LEFT JOIN reminder_messages rm ON rm.reminder_id = r.id';

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY r.id ORDER BY r.scheduled_time DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reminders = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div id="pageAlerts"></div>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Reminders</h1>
    <a href="<?= e(SITE_URL) ?>/reminders/add.php" class="btn btn-primary">Add Reminder</a>
</div>

<form class="card card-body shadow-sm border-0 mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-3"><input type="text" name="title" value="<?= e($qTitle) ?>" class="form-control" placeholder="Reminder title"></div>
        <div class="col-md-2"><input type="text" name="chat_id" value="<?= e($qChat) ?>" class="form-control" placeholder="Chat ID"></div>
        <div class="col-md-3"><input type="text" name="message" value="<?= e($qMessage) ?>" class="form-control" placeholder="Message content"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                <?php foreach (['pending', 'sent', 'failed', 'partial'] as $item): ?>
                    <option value="<?= e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= e(ucfirst($item)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="filter" class="form-select">
                <option value="">All time</option>
                <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="sent" <?= $filter === 'sent' ? 'selected' : '' ?>>Sent</option>
                <option value="failed" <?= $filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                <option value="past7days" <?= $filter === 'past7days' ? 'selected' : '' ?>>Past 7 days</option>
            </select>
        </div>
        <div class="col-md-12">
            <button class="btn btn-outline-primary">Apply Filter</button>
            <a class="btn btn-outline-secondary" href="<?= e(SITE_URL) ?>/reminders/index.php">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Title</th>
                <th>Schedule</th>
                <th>Sequence</th>
                <th>Chat IDs</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($reminders as $reminder): ?>
                <tr>
                    <td><?= e($reminder['title']) ?></td>
                    <td><?= e(formatDateTime($reminder['scheduled_time'])) ?></td>
                    <td><?= (int) $reminder['message_count'] ?> messages</td>
                    <td style="max-width: 260px;"><?= e($reminder['chat_ids'] ?? '-') ?></td>
                    <td><?= getStatusBadge($reminder['status']) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(SITE_URL) ?>/reminders/edit.php?id=<?= (int) $reminder['id'] ?>">Edit</a>
                        <form class="d-inline" method="post" action="<?= e(SITE_URL) ?>/reminders/delete.php">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $reminder['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" data-confirm-delete="Delete this reminder?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reminders): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No reminders found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
