<?php
require_once 'database.php';
require_once 'functions.php';

$functions = new Functions();
$result = $functions->cleanupExpiredBroadcasts();

if ($result) {
    error_log("Cleanup: Expired transport broadcasts removed successfully");
} else {
    error_log("Cleanup: No expired broadcasts found or error occurred");
}
?>