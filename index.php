<?php
/**
 * Main Index Page
 * Redirect based on user role or show welcome page
 */

require_once './.env.php';
require_once './config/database.php';
require_once './includes/session.php';
require_once './includes/functions.php';

// If logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/user/dashboard.php');
    }
    exit();
}

// If not logged in, redirect to login
header('Location: ' . BASE_URL . '/auth/login.php');
exit();
?>
