<?php
/**
 * User Profile
 * Edit user profile and change password
 */

$page_title = 'My Profile';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('user');

$db = connectDatabase();
$errors = [];
$success = '';

// Get current user data
try {
    $stmt = $db->prepare('SELECT id, fullname, username, email FROM users WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    $user = null;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update') {
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        
        if (empty($fullname)) $errors[] = 'Full name required';
        if (empty($email)) $errors[] = 'Email required';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (emailExists($email, $_SESSION['user_id'])) $errors[] = 'Email already in use';
        
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('UPDATE users SET fullname = :fn, email = :e WHERE id = :id');
                $stmt->execute([':fn' => $fullname, ':e' => $email, ':id' => $_SESSION['user_id']]);
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $user['fullname'] = $fullname;
                $user['email'] = $email;
                $success = 'Profile updated successfully';
                logActivity($_SESSION['user_id'], 'Update Profile', 'Updated profile');
            } catch (Exception $e) {
                $errors[] = 'Update failed';
            }
        }
    }
    elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($current)) $errors[] = 'Current password required';
        if (empty($new)) $errors[] = 'New password required';
        if ($new !== $confirm) $errors[] = 'Passwords do not match';
        
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('SELECT password FROM users WHERE id = :id');
                $stmt->execute([':id' => $_SESSION['user_id']]);
                $pwd_data = $stmt->fetch();
                
                if (!verifyPassword($current, $pwd_data['password'])) {
                    $errors[] = 'Current password incorrect';
                } else {
                    $pwd_check = validatePassword($new);
                    if (!$pwd_check['valid']) {
                        $errors[] = $pwd_check['message'];
                    } else {
                        $new_hash = hashPassword($new);
                        $update = $db->prepare('UPDATE users SET password = :p WHERE id = :id');
                        $update->execute([':p' => $new_hash, ':id' => $_SESSION['user_id']]);
                        $success = 'Password changed successfully';
                        logActivity($_SESSION['user_id'], 'Change Password', 'Changed password');
                    }
                }
            } catch (Exception $e) {
                $errors[] = 'Error occurred';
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
    <title><?php echo htmlspecialchars($page_title); ?> - IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/user/dashboard.php"><i class="fas fa-boxes"></i> IMS User</a>
            <div class="navbar-collapse ms-auto">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/auth/logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <div class="sidebar">
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/user/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/user/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link active" href="<?php echo BASE_URL; ?>/user/profile.php"><i class="fas fa-user"></i> Profile</a></li>
            </ul>
        </div>

        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-user"></i> My Profile</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php foreach ($errors as $e): echo htmlspecialchars($e) . '<br>'; endforeach; ?>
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
                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3">Update Profile</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="update">
                                <div class="mb-3">
                                    <label for="fullname" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="fullname" name="fullname" required value="<?php echo htmlspecialchars($user['fullname']); ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3">Change Password</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="password">
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">Current Password</label>
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password</label>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-lock"></i> Change Password</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container-fluid"><p class="mb-0">&copy; 2024 IMS</p></div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
