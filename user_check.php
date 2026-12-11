<?php
// Session guard for normal user pages (separate from admin check.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'user') {
    header("Location: user_login.php");
    exit;
}
?>
