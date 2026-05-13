<?php
// logout.php - Place this in your root directory
session_start();
session_destroy();
header("Location: login.php");
exit;
?>