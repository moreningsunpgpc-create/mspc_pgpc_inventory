<?php
/**
 * Logout Page
 */

require_once 'includes/session.php';

// Log the logout activity
if (isLoggedIn()) {
    $user = getCurrentUser();
    logActivity($user['username'], 'LOGOUT', null, null, null, 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: ' . SITE_URL . 'login.php?logged_out=1');
exit;
