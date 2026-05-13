<?php
// Database configuration
define('DB_HOST', 'kurateddatabase.cli406q2iqs9.eu-north-1.rds.amazonaws.com');
define('DB_NAME', 'kurated');
define('DB_USER', 'admin');
define('DB_PASS', 'airtel123');

// App configuration
define('SITE_URL', 'http://localhost/Kurated');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

// Start session
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>