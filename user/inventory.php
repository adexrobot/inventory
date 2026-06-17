<?php
/**
 * User Inventory Management
 * View and manage user's inventory items
 */

$page_title = 'My Inventory';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('user');

$db = connectDatabase();
$errors = [];
$success = '';
$inventory = [];
$categories = [];

// Get categories
try {
    $stmt = $db->prepare('SELECT id, category_name FROM categories ORDER BY category_name');
    $stmt->execute();
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('Get categories error: ' . $e->getMessage());
}

// Get user's inventory
try {
    $stmt = $db->prepare('
        SELECT i.id, i.item_name, i.description, i.quantity, i.unit, i.reorder_level,
               c.category_name, i.date_added, i.updated_at
        FROM inventory i
        JOIN categories c ON i.category_id = c.id
        WHERE i.user_id = :user_id
        ORDER BY i.updated_at DESC
    ');
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $inventory = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('Get inventory error: ' . $e->getMessage());
}

// Handle add item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $item_name = sanitizeInput($_POST['item_name'] ?? '');
    $category_id = sanitizeInput($_POST['category_id'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $unit = sanitizeInput($_POST['unit'] ?? 'pieces');
    $reorder_level = intval($_POST['reorder_level'] ?? 10);
    
    if (empty($item_name)) $errors[] = 'Item name is required';
    if (empty($category_id)) $errors[] = 'Category is required';
    if ($quantity < 0) $errors[] = 'Quantity cannot be negative';
    if ($reorder_level < 0) $errors[] = 'Reorder level cannot be negative';
    
    if (empty($errors)) {
        try {
            $stmt = $db->prepare('
                INSERT INTO inventory (user_id, category_id, item_name, description, quantity, unit, reorder_level)
                VALUES (:user_id, :category_id, :item_name, :description, :quantity, :unit, :reorder_level)
            ');
            
            $stmt->execute([
                ':user_id' => $_SESSION['user_id'],
                ':category_id' => $category_id,
                ':item_name' => $item_name,
                ':description' => $description,
                ':quantity' => $quantity,
                ':unit' => $unit,
                ':reorder_level' => $reorder_level
            ]);
            
            logActivity($_SESSION['user_id'], 'Add Item', 'Added inventory item: ' . $item_name);
            $success = 'Item added successfully';
            
            // Refresh inventory
            $stmt = $db->prepare('
                SELECT i.id, i.item_name, i.description, i.quantity, i.unit, i.reorder_level,
                       c.category_name, i.date_added, i.updated_at
                FROM inventory i
                JOIN categories c ON i.category_id = c.id
                WHERE i.user_id = :user_id
                ORDER BY i.updated_at DESC
            ');
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $inventory = $stmt->fetchAll();
        } catch (Exception $e) {
            error_log('Add item error: ' . $e->getMessage());
            $errors[] = 'Failed to add item';
        }
    }
}

// Handle delete item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete') {
    $item_id = intval($_POST['item_id'] ?? 0);
    
    if ($item_id > 0) {
        try {
            $stmt = $db->prepare('DELETE FROM inventory WHERE id = :id AND user_id = :user_id');
            $stmt->execute([':id' => $item_id, ':user_id' => $_SESSION['user_id']]);
            
            logActivity($_SESSION['user_id'], 'Delete Item', 'Deleted inventory item ID: ' . $item_id);
            $success = 'Item deleted successfully';
            
            // Refresh inventory
            $stmt = $db->prepare('
                SELECT i.id, i.item_name, i.description, i.quantity, i.unit, i.reorder_level,
                       c.category_name, i.date_added, i.updated_at
                FROM inventory i
                JOIN categories c ON i.category_id = c.id
                WHERE i.user_id = :user_id
                ORDER BY i.updated_at DESC
            ');
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $inventory = $stmt->fetchAll();
        } catch (Exception $e) {
            $errors[] = 'Failed to delete item';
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
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/user/dashboard.php">
                <i class="fas fa-boxes"></i> IMS User
            </a>
            <div class="navbar-collapse ms-auto">
                <ul class="navbar-nav">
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
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/user/inventory.php">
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
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-boxes"></i> My Inventory</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php foreach ($errors as $error): echo htmlspecialchars($error) . '<br>'; endforeach; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo htmlspecialchars($success); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add Item Form -->
                <div class="table-wrapper mb-4">
                    <h5 class="mb-3"><i class="fas fa-plus"></i> Add New Item</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="item_name" class="form-label">Item Name</label>
                                    <input type="text" class="form-control" id="item_name" name="item_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-control" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="2"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Quantity</label>
                                    <input type="number" class="form-control" id="quantity" name="quantity" value="0" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="unit" class="form-label">Unit</label>
                                    <input type="text" class="form-control" id="unit" name="unit" value="pieces">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="reorder_level" class="form-label">Reorder Level</label>
                                    <input type="number" class="form-control" id="reorder_level" name="reorder_level" value="10" min="0">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Item</button>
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
                                    <th>Reorder Level</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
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
                                    <td><?php echo $item['reorder_level']; ?></td>
                                    <td>
                                        <?php if ($item['quantity'] <= $item['reorder_level']): ?>
                                            <span class="badge bg-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small><?php echo formatDate($item['updated_at'], 'M d, Y'); ?></small></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>/user/update_inventory.php?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this item?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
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
