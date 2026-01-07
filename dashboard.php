<?php
session_start();

// Check if the user is logged in, if
// not then redirect them to the login page
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}
// Load DB and compute stats for dashboard
include 'database/db_connection.php';
$users_count = 0;
$products_count = 0;
$stock_total = 0;
$recent_products = [];
if (isset($conn)) {
    $res = $conn->query("SELECT COUNT(*) AS cnt FROM userdata");
    if ($res) { $row = $res->fetch_assoc(); $users_count = $row['cnt'] ?? 0; }
    $res = $conn->query("SELECT COUNT(*) AS cnt FROM products");
    if ($res) { $row = $res->fetch_assoc(); $products_count = $row['cnt'] ?? 0; }
    $res = $conn->query("SELECT SUM(qty) AS total_qty FROM products");
    if ($res) { $row = $res->fetch_assoc(); $stock_total = $row['total_qty'] ?? 0; }
    $r = $conn->query("SELECT id, name, sku, price, qty, created_at FROM products ORDER BY id DESC LIMIT 5");
    if ($r) { while ($p = $r->fetch_assoc()) $recent_products[] = $p; }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="stylesheet" href="css/dashboard.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <link rel="shortcut icon" href="https://cdn-icons-png.flaticon.com/512/295/295128.png">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .layout-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar-wrapper {
            width: 280px;
            background: #f8f9fa;
            border-right: 1px solid #dee2e6;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            width: calc(100% - 280px);
        }
        @media (max-width: 768px) {
            .sidebar-wrapper {
                display: none;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="layout-container">
        <!-- Sidebar -->
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <main class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                    <a href="home.php" class="btn btn-outline-secondary">Go to Storefront</a>
                </div>

                <div class="row g-4">
                    <div class="col-12">
                        <div class="card mb-4 shadow-sm">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <h4 class="mb-1">Welcome back, <?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : $_SESSION['email']); ?></h4>
                                    <p class="mb-0 text-muted">Here is the latest overview of your store.</p>
                                </div>
                                <div>
                                    <a href="product_form.php?action=create" class="btn btn-success me-2">New Product</a>
                                    <a href="products.php" class="btn btn-outline-primary me-2">Manage Products</a>
                                    <a href="admin_users.php" class="btn btn-outline-secondary">Manage Users</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card text-white bg-primary h-100 shadow-sm">
                            <div class="card-body">
                                <h6 class="card-title">Users</h6>
                                <h3 class="card-text"><?php echo intval($users_count); ?></h3>
                                <p class="small">Registered users</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-success h-100 shadow-sm">
                            <div class="card-body">
                                <h6 class="card-title">Products</h6>
                                <h3 class="card-text"><?php echo intval($products_count); ?></h3>
                                <p class="small">Total product types</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-warning h-100 shadow-sm">
                            <div class="card-body">
                                <h6 class="card-title">Stock</h6>
                                <h3 class="card-text"><?php echo intval($stock_total); ?></h3>
                                <p class="small">Total items in stock</p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="card-title mb-0">Recent Products</h5>
                                    <div>
                                        <input id="product-search" placeholder="Search products..." class="form-control form-control-sm d-inline-block me-2" style="width:220px;">
                                        <a href="products.php" class="btn btn-sm btn-outline-secondary">View all</a>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr><th>#</th><th>Name</th><th>SKU</th><th>Price</th><th>Qty</th><th>Date Added</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($recent_products)): ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted">No products available yet.</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($recent_products as $i => $p): ?>
                                                    <tr>
                                                        <td><?php echo $i+1; ?></td>
                                                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                                                        <td><?php echo htmlspecialchars($p['sku']); ?></td>
                                                        <td><?php echo htmlspecialchars(number_format($p['price'],2)); ?></td>
                                                        <td><?php echo intval($p['qty']); ?></td>
                                                        <td><?php echo htmlspecialchars($p['created_at'] ?? 'N/A'); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-12">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">Stock Overview</h5>
                                <canvas id="stockChart" height="180" aria-label="Stock chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    const productLabels = [
                        <?php foreach ($recent_products as $p) { echo '"'.htmlspecialchars($p['name'], ENT_QUOTES).'",' ; } ?>
                    ];
                    const productQty = [
                        <?php foreach ($recent_products as $p) { echo intval($p['qty']).','; } ?>
                    ];
                    const ctx = document.getElementById('stockChart');
                    if (ctx) {
                        new Chart(ctx, {
                            type: 'bar',
                            data: { labels: productLabels, datasets: [{ label: 'Quantity', data: productQty, backgroundColor: 'rgba(54, 162, 235, 0.6)'}] },
                            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
                        });
                    }

                    const searchInput = document.getElementById('product-search');
                    if (searchInput) {
                        searchInput.addEventListener('input', function () {
                            const q = this.value.toLowerCase();
                            const rows = document.querySelectorAll('table.table tbody tr');
                            rows.forEach(r => {
                                const name = r.children[1].textContent.toLowerCase();
                                const sku = r.children[2].textContent.toLowerCase();
                                r.style.display = (name.includes(q) || sku.includes(q)) ? '' : 'none';
                            });
                        });
                    }
                </script>
        </main>
    </div>

    <!-- Mobile Menu Button -->
    <button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
        <i class="fa fa-bars"></i>
    </button>
</body>

</html>
