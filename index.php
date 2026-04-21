<?php
/**
 * Index - Redirect to Dashboard or Login
 */

require_once 'includes/session.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . 'pages/dashboard.php');
} else {
    header('Location: ' . SITE_URL . 'login.php');
}
exit;
