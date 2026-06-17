<?php
/**
 * Forgot Password
 * Send password reset email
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

// Handle forgot password form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors[] = 'Invalid email format';
    } else {
        try {
            $db = connectDatabase();
            
            // Check if email exists
            $stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $reset_token = generateToken();
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Update user with reset token
                $update_stmt = $db->prepare('
                    UPDATE users 
                    SET reset_token = :token, reset_token_expiry = :expiry 
                    WHERE id = :id
                ');
                
                $update_stmt->execute([
                    ':token' => $reset_token,
                    ':expiry' => $expiry,
                    ':id' => $user['id']
                ]);
                
                // In production, send email here
                // For now, we'll show the reset link
                $reset_link = BASE_URL . '/auth/reset_password.php?token=' . $reset_token;
                
                $success = '✓ Password reset link has been generated. <br>';
                $success .= '<small class="text-muted">In production, this link would be sent to your email.</small><br>';
                $success .= '<a href="' . htmlspecialchars($reset_link) . '" class="btn btn-sm btn-primary mt-2">Click here to reset your password</a>';
                
                logActivity($user['id'], 'Forgot Password', 'Password reset token generated');
            } else {
                // Don't reveal if email exists (security)
                $success = '✓ If an account with that email exists, a password reset link has been sent.';
            }
        } catch (Exception $e) {
            error_log('Forgot password error: ' . $e->getMessage());
            $errors[] = 'An error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Inventory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .forgot-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            padding: 40px;
        }
        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .forgot-header h1 {
            font-size: 28px;
            color: #333;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .forgot-header p {
            color: #666;
            font-size: 14px;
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
        .footer-links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .footer-links a {
            color: #667eea;
            text-decoration: none;
        }
        .footer-links a:hover {
            text-decoration: underline;
        }
        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-header">
            <h1>🔑 Reset Password</h1>
            <p>Inventory Management System</p>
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
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" novalidate>
            <p class="text-muted mb-3">Enter your email address and we'll send you a link to reset your password.</p>
            
            <div class="form-group">
                <label for="email" class="form-label">Email Address</label>
                <input 
                    type="email" 
                    class="form-control" 
                    id="email" 
                    name="email" 
                    required
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                >
            </div>

            <button type="submit" class="btn btn-submit">Send Reset Link</button>
        </form>
        <?php endif; ?>

        <div class="footer-links">
            <p>
                Remember your password? <a href="login.php">Login here</a>
            </p>
            <p>
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
