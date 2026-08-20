<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

global $pdo;

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$user = [
    'name' => '',
    'chat_id' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $found = $stmt->fetch();
    if ($found) {
        $user = $found;
    }
}

$pageTitle = $id > 0 ? 'Edit User' : 'Add User';
$activePage = 'users';
include __DIR__ . '/../includes/header.php';
?>
<div id="pageAlerts"></div>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white">
        <strong><?= e($pageTitle) ?></strong>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e(SITE_URL) ?>/users/save.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" <?= $isEdit ? 'required' : '' ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Telegram Chat ID</label>
                <input type="text" name="chat_id" class="form-control" value="<?= e($user['chat_id']) ?>" <?= $isEdit ? 'required' : '' ?>>
            </div>
            <div class="mb-3">
                <label class="form-label">Telegram Bot Token (optional for Add User)</label>
                <div class="input-group">
                    <input type="password" id="telegramTokenForUser" name="telegram_bot_token" class="form-control" value="">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="#telegramTokenForUser">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <div class="form-text">
                    For new users: if Chat ID is empty, system will fetch the latest private chat from this bot token.
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary">Save</button>
                <a class="btn btn-outline-secondary" href="<?= e(SITE_URL) ?>/users/index.php">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
