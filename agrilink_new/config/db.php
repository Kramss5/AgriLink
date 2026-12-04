<?php
declare(strict_types=1);

// Local MySQL 8 connection. Start the MySQL80 service before opening AgriLink.
$host = '127.0.0.1';
$port = 3306;
$database = 'agrilink_app_db';
$username = 'root';
// Set AGRILINK_DB_PASSWORD in the PowerShell window before starting PHP if root has a password.
$password = getenv('AGRILINK_DB_PASSWORD') ?: '';
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    error_log('AgriLink database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check that MySQL80 is running, agrilink_app_db exists, and AGRILINK_DB_PASSWORD is correct.');
}


