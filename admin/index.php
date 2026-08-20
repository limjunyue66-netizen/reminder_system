<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
if (isLoggedIn()) {
    redirect(SITE_URL . '/admin/dashboard.php');
}

redirect(SITE_URL . '/admin/login.php');
