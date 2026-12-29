<?php
$host = getenv('DB_HOST') ?: 'fdb1030.awardspace.net';
$dbname = getenv('DB_NAME') ?: '4801997_erjola';
$username = getenv('DB_USER') ?: (getenv('DB_USERNAME') ?: '4801997_erjola');
$password = getenv('DB_PASSWORD') ?: 'Eureka@2026';
$port = getenv('DB_PORT') ?: '3306';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    if (getenv('APP_ENV') === 'production') {
        http_response_code(500);
        die("Database connection failed.");
    }
    die("Database connection failed: " . $e->getMessage());
}
?>
