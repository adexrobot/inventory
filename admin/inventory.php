<?php
/**
 * Admin Inventory Monitoring
 * View all inventory items from all users
 */

$page_title = 'Inventory Monitoring';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('admin');

$db = connectDatabase();

// Get filters
$user_filter = $_GET['user'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = sanitizeInput($_GET['search'] ?? '');

// Build query
$query = '
    SELECT i.id, i.item_name, i.description, i.quantity, i.unit, i.reorder_level,
           c.category_name, u.fullname as user_name, i.updated_at
    FROM inventory i
    JOIN categories c ON i.category_id = c.id
    JOIN users u ON i.user_id = u.id
    WHERE 1=1
';

$params = [];

if (!empty($user_filter)) {
    $query .= ' AND i.user_id = :user_id';
    $params[':user_id'] = $user_filter;
}

if (!empty($category_filter)) {
    $query .= ' AND i.category_id = :category_id';
    $params[':category_id'] = $category_filter;
}

if (!empty($search)) {
    $query .= ' AND (i.item_name LIKE :search OR i.description LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$query .= ' ORDER BY i.updated_at DESC';

try {
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $inventory = $stmt->fetchAll();

    // Get users and categories for filters
    $users_stmt = $db->prepare('SELECT id, fullname FROM users WHERE role = "user" ORDER BY fullname');
    $users_stmt->execute();
    $users = $users_stmt->fetchAll();

    $cats_stmt = $db->prepare('SELECT id, category_name FROM categories ORDER BY category_name');
    $cats_stmt->execute();
    $categories = $cats_stmt->fetchAll();
} catch (Exception $e) {
    error_log('Inventory query error: ' . $e->getMessage());
    $inventory = [];
    $users = [];
    $categories = [];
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
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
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
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/admin/users.php">
                        <i class="fas fa-users"></i> User Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/admin/inventory.php">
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
                <h1 class="mb-4"><i class="fas fa-boxes"></i> Inventory Monitoring</h1>

                <!-- Filters -->
                <div class="table-wrapper mb-4">
                    <h5 class="mb-3">Filters</h5>
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <input type="text" class="form-control" name="search" placeholder="Search items..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" name="user">
                                <option value="">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo ($user_filter == $user['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['fullname']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" name="category">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Inventory Table -->
                <div class="table-wrapper">
                    <h5 class="mb-3">Inventory Items (<?php echo count($inventory); ?> items)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover data-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Owner</th>
                                    <th>Status</th>
                                    <th>Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory as $item): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($item['category_name']); ?></span></td>
                                    <td><?php echo htmlspecialchars(substr($item['description'], 0, 50)); ?></td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                    <td><?php echo htmlspecialchars($item['user_name']); ?></td>
                                    <td>
                                        <?php if ($item['quantity'] <= $item['reorder_level']): ?>
                                            <span class="badge bg-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo formatDate($item['updated_at'], 'M d, Y'); ?></small></td>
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
            <p class="mb-0">&copy; 2024 Inventory Management System.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/script.js"></script>
</body>
</html>
