<?php
// Production-friendly DB config: reads from environment variables (Render),
// falls back to local XAMPP defaults when they are not set.
$debug = getenv('APP_DEBUG') === 'true' || getenv('DB_HOST') === false;
ini_set('display_errors', $debug ? 1 : 0);
error_reporting(E_ALL);

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'bloodbank';
$dbPort = (int)(getenv('DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_init();

$flags = 0;
if (getenv('DB_SSL') === 'true') {
    // TiDB Cloud requires TLS. Debian's system CA bundle is trusted.
    mysqli_ssl_set($conn, null, null, '/etc/ssl/certs/ca-certificates.crt', null, null);
    $flags = MYSQLI_CLIENT_SSL;
}

if (!mysqli_real_connect($conn, $dbHost, $dbUser, $dbPass, $dbName, $dbPort, null, $flags)) {
    error_log('DB connection failed: ' . mysqli_connect_error());
    die($debug ? 'Connection failed: ' . mysqli_connect_error() : 'Database connection failed.');
}
mysqli_set_charset($conn, 'utf8mb4');
?>
