<?php
/**
 * Session Management
 * Handles user sessions and authentication checks
 */

session_start();

// Load environment configuration
require_once __DIR__ . '/../.env.php';

// Session timeout setting
$session_timeout = getenv('SESSION_TIMEOUT') ?: 1800;

// Check if session has expired
if (isset($_SESSION['last_activity'])) {
    $elapsed = time() - $_SESSION['last_activity'];
    
    if ($elapsed > $session_timeout) {
        // Session expired - destroy it
        session_destroy();
        $_SESSION = array();
        
        // Redirect to login
        if (!strpos($_SERVER['PHP_SELF'], 'login') && !strpos($_SERVER['PHP_SELF'], 'register')) {
            header('Location: ' . BASE_URL . '/auth/login.php?timeout=1');
            exit();
        }
    }
}

// Update last activity timestamp
$_SESSION['last_activity'] = time();

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check user role
 * @param string $required_role
 * @return bool
 */
function checkRole($required_role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    return $_SESSION['role'] === $required_role;
}

/**
 * Check if user has specific role
 * @param array $allowed_roles
 * @return bool
 */
function hasRole($allowed_roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (is_array($allowed_roles)) {
        return in_array($_SESSION['role'], $allowed_roles);
    }
    
    return $_SESSION['role'] === $allowed_roles;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit();
    }
}

/**
 * Require specific role
 * @param string $role
 */
function requireRole($role) {
    requireLogin();
    
    if (!checkRole($role)) {
        header('Location: ' . BASE_URL . '/index.php?error=access_denied');
        exit();
    }
}

/**
 * Require any of given roles
 * @param array $roles
 */
function requireAnyRole($roles) {
    requireLogin();
    
    if (!hasRole($roles)) {
        header('Location: ' . BASE_URL . '/index.php?error=access_denied');
        exit();
    }
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user info
 * @return array
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'fullname' => $_SESSION['fullname'],
        'role' => $_SESSION['role'],
    ];
}

/**
 * Logout user
 */
function logout() {
    $_SESSION = array();
    session_destroy();
    header('Location: ' . BASE_URL . '/auth/login.php?logout=1');
    exit();
}

/**
 * Set session for user after login
 * @param array $user
 */
function setUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
}

?>
