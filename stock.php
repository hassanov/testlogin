<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include 'database/db_connection.php';
$stock = [];
$table_exists = false;

// Handle initialization request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['init_stock']) && isset($conn)) {
    // Insert stock records for products that don't have any entry in stock table
    // We copy the current 'qty' from products table to 'Main Warehouse'
    $sql_init = "INSERT INTO stock (product_id, qty, location)
                 SELECT id, qty, 'Main Warehouse'
                 FROM products
                 WHERE id NOT IN (SELECT DISTINCT product_id FROM stock)";
    $conn->query($sql_init);
    header("Location: stock.php");
    exit();
}

if (isset($conn)) {
    $res = $conn->query("SHOW TABLES LIKE 'stock'");
    if ($res && $res->num_rows) {
        $table_exists = true;
        $r = $conn->query("SELECT s.id, s.product_id, p.name as product_name, s.qty, s.location, s.created_at 
                          FROM stock s 
                          LEFT JOIN products p ON s.product_id = p.id 
                          ORDER BY s.id DESC LIMIT 100");
        if ($r) {
            while ($row = $r->fetch_assoc()) $stock[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <title>Stock</title>
    <?php include __DIR__ . '/includes/layout_styles.php'; ?>
</head>
<body>
    <div class="layout-container">
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        <main class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Stock</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <?php if (!$table_exists): ?>
                    <div class="alert alert-warning">
                        <strong>Stock table not found!</strong> 
                        <p class="mb-2">The stock table needs to be created in your database.</p>
                        <a href="database/create_stock_table.php" class="btn btn-primary btn-sm">
                            <i class="fa fa-database me-2"></i>Create Stock Table Now
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product ID</th>
                                    <th>Product Name</th>
                                    <th>Quantity</th>
                                    <th>Location</th>
                                    <th>Last Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($stock)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            No stock records found.<br>
                                            <form method="post" class="d-inline-block mt-2">
                                                <button type="submit" name="init_stock" class="btn btn-sm btn-primary">
                                                    <i class="fa fa-refresh"></i> Initialize Stock from Products
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($stock as $i => $s): ?>
                                        <tr>
                                            <td><?php echo $i+1; ?></td>
                                            <td><?php echo htmlspecialchars($s['product_id']); ?></td>
                                            <td><?php echo htmlspecialchars($s['product_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($s['qty']); ?></td>
                                            <td><?php echo htmlspecialchars($s['location']); ?></td>
                                            <td><?php echo htmlspecialchars($s['created_at'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
        </main>
    </div>
    <button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
        <i class="fa fa-bars"></i>
    </button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
