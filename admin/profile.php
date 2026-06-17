<?php
/**
 * Admin Profile
 * Edit admin profile and change password
 */

$page_title = 'My Profile';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('admin');

$db = connectDatabase();
$errors = [];
$success = '';

// Get current admin data
try {
    $stmt = $db->prepare('SELECT id, fullname, username, email FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $admin = $stmt->fetch();
} catch (Exception $e) {
    error_log('Get admin error: ' . $e->getMessage());
    $admin = null;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        
        if (empty($fullname)) $errors[] = 'Full name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (emailExists($email, $_SESSION['user_id'])) $errors[] = 'Email already exists';
        
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('UPDATE users SET fullname = :fullname, email = :email WHERE id = :id');
                $stmt->execute([
                    ':fullname' => $fullname,
                    ':email' => $email,
                    ':id' => $_SESSION['user_id']
                ]);
                
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $admin['fullname'] = $fullname;
                $admin['email'] = $email;
                
                logActivity($_SESSION['user_id'], 'Update Profile', 'Updated profile information');
                $success = 'Profile updated successfully';
            } catch (Exception $e) {
                $errors[] = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) $errors[] = 'Current password is required';
        if (empty($new_password)) $errors[] = 'New password is required';
        if (empty($confirm_password)) $errors[] = 'Confirm password is required';
        if ($new_password !== $confirm_password) $errors[] = 'Passwords do not match';
        
        // Verify current password
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('SELECT password FROM users WHERE id = :id');
                $stmt->execute([':id' => $_SESSION['user_id']]);
                $user_data = $stmt->fetch();
                
                if (!verifyPassword($current_password, $user_data['password'])) {
                    $errors[] = 'Current password is incorrect';
                }
            } catch (Exception $e) {
                $errors[] = 'Error verifying password';
            }
        }
        
        if (empty($errors)) {
            $pwd_check = validatePassword($new_password);
            if (!$pwd_check['valid']) {
                $errors[] = $pwd_check['message'];
            }
        }
        
        if (empty($errors)) {
            try {
                $new_hash = hashPassword($new_password);
                $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmt->execute([
                    ':password' => $new_hash,
                    ':id' => $_SESSION['user_id']
                ]);
                
                logActivity($_SESSION['user_id'], 'Change Password', 'Changed password');
                $success = 'Password changed successfully';
            } catch (Exception $e) {
                $errors[] = 'Failed to change password';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Inventory Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/admin/dashboard.php">
                <i class="fas fa-boxes"></i> IMS Admin
            </a>
            <div class="navbar-collapse ms-auto">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>/auth/logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/users.php">
                        <i class="fas fa-users"></i> User Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/admin/profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-user"></i> My Profile</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Update -->
                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3">Update Profile</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">
                                
                                <div class="mb-3">
                                    <label for="fullname" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="fullname" name="fullname" required
                                           value="<?php echo htmlspecialchars($admin['fullname']); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" disabled
                                           value="<?php echo htmlspecialchars($admin['username']); ?>">
                                    <small class="text-muted">Username cannot be changed</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo htmlspecialchars($admin['email']); ?>">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3">Change Password</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                    <small class="text-muted">Must be strong (8+ chars, uppercase, lowercase, number, special)</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-lock"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container-fluid">
            <p class="mb-0">&copy; 2024 Inventory Management System.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
