<?php
// Copy/configure environment variables or adjust values below for local XAMPP/MariaDB setup.
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'fashionia_app';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'change_me_strong_password';
$database = getenv('DB_NAME') ?: 'db_sales_retail';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die('Database connection failed.');
}

mysqli_set_charset($conn, 'utf8mb4');
