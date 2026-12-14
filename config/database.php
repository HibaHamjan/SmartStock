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

if (!$host || !$dbname || !$username) {
    error_log("SmartStock: Database environment variables are missing.");
    http_response_code(500);
    exit("Database configuration is missing.");
}

$sslCa = __DIR__ . '/certs/raff-ca.pem.crt';

if (!is_file($sslCa) || !is_readable($sslCa)) {
    error_log("SmartStock: Raff CA certificate is missing or unreadable.");
    http_response_code(500);
    exit("Database SSL certificate is missing.");
}

try {
    $options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

if (class_exists('Pdo\\Mysql')) {
    $options[\Pdo\Mysql::ATTR_SSL_CA] = $sslCa;
    $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
} else {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        $options
    );

    $pdo->exec("SET time_zone = '+00:00'");

} catch (PDOException $e) {
    error_log("SmartStock database connection error: " . $e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");
}