<?php
/**
 * Admin Users Management
 * View, add, edit, and delete users
 */

$page_title = 'User Management';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('admin');

$db = connectDatabase();
$errors = [];
$success = '';
$users = [];
$action = $_GET['action'] ?? '';
$user_id = $_GET['id'] ?? null;

// Fetch all users
try {
    $stmt = $db->prepare('
        SELECT id, fullname, username, email, role, status, created_at
        FROM users
        ORDER BY created_at DESC
    ');
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('Get users error: ' . $e->getMessage());
    $errors[] = 'Failed to fetch users';
}

// Handle user action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';
    
    if ($post_action === 'add') {
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? 'user');
        
        // Validate
        if (empty($fullname)) $errors[] = 'Full name is required';
        if (empty($username)) $errors[] = 'Username is required';
        if (usernameExists($username)) $errors[] = 'Username already exists';
        if (empty($email)) $errors[] = 'Email is required';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (emailExists($email)) $errors[] = 'Email already exists';
        if (empty($password)) $errors[] = 'Password is required';
        
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('
                    INSERT INTO users (fullname, username, email, password, role, status)
                    VALUES (:fullname, :username, :email, :password, :role, :status)
                ');
                
                $stmt->execute([
                    ':fullname' => $fullname,
                    ':username' => $username,
                    ':email' => $email,
                    ':password' => hashPassword($password),
                    ':role' => $role,
                    ':status' => 'active'
                ]);
                
                logActivity($_SESSION['user_id'], 'Add User', 'Added user: ' . $username);
                $success = 'User added successfully';
                
                // Refresh users list
                $stmt = $db->prepare('SELECT id, fullname, username, email, role, status, created_at FROM users ORDER BY created_at DESC');
                $stmt->execute();
                $users = $stmt->fetchAll();
            } catch (Exception $e) {
                $errors[] = 'Failed to add user: ' . $e->getMessage();
            }
        }
    }
    elseif ($post_action === 'edit') {
        $edit_id = $_POST['user_id'] ?? null;
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $role = sanitizeInput($_POST['role'] ?? 'user');
        
        if (empty($fullname)) $errors[] = 'Full name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (emailExists($email, $edit_id)) $errors[] = 'Email already exists';
        
        if (empty($errors)) {
            try {
                $stmt = $db->prepare('
                    UPDATE users
                    SET fullname = :fullname, email = :email, role = :role
                    WHERE id = :id
                ');
                
                $stmt->execute([
                    ':fullname' => $fullname,
                    ':email' => $email,
                    ':role' => $role,
                    ':id' => $edit_id
                ]);
                
                logActivity($_SESSION['user_id'], 'Edit User', 'Edited user ID: ' . $edit_id);
                $success = 'User updated successfully';
                
                // Refresh users list
                $stmt = $db->prepare('SELECT id, fullname, username, email, role, status, created_at FROM users ORDER BY created_at DESC');
                $stmt->execute();
                $users = $stmt->fetchAll();
            } catch (Exception $e) {
                $errors[] = 'Failed to update user: ' . $e->getMessage();
            }
        }
    }
    elseif ($post_action === 'delete') {
        $delete_id = $_POST['user_id'] ?? null;
        
        // Prevent deleting yourself
        if ($delete_id == $_SESSION['user_id']) {
            $errors[] = 'You cannot delete your own account';
        } else {
            try {
                $stmt = $db->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute([':id' => $delete_id]);
                
                logActivity($_SESSION['user_id'], 'Delete User', 'Deleted user ID: ' . $delete_id);
                $success = 'User deleted successfully';
                
                // Refresh users list
                $stmt = $db->prepare('SELECT id, fullname, username, email, role, status, created_at FROM users ORDER BY created_at DESC');
                $stmt->execute();
                $users = $stmt->fetchAll();
            } catch (Exception $e) {
                $errors[] = 'Failed to delete user: ' . $e->getMessage();
            }
        }
    }
}

// Get edit user data
$edit_user = null;
if ($action === 'edit' && $user_id) {
    try {
        $stmt = $db->prepare('SELECT id, fullname, username, email, role, status FROM users WHERE id = :id');
        $stmt->execute([':id' => $user_id]);
        $edit_user = $stmt->fetch();
    } catch (Exception $e) {
        error_log('Get edit user error: ' . $e->getMessage());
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">Welcome, <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong></span>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/profile.php">My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/auth/logout.php">Logout</a></li>
                        </ul>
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
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/admin/users.php">
                        <i class="fas fa-users"></i> User Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/inventory.php">
                        <i class="fas fa-boxes"></i> Inventory Monitoring
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-users"></i> User Management</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add/Edit User Form -->
                <div class="table-wrapper mb-4">
                    <h5 class="mb-3"><?php echo ($action === 'edit' && $edit_user) ? 'Edit User' : 'Add New User'; ?></h5>
                    
                    <form method="POST">
                        <input type="hidden" name="action" value="<?php echo ($action === 'edit') ? 'edit' : 'add'; ?>">
                        <?php if ($action === 'edit' && $edit_user): ?>
                            <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                        <?php endif; ?>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="fullname" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="fullname" name="fullname" required 
                                           value="<?php echo $edit_user ? htmlspecialchars($edit_user['fullname']) : htmlspecialchars($_POST['fullname'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <?php if ($action !== 'edit'): ?>
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" required 
                                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-control" id="role" name="role">
                                        <option value="user" <?php echo ($edit_user && $edit_user['role'] === 'user') || $_POST['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo ($edit_user && $edit_user['role'] === 'admin') || $_POST['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <?php if ($action !== 'edit'): ?>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required 
                                   placeholder="Enter a secure password">
                            <small class="text-muted">Must contain uppercase, lowercase, number, and special character</small>
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo ($action === 'edit') ? 'Update User' : 'Add User'; ?>
                        </button>
                        <?php if ($action === 'edit'): ?>
                            <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Users Table -->
                <div class="table-wrapper">
                    <h5 class="mb-3">All Users</h5>
                    <div class="table-responsive">
                        <table class="table table-hover data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Full Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><span class="badge bg-info"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td>
                                        <span class="badge <?php echo ($user['status'] === 'active') ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td><small><?php echo formatDate($user['created_at'], 'M d, Y'); ?></small></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2024 Inventory Management System.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
