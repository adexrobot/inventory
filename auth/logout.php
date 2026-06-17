<?php
/**
 * Logout
 * Destroy session and redirect to login
 */

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Log the logout activity
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'Logout', 'User logged out');
}

// Destroy session
session_destroy();
$_SESSION = array();

// Redirect to login
header('Location: ' . BASE_URL . '/auth/login.php?logout=1');
exit();
?>
