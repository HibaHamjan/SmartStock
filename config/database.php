<?php

date_default_timezone_set('UTC');

$utcTimezone = new DateTimeZone('UTC');
$moroccoTimezone = new DateTimeZone('Africa/Casablanca');

$appEnv = getenv('APP_ENV') ?: 'production';

$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
$dbname = getenv('DB_NAME') ?: '';
$username = getenv('DB_USER') ?: '';
$password = getenv('DB_PASSWORD') ?: '';

if (!$host || !$dbname || !$username || !$password) {
    error_log("SmartStock: Database environment variables are missing.");
    http_response_code(500);
    exit("Database configuration is missing.");
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    $pdo->exec("SET time_zone = '+00:00'");

} catch (PDOException $e) {
    error_log("SmartStock database connection error: " . $e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");
}