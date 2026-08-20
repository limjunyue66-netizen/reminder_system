<?php
declare(strict_types=1);

// Copy this file to config/database.php and fill in your MySQL credentials.
$host = 'localhost';
$dbname = 'your_database_name';
$username = 'your_database_user';
$password = 'your_database_password';
$charset = 'utf8mb4';
$dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    http_response_code(500);
    $message = 'Database connection failed.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . ' ' . $exception->getMessage() . PHP_EOL);
    }
    exit($message);
}

// Lightweight schema alignment for existing installs.
$columnStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = :schema_name
       AND TABLE_NAME = 'reminders'
       AND COLUMN_NAME = 'bot_token'"
);
$columnStmt->execute([':schema_name' => $dbname]);
$hasBotTokenColumn = (int) $columnStmt->fetchColumn() > 0;
if (!$hasBotTokenColumn) {
    $pdo->exec("ALTER TABLE reminders ADD COLUMN bot_token VARCHAR(255) NULL AFTER scheduled_time");
}

return $pdo;
