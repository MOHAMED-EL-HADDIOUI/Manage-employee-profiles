<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbHost = getenv('DB_HOST') ?: '';
$dbPortValue = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: '';
$dbUser = getenv('DB_USER') ?: '';
$dbPassword = getenv('DB_PASSWORD') ?: '';

$dbPort = filter_var($dbPortValue, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);

if ($dbHost === '' || $dbName === '' || $dbUser === '' || $dbPassword === '' || $dbPort === false) {
    error_log('Database configuration is incomplete. Set DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASSWORD.');
    http_response_code(503);
    exit('The application database is not configured. Contact the site administrator.');
}

try {
    $cnloccar = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, (int) $dbPort);
    $cnloccar->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('The application is temporarily unavailable. Contact the site administrator.');
}
