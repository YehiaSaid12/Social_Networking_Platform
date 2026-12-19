<?php
// Shared database connection using PDO.
// PDO prepared statements protect against SQL injection when user
// input is bound as a parameter instead of pasted into the SQL text.

$config = require __DIR__ . '/config.php';
$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=utf8mb4',
    $config['db_host'],
    $config['db_name']
);
try {
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}
catch (PDOException $e) {
    // In a real deployment, log the detail and show a generic message.
    die('Database connection failed. Check that MySQL is running in XAMPP and config.php is correct.');
}