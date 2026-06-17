<?php
/**
 * Utility Functions
 * Common helper functions for the application
 */

// Define application base URL
define('BASE_URL', 'http://localhost/inventory');

/**
 * Sanitize user input to prevent XSS
 * @param string $input
 * @return string
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    
    return $input;
}

/**
 * Validate email format
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength
 * @param string $password
 * @return array ['valid' => bool, 'message' => string]
 */
function validatePassword($password) {
    $min_length = getenv('PASSWORD_MIN_LENGTH') ?: 8;
    
    if (strlen($password) < $min_length) {
        return [
            'valid' => false,
            'message' => 'Password must be at least ' . $min_length . ' characters long'
        ];
    }
    
    // Check for uppercase letter
    if (!preg_match('/[A-Z]/', $password)) {
        return [
            'valid' => false,
            'message' => 'Password must contain at least one uppercase letter'
        ];
    }
    
    // Check for lowercase letter
    if (!preg_match('/[a-z]/', $password)) {
        return [
            'valid' => false,
            'message' => 'Password must contain at least one lowercase letter'
        ];
    }
    
    // Check for number
    if (!preg_match('/\d/', $password)) {
        return [
            'valid' => false,
            'message' => 'Password must contain at least one number'
        ];
    }
    
    // Check for special character
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
        return [
            'valid' => false,
            'message' => 'Password must contain at least one special character (!@#$%^&*...)'
        ];
    }
    
    return ['valid' => true, 'message' => 'Password is strong'];
}

/**
 * Hash password
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Verify password
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate random token
 * @param int $length
 * @return string
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Log activity
 * @param int $user_id
 * @param string $action
 * @param string $description
 */
function logActivity($user_id, $action, $description = '') {
    try {
        $db = connectDatabase();
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $db->prepare('
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent)
            VALUES (:user_id, :action, :description, :ip_address, :user_agent)
        ');
        
        $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':description' => $description,
            ':ip_address' => $ip_address,
            ':user_agent' => $user_agent,
        ]);
    } catch (Exception $e) {
        error_log('Activity logging failed: ' . $e->getMessage());
    }
}

/**
 * Redirect with message
 * @param string $url
 * @param string $message
 * @param string $type (success|error|warning|info)
 */
function redirect($url, $message = '', $type = 'info') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    header('Location: ' . $url);
    exit();
}

/**
 * Get flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['message'])) {
        $message = [
            'text' => $_SESSION['message'],
            'type' => $_SESSION['message_type'] ?? 'info'
        ];
        
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        
        return $message;
    }
    
    return null;
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : $date;
}

/**
 * Format currency
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatCurrency($amount, $currency = '$') {
    return $currency . number_format($amount, 2);
}

/**
 * Check if email exists
 * @param string $email
 * @param int $exclude_id (optional, for edit operations)
 * @return bool
 */
function emailExists($email, $exclude_id = null) {
    try {
        $db = connectDatabase();
        
        $query = 'SELECT id FROM users WHERE email = :email';
        $params = [':email' => $email];
        
        if ($exclude_id) {
            $query .= ' AND id != :id';
            $params[':id'] = $exclude_id;
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log('Email check failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Check if username exists
 * @param string $username
 * @param int $exclude_id (optional, for edit operations)
 * @return bool
 */
function usernameExists($username, $exclude_id = null) {
    try {
        $db = connectDatabase();
        
        $query = 'SELECT id FROM users WHERE username = :username';
        $params = [':username' => $username];
        
        if ($exclude_id) {
            $query .= ' AND id != :id';
            $params[':id'] = $exclude_id;
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log('Username check failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get user by ID
 * @param int $user_id
 * @return array|null
 */
function getUserById($user_id) {
    try {
        $db = connectDatabase();
        
        $stmt = $db->prepare('
            SELECT id, fullname, username, email, role, status, created_at
            FROM users
            WHERE id = :id
        ');
        
        $stmt->execute([':id' => $user_id]);
        
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log('Get user failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get user by username
 * @param string $username
 * @return array|null
 */
function getUserByUsername($username) {
    try {
        $db = connectDatabase();
        
        $stmt = $db->prepare('
            SELECT id, fullname, username, email, password, role, status
            FROM users
            WHERE username = :username
        ');
        
        $stmt->execute([':username' => $username]);
        
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log('Get user by username failed: ' . $e->getMessage());
        return null;
    }
}

/**
 * Get user count by role
 * @param string $role (optional)
 * @return int
 */
function getUserCount($role = null) {
    try {
        $db = connectDatabase();
        
        $query = 'SELECT COUNT(*) as count FROM users';
        $params = [];
        
        if ($role) {
            $query .= ' WHERE role = :role';
            $params[':role'] = $role;
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log('Get user count failed: ' . $e->getMessage());
        return 0;
    }
}

?>
