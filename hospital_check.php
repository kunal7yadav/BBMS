<?php
// Session guard for hospital staff pages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['hospital_id']) || !isset($_SESSION['hospital_username'])) {
    header("Location: hospital_login.php");
    exit;
}
?>
