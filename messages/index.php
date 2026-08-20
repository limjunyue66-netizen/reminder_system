<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;

$pageTitle = 'Messages';
$activePage = 'messages';
$q = sanitize($_GET['q'] ?? '');

$sql = 'SELECT rm.*, r.title, r.scheduled_time, r.status
        FROM reminder_messages rm
        INNER JOIN reminders r ON r.id = rm.reminder_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE r.title LIKE :q OR rm.message_text LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY r.scheduled_time DESC, rm.sort_order ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Messages</h1>
    <a href="<?= e(SITE_URL) ?>/reminders/add.php" class="btn btn-primary">Add Reminder</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6">
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search by reminder title or message content">
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-primary w-100">Search</button>
    </div>
</form>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Reminder</th>
                <th>Order</th>
                <th>Message</th>
                <th>Schedule</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $message): ?>
                <tr>
                    <td><?= e($message['title']) ?></td>
                    <td><?= (int) $message['sort_order'] ?></td>
                    <td><?= e($message['message_text']) ?></td>
                    <td><?= e(formatDateTime($message['scheduled_time'])) ?></td>
                    <td><?= getStatusBadge($message['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$messages): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No messages found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
