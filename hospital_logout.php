<?php
session_start();
unset($_SESSION['hospital_id'], $_SESSION['hospital_name'], $_SESSION['hospital_username']);
header("Location: hospital_login.php");
exit;
?>
