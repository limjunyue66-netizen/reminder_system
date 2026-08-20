<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requireAuth();

if (!isPost() || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    flash('error', 'Invalid request.');
    redirect(SITE_URL . '/reminders/index.php');
}

global $pdo;
$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare('DELETE FROM reminders WHERE id = :id');
    $stmt->execute([':id' => $id]);
    flash('success', 'Reminder deleted successfully.');
}

redirect(SITE_URL . '/reminders/index.php');
