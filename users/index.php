<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

$pageTitle = 'Users';
$activePage = 'users';
$q = sanitize($_GET['q'] ?? '');

global $pdo;
$sql = 'SELECT * FROM users';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE name LIKE :q OR chat_id LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div id="pageAlerts"></div>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Users</h1>
    <div class="d-flex gap-2">
        <form method="post" action="<?= e(SITE_URL) ?>/users/sync_telegram.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <button class="btn btn-outline-primary" title="Fetch chat IDs from Telegram getUpdates">
                <i class="fa-solid fa-rotate me-1"></i>Sync from Telegram
            </button>
        </form>
        <a href="<?= e(SITE_URL) ?>/users/form.php" class="btn btn-primary">Add User</a>
    </div>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6">
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search by name or chat ID">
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
                <th>Name</th>
                <th>Chat ID</th>
                <th>Created</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= e($user['name']) ?></td>
                    <td><?= e($user['chat_id']) ?></td>
                    <td><?= e(formatDateTime($user['created_at'])) ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(SITE_URL) ?>/users/form.php?id=<?= (int) $user['id'] ?>">Edit</a>
                        <form class="d-inline" method="post" action="<?= e(SITE_URL) ?>/users/delete.php">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" data-confirm-delete="Delete this user?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
