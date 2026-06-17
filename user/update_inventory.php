<?php
/**
 * Update Inventory
 * Increase/decrease inventory quantity and record history
 */

$page_title = 'Update Stock';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('user');

$db = connectDatabase();
$errors = [];
$success = '';
$edit_item = null;

// Get edit item if provided
$edit_id = $_GET['edit'] ?? null;
if ($edit_id) {
    try {
        $stmt = $db->prepare('
            SELECT i.id, i.item_name, i.quantity, i.category_id, c.category_name
            FROM inventory i
            JOIN categories c ON i.category_id = c.id
            WHERE i.id = :id AND i.user_id = :user_id
        ');
        $stmt->execute([':id' => $edit_id, ':user_id' => $_SESSION['user_id']]);
        $edit_item = $stmt->fetch();
    } catch (Exception $e) {
        error_log('Get edit item error: ' . $e->getMessage());
    }
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inventory_id = intval($_POST['inventory_id'] ?? 0);
    $action = sanitizeInput($_POST['action'] ?? '');
    $change_quantity = intval($_POST['change_quantity'] ?? 0);
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if ($inventory_id <= 0) $errors[] = 'Invalid item';
    if ($change_quantity <= 0) $errors[] = 'Quantity must be greater than 0';
    
    if (empty($errors)) {
        try {
            // Get current quantity
            $stmt = $db->prepare('SELECT quantity FROM inventory WHERE id = :id AND user_id = :user_id');
            $stmt->execute([':id' => $inventory_id, ':user_id' => $_SESSION['user_id']]);
            $item = $stmt->fetch();
            
            if (!$item) {
                $errors[] = 'Item not found';
            } else {
                $old_quantity = $item['quantity'];
                $new_quantity = $old_quantity;
                
                if ($action === 'increase') {
                    $new_quantity = $old_quantity + $change_quantity;
                } elseif ($action === 'decrease') {
                    $new_quantity = $old_quantity - $change_quantity;
                    if ($new_quantity < 0) {
                        $errors[] = 'Cannot decrease below 0';
                    }
                }
                
                if (empty($errors)) {
                    // Update inventory
                    $update_stmt = $db->prepare('UPDATE inventory SET quantity = :quantity WHERE id = :id');
                    $update_stmt->execute([':quantity' => $new_quantity, ':id' => $inventory_id]);
                    
                    // Record history
                    $history_stmt = $db->prepare('
                        INSERT INTO inventory_history (inventory_id, user_id, old_quantity, new_quantity, action, notes)
                        VALUES (:inventory_id, :user_id, :old_quantity, :new_quantity, :action, :notes)
                    ');
                    $history_stmt->execute([
                        ':inventory_id' => $inventory_id,
                        ':user_id' => $_SESSION['user_id'],
                        ':old_quantity' => $old_quantity,
                        ':new_quantity' => $new_quantity,
                        ':action' => $action,
                        ':notes' => $notes
                    ]);
                    
                    logActivity($_SESSION['user_id'], 'Update Inventory', "Updated item ID $inventory_id: $action by $change_quantity");
                    $success = 'Inventory updated successfully';
                }
            }
        } catch (Exception $e) {
            error_log('Update inventory error: ' . $e->getMessage());
            $errors[] = 'Failed to update inventory';
        }
    }
}

// Get user's inventory items
$inventory = [];
try {
    $stmt = $db->prepare('
        SELECT i.id, i.item_name, i.quantity, c.category_name
        FROM inventory i
        JOIN categories c ON i.category_id = c.id
        WHERE i.user_id = :user_id
        ORDER BY i.item_name
    ');
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $inventory = $stmt->fetchAll();
} catch (Exception $e) {
    error_log('Get inventory error: ' . $e->getMessage());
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
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/inventory.php">
                        <i class="fas fa-boxes"></i> My Inventory
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/user/update_inventory.php">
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
                <h1 class="mb-4"><i class="fas fa-edit"></i> Update Stock</h1>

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

                <!-- Update Form -->
                <div class="table-wrapper mb-4">
                    <h5 class="mb-3"><i class="fas fa-sync"></i> Update Quantity</h5>
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="inventory_id" class="form-label">Select Item</label>
                                    <select class="form-control" id="inventory_id" name="inventory_id" required onchange="updateCurrentQty()">
                                        <option value="">Choose an item...</option>
                                        <?php foreach ($inventory as $item): ?>
                                            <option value="<?php echo $item['id']; ?>" data-qty="<?php echo $item['quantity']; ?>">
                                                <?php echo htmlspecialchars($item['item_name']); ?> (<?php echo $item['quantity']; ?> current)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="current_qty" class="form-label">Current Quantity</label>
                                    <input type="text" class="form-control" id="current_qty" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="action" class="form-label">Action</label>
                                    <select class="form-control" id="action" name="action" required>
                                        <option value="increase">Increase (+)</option>
                                        <option value="decrease">Decrease (-)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="change_quantity" class="form-label">Quantity to Change</label>
                                    <input type="number" class="form-control" id="change_quantity" name="change_quantity" value="1" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="new_qty" class="form-label">New Quantity</label>
                                    <input type="text" class="form-control" id="new_qty" disabled>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Add notes about this update..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Update Inventory</button>
                        <a href="<?php echo BASE_URL; ?>/user/inventory.php" class="btn btn-secondary">Cancel</a>
                    </form>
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
    <script>
        function updateCurrentQty() {
            const select = document.getElementById('inventory_id');
            const currentQty = select.options[select.selectedIndex].getAttribute('data-qty');
            document.getElementById('current_qty').value = currentQty || '';
            updateNewQty();
        }

        function updateNewQty() {
            const currentQty = parseInt(document.getElementById('current_qty').value) || 0;
            const changeQty = parseInt(document.getElementById('change_quantity').value) || 0;
            const action = document.getElementById('action').value;
            
            let newQty = currentQty;
            if (action === 'increase') {
                newQty = currentQty + changeQty;
            } else if (action === 'decrease') {
                newQty = currentQty - changeQty;
            }
            
            document.getElementById('new_qty').value = newQty >= 0 ? newQty : 'Invalid';
        }

        document.getElementById('change_quantity').addEventListener('change', updateNewQty);
        document.getElementById('action').addEventListener('change', updateNewQty);
    </script>
</body>
</html>
