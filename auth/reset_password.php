<?php
/**
 * Reset Password
 * Allow user to reset password with valid token
 */

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$errors = [];
$success = '';
$token_valid = false;
$user_id = null;

// Check if token is provided
$token = $_GET['token'] ?? '';

if (!empty($token)) {
    try {
        $db = connectDatabase();
        
        // Check if token is valid and not expired
        $stmt = $db->prepare('
            SELECT id FROM users 
            WHERE reset_token = :token 
            AND reset_token_expiry > NOW()
        ');
        
        $stmt->execute([':token' => $token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token_valid = true;
            $user_id = $user['id'];
        } else {
            $errors[] = 'Invalid or expired reset token. Please request a new one.';
        }
    } catch (Exception $e) {
        error_log('Token validation error: ' . $e->getMessage());
        $errors[] = 'An error occurred. Please try again.';
    }
} else {
    $errors[] = 'No reset token provided.';
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    } else {
        $password_check = validatePassword($password);
        if (!$password_check['valid']) {
            $errors[] = $password_check['message'];
        }
    }
    
    if (empty($confirm_password)) {
        $errors[] = 'Confirm password is required';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Update password if no errors
    if (empty($errors) && $user_id) {
        try {
            $db = connectDatabase();
            $hashed_password = hashPassword($password);
            
            // Update password and clear reset token
            $update_stmt = $db->prepare('
                UPDATE users 
                SET password = :password, reset_token = NULL, reset_token_expiry = NULL
                WHERE id = :id
            ');
            
            $update_stmt->execute([
                ':password' => $hashed_password,
                ':id' => $user_id
            ]);
            
            $success = 'Password has been reset successfully! You can now login with your new password.';
            logActivity($user_id, 'Password Reset', 'User reset their password');
            
            // Redirect to login after 3 seconds
            echo '<meta http-equiv="refresh" content="3;url=' . BASE_URL . '/auth/login.php">';
        } catch (Exception $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $errors[] = 'An error occurred while resetting password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Inventory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            padding: 40px;
        }
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .reset-header h1 {
            font-size: 28px;
            color: #333;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .form-control {
            border-radius: 5px;
            border: 1px solid #ddd;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px;
            border-radius: 5px;
            font-weight: 500;
            width: 100%;
            margin-top: 10px;
        }
        .btn-submit:hover {
            background: linear-gradient(135deg, #5568d3 0%, #6a3a8e 100%);
            color: white;
        }
        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .password-requirements {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 15px;
            font-size: 12px;
        }
        .password-requirements ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-header">
            <h1>🔐 Reset Password</h1>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success); ?>
                <br><small>Redirecting to login...</small>
            </div>
        <?php endif; ?>

        <?php if ($token_valid && !$success): ?>
        <form method="POST" novalidate>
            <p class="text-muted mb-3">Enter your new password below.</p>
            
            <div class="password-requirements">
                <strong>Password Requirements:</strong>
                <ul>
                    <li>At least 8 characters</li>
                    <li>At least one uppercase letter</li>
                    <li>At least one lowercase letter</li>
                    <li>At least one number</li>
                    <li>At least one special character</li>
                </ul>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">New Password</label>
                <input 
                    type="password" 
                    class="form-control" 
                    id="password" 
                    name="password" 
                    required
                    placeholder="Enter new password"
                >
            </div>

            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <input 
                    type="password" 
                    class="form-control" 
                    id="confirm_password" 
                    name="confirm_password" 
                    required
                    placeholder="Confirm new password"
                >
            </div>

            <button type="submit" class="btn btn-submit">Reset Password</button>
        </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
