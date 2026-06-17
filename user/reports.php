<?php
/**
 * User Reports
 * Generate and export inventory reports
 */

$page_title = 'Reports';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('user');

$db = connectDatabase();

// Get report data
try {
    // Current inventory summary
    $summary_stmt = $db->prepare('
        SELECT c.category_name, COUNT(*) as item_count, SUM(i.quantity) as total_qty
        FROM inventory i
        JOIN categories c ON i.category_id = c.id
        WHERE i.user_id = :user_id
        GROUP BY c.id, c.category_name
        ORDER BY c.category_name
    ');
    $summary_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $summary = $summary_stmt->fetchAll();

    // Low stock items
    $lowstock_stmt = $db->prepare('
        SELECT i.item_name, i.quantity, i.reorder_level, c.category_name
        FROM inventory i
        JOIN categories c ON i.category_id = c.id
        WHERE i.user_id = :user_id AND i.quantity <= i.reorder_level
        ORDER BY i.quantity ASC
    ');
    $lowstock_stmt->execute([':user_id' => $_SESSION['user_id']]);
    $lowstock = $lowstock_stmt->fetchAll();

} catch (Exception $e) {
    error_log('Report error: ' . $e->getMessage());
    $summary = [];
    $lowstock = [];
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inventory_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write header
    fputcsv($output, ['Inventory Report', date('Y-m-d H:i:s')]);
    fputcsv($output, ['User', $_SESSION['fullname']]);
    fputcsv($output, []);
    
    // Write inventory items
    fputcsv($output, ['Item Name', 'Category', 'Quantity', 'Unit', 'Reorder Level', 'Status']);
    
    try {
        $export_stmt = $db->prepare('
            SELECT i.item_name, c.category_name, i.quantity, i.unit, i.reorder_level
            FROM inventory i
            JOIN categories c ON i.category_id = c.id
            WHERE i.user_id = :user_id
            ORDER BY c.category_name, i.item_name
        ');
        $export_stmt->execute([':user_id' => $_SESSION['user_id']]);
        
        while ($row = $export_stmt->fetch()) {
            $status = ($row['quantity'] <= $row['reorder_level']) ? 'Low Stock' : 'In Stock';
            fputcsv($output, [
                $row['item_name'],
                $row['category_name'],
                $row['quantity'],
                $row['unit'],
                $row['reorder_level'],
                $status
            ]);
        }
    } catch (Exception $e) {
        error_log('Export error: ' . $e->getMessage());
    }
    
    fclose($output);
    exit();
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
                    <a class="nav-link" href="<?php echo BASE_URL; ?>/user/update_inventory.php">
                        <i class="fas fa-edit"></i> Update Stock
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="<?php echo BASE_URL; ?>/user/reports.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                </li>
            </ul>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-chart-bar"></i> Reports</h1>

                <!-- Export Options -->
                <div class="table-wrapper mb-4">
                    <h5 class="mb-3">Export Options</h5>
                    <div class="btn-group" role="group">
                        <a href="?export=csv" class="btn btn-success">
                            <i class="fas fa-file-csv"></i> Export as CSV
                        </a>
                        <button class="btn btn-primary" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                </div>

                <!-- Summary -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-boxes"></i> Inventory Summary by Category</h5>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Items Count</th>
                                            <th>Total Quantity</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($summary)): ?>
                                            <?php foreach ($summary as $row): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                                <td><?php echo $row['item_count']; ?></td>
                                                <td><?php echo $row['total_qty']; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-muted">No items</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Report Info -->
                    <div class="col-lg-4">
                        <div class="table-wrapper">
                            <h5 class="mb-3"><i class="fas fa-info-circle"></i> Report Information</h5>
                            <p>
                                <strong>Generated on:</strong> <?php echo date('M d, Y H:i:s'); ?><br>
                                <strong>User:</strong> <?php echo htmlspecialchars($_SESSION['fullname']); ?><br>
                                <strong>Report Type:</strong> Inventory Summary
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <div class="table-wrapper">
                    <h5 class="mb-3"><i class="fas fa-exclamation-triangle"></i> Low Stock Items</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Current Qty</th>
                                    <th>Reorder Level</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($lowstock)): ?>
                                    <?php foreach ($lowstock as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                        <td class="text-danger"><strong><?php echo $item['quantity']; ?></strong></td>
                                        <td><?php echo $item['reorder_level']; ?></td>
                                        <td><span class="badge bg-warning">Low Stock</span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">All items have sufficient stock</td></tr>
                                <?php endif; ?>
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
</body>
</html>
