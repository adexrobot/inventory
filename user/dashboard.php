<?php
/**
 * User Dashboard
 * Overview of user's inventory
 */

$page_title = 'My Dashboard';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('user');

$db = connectDatabase();

try {
    // User's inventory items
    $items_stmt = $db->prepare('SELECT COUNT(*) as count FROM inventory WHERE user_id = :user_id');
    $items_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $total_items = $items_stmt->fetch()['count'];

    // User's total quantity
    $quantity_stmt = $db->prepare('SELECT SUM(quantity) as total FROM inventory WHERE user_id = :user_id');
    $quantity_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $total_quantity = $quantity_stmt->fetch()['total'] ?? 0;

    // Low stock items
    $low_stock_stmt = $db->prepare('
        SELECT COUNT(*) as count FROM inventory 
        WHERE user_id = :user_id AND quantity <= reorder_level
    ');
    $low_stock_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $low_stock_count = $low_stock_stmt->fetch()['count'];

    // Recent items
    $recent_stmt = $db->prepare('
        SELECT i.id, i.item_name, i.quantity, c.category_name, i.updated_at
        FROM inventory i
        JOIN categories c ON i.category_id = c.id
        WHERE i.user_id = :user_id
        ORDER BY i.updated_at DESC
        LIMIT 5
    ');
    $recent_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $recent_items = $recent_stmt->fetchAll();

    // Recent history
    $history_stmt = $db->prepare('
        SELECT ih.action, ih.old_quantity, ih.new_quantity, i.item_name, ih.date_updated
        FROM inventory_history ih
        JOIN inventory i ON ih.inventory_id = i.id
        WHERE ih.user_id = :user_id
        ORDER BY ih.date_updated DESC
        LIMIT 5
    ');
    $history_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $recent_history = $history_stmt->fetchAll();

} catch (Exception $e) {
    error_log('User dashboard error: ' . $e->getMessage());
    $total_items = 0;
    $total_quantity = 0;
    $low_stock_count = 0;
    $recent_items = [];
    $recent_history = [];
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
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/user/dashboard.php">
                <i class="fas fa-boxes"></i> IMS User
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
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/user/profile.php">My Profile</a></li>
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
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/user/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/inventory.php">
                        <i class="fas fa-boxes"></i> My Inventory
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/update_inventory.php">
                        <i class="fas fa-edit"></i> Update Stock
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo $total_items; ?></div>
                            <div class="card-label">Total Items</div>
                            <small class="text-muted"><i class="fas fa-arrow-right"></i> In Your Inventory</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value"><?php echo number_format($total_quantity); ?></div>
                            <div class="card-label">Total Quantity</div>
                            <small class="text-muted"><i class="fas fa-arrow-right"></i> Units</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value" style="color: #f59e0b;"><?php echo $low_stock_count; ?></div>
                            <div class="card-label">Low Stock Items</div>
                            <small class="text-muted"><i class="fas fa-exclamation-triangle"></i> Needs Reorder</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="dashboard-card">
                            <div class="card-value" style="color: #3b82f6;"><?php echo count($recent_history); ?></div>
                            <div class="card-label">Recent Updates</div>
                            <small class="text-muted"><i class="fas fa-history"></i> Last 5 Changes</small>
                        </div>
                    </div>
                </div>

                <!-- Recent Data -->
                <div class="row">
                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-list"></i> Recent Items</h5>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Item Name</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_items)): ?>
                                            <?php foreach ($recent_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                <td><span class="badge bg-info"><?php echo htmlspecialchars($item['category_name']); ?></span></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td><small><?php echo formatDate($item['updated_at'], 'M d'); ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="text-center text-muted">No items yet</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-history"></i> Recent Updates</h5>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Action</th>
                                            <th>Qty Change</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_history)): ?>
                                            <?php foreach ($recent_history as $hist): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(substr($hist['item_name'], 0, 15)); ?></td>
                                                <td><span class="badge bg-success"><?php echo ucfirst($hist['action']); ?></span></td>
                                                <td>
                                                    <?php if ($hist['action'] === 'increase'): ?>
                                                        <span class="text-success">+<?php echo ($hist['new_quantity'] - $hist['old_quantity']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-danger"><?php echo ($hist['new_quantity'] - $hist['old_quantity']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small><?php echo formatDate($hist['date_updated'], 'M d H:i'); ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="text-center text-muted">No updates yet</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-lg-12">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-tasks"></i> Quick Actions</h5>
                            <div class="d-grid gap-2 d-sm-flex">
                                <a href="<?php echo BASE_URL; ?>/user/update_inventory.php" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add New Item
                                </a>
                                <a href="<?php echo BASE_URL; ?>/user/inventory.php" class="btn btn-info">
                                    <i class="fas fa-list"></i> View All Items
                                </a>
                                <a href="<?php echo BASE_URL; ?>/user/reports.php" class="btn btn-warning">
                                    <i class="fas fa-file-pdf"></i> Generate Report
                                </a>
                            </div>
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
