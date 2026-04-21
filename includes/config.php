<?php
/**
 * Configuration File
 * Database Connection Settings
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventory_system');

// Site settings
define('SITE_NAME', 'Inventory Management System');
define('SITE_URL', 'http://localhost/inventory%20system/');

// Session timeout (in seconds)
define('SESSION_TIMEOUT', 3600); // 1 hour

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }
    
    // Set charset
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die('Database connection error: ' . $e->getMessage());
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Manila');
