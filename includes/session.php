<?php
/**
 * Session Handler
 * Manages user sessions
 */

session_start();

require_once 'config.php';
require_once 'functions.php';

// Check session timeout
if (isLoggedIn()) {
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            // Session expired
            session_destroy();
            header('Location: ' . SITE_URL . 'login.php?expired=1');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Function to verify CSRF token
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Function to get CSRF token
function getCsrfToken() {
    return $_SESSION['csrf_token'] ?? '';
}
