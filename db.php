<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Use Render / cloud environment variables if set, otherwise fall back to local XAMPP defaults
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'bloodbank';
$dbPort = (int)(getenv('DB_PORT') ?: 3306);

$conn = mysqli_init();
if (!$conn) {
    die("MySQLi initialization failed.");
}

if (!@mysqli_real_connect($conn, $dbHost, $dbUser, $dbPass, $dbName, $dbPort)) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
