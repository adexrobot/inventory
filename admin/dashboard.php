<?php
/**
 * Admin Dashboard
 * Overview of system statistics and recent activities
 */

// Set page title
$page_title = 'Admin Dashboard';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check admin role
requireRole('admin');

// Get statistics
$db = connectDatabase();

try {
    // Total users
    $users_stmt = $db->prepare('SELECT COUNT(*) as count FROM users');
    $users_stmt->execute();
    $total_users = $users_stmt->fetch()['count'];

    // Total inventory items
    $items_stmt = $db->prepare('SELECT COUNT(*) as count FROM inventory');
    $items_stmt->execute();
    $total_items = $items_stmt->fetch()['count'];

    // Total categories
    $categories_stmt = $db->prepare('SELECT COUNT(*) as count FROM categories');
    $categories_stmt->execute();
    $total_categories = $categories_stmt->fetch()['count'];

    // Total quantity in stock
    $quantity_stmt = $db->prepare('SELECT SUM(quantity) as total FROM inventory');
    $quantity_stmt->execute();
    $total_quantity = $quantity_stmt->fetch()['total'] ?? 0;

    // Recent activities
    $activities_stmt = $db->prepare('
        SELECT a.action, a.description, u.fullname, a.created_at
        FROM activity_logs a
        JOIN users u ON a.user_id = u.id
        ORDER BY a.created_at DESC
        LIMIT 10
    ');
    $activities_stmt->execute();
    $recent_activities = $activities_stmt->fetchAll();

} catch (Exception $e) {
    error_log('Dashboard query error: ' . $e->getMessage());
    $total_users = 0;
    $total_items = 0;
    $total_categories = 0;
    $total_quantity = 0;
    $recent_activities = [];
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
    <!-- Navigation Bar -->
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
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/admin/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/users.php">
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

        <!-- Main Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>

                <?php
                $message = getFlashMessage();
                if ($message):
                ?>
                    <div class="alert alert-<?php echo ($message['type'] === 'success') ? 'success' : (($message['type'] === 'error') ? 'danger' : $message['type']); ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message['text']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo $total_users; ?></div>
                            <div class="card-label">Total Users</div>
                            <small class="text-muted"><i class="fas fa-arrow-up text-success"></i> Active Users</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo $total_items; ?></div>
                            <div class="card-label">Total Items</div>
                            <small class="text-muted"><i class="fas fa-arrow-up text-success"></i> In Inventory</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo $total_categories; ?></div>
                            <div class="card-label">Categories</div>
                            <small class="text-muted"><i class="fas fa-arrow-up text-success"></i> Configured</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo number_format($total_quantity); ?></div>
                            <div class="card-label">Total Quantity</div>
                            <small class="text-muted"><i class="fas fa-arrow-up text-success"></i> In Stock</small>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-history"></i> Recent Activities</h5>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Action</th>
                                            <th>Description</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_activities)): ?>
                                            <?php foreach ($recent_activities as $activity): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($activity['fullname']); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($activity['action']); ?></span>
                                                </td>
                                                <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                                <td>
                                                    <small class="text-muted"><?php echo formatDate($activity['created_at'], 'M d, Y H:i'); ?></small>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No recent activities</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="col-lg-4">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-tasks"></i> Quick Actions</h5>
                            <div class="d-grid gap-2">
                                <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-user-plus"></i> Manage Users
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/inventory.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-boxes"></i> View Inventory
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/reports.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-download"></i> Generate Reports
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/profile.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                            </div>
                        </div>

                        <!-- System Info -->
                        <div class="table-wrapper mt-3">
                            <h5 class="mb-3"><i class="fas fa-info-circle"></i> System Info</h5>
                            <small>
                                <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
                                <p><strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'N/A'; ?></p>
                                <p><strong>Current Date:</strong> <?php echo date('M d, Y H:i'); ?></p>
                            </small>
                        </div>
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
                    <p class="mb-0">&copy; 2024 Inventory Management System. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <small class="text-muted">Version 1.0.0</small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
