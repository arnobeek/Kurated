<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'kurated');
define('DB_USER', 'root');
define('DB_PASS', '');

// App configuration
define('SITE_URL', 'http://localhost/Kurated');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Start session
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>