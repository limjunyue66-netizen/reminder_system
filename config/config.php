<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kuala_Lumpur');

// Quick setup: you can paste token here for local development.
// Recommended for production: keep this empty and use config/local.php or env vars.
$telegramBotToken = '';
$cronSecret = '';

// Optional local overrides. Create config/local.php to define secrets safely.
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

if (!defined('TELEGRAM_BOT_TOKEN')) {
    $tokenFromEnv = getenv('TELEGRAM_BOT_TOKEN');
    if (!is_string($tokenFromEnv) || trim($tokenFromEnv) === '') {
        $tokenFromEnv = $_ENV['TELEGRAM_BOT_TOKEN'] ?? '';
    }
    $token = is_string($tokenFromEnv) ? trim($tokenFromEnv) : '';
    if ($token === '' && is_string($telegramBotToken)) {
        $token = trim($telegramBotToken);
    }
    define('TELEGRAM_BOT_TOKEN', $token);
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Telegram Reminder Management System');
}

if (!defined('CRON_SECRET')) {
    $cronSecretFromEnv = getenv('CRON_SECRET');
    if (!is_string($cronSecretFromEnv) || trim($cronSecretFromEnv) === '') {
        $cronSecretFromEnv = $_ENV['CRON_SECRET'] ?? '';
    }
    $secret = is_string($cronSecretFromEnv) ? trim($cronSecretFromEnv) : '';
    if ($secret === '' && is_string($cronSecret) && trim($cronSecret) !== '') {
        $secret = trim($cronSecret);
    }
    define('CRON_SECRET', $secret !== '' ? $secret : 'change_this_secret_key');
}

if (!defined('SESSION_TIMEOUT')) {
    define('SESSION_TIMEOUT', 3600);
}

if (!defined('SITE_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $projectPath = '/Reminder_system';
    define('SITE_URL', rtrim($scheme . '://' . $host . $projectPath, '/'));
}

$pdo = require __DIR__ . '/database.php';
