<?php
/**
 * Admin Reports
 * Generate system-wide reports
 */

$page_title = 'Reports';

require_once '../.env.php';
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireRole('admin');

$db = connectDatabase();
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
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/admin/dashboard.php"><i class="fas fa-boxes"></i> IMS Admin</a>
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
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/admin/users.php"><i class="fas fa-users"></i> Users</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/admin/inventory.php"><i class="fas fa-boxes"></i> Inventory</a></li>
                <li class="nav-item"><a class="nav-link active" href="<?php echo BASE_URL; ?>/admin/reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            </ul>
        </div>

        <div class="content">
            <div class="container-fluid">
                <h1 class="mb-4"><i class="fas fa-chart-bar"></i> System Reports</h1>
                <div class="table-wrapper">
                    <p class="text-muted">Advanced reports feature - coming soon with more details</p>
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
