<?php
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$database = getenv('DB_NAME') ?: 'db_sales_retail';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    $error = mysqli_connect_error();
    error_log('Database connection failed: ' . $error);
    http_response_code(500);
    if (getenv('APP_DEBUG') === '1') {
        die('Database connection failed: ' . $error);
    }
    die('Service temporarily unavailable. Please try again later.');
}

mysqli_set_charset($conn, 'utf8mb4');
