<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include 'database/db_connection.php';
$suppliers = [];
if (isset($conn)) {
    $res = $conn->query("SHOW TABLES LIKE 'suppliers'");
    if ($res && $res->num_rows) {
        $r = $conn->query("SELECT id, name, contact_email FROM suppliers ORDER BY id DESC LIMIT 100");
        if ($r) {
            while ($row = $r->fetch_assoc()) $suppliers[] = $row;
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
    <title>Forniseur</title>
    <?php include __DIR__ . '/includes/layout_styles.php'; ?>
</head>
<body>
    <div class="layout-container">
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        <main class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Forniseur (Suppliers)</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <?php if (empty($suppliers)): ?>
                    <div class="alert alert-secondary">No suppliers found. Create a `suppliers` table with `id,name,contact_email`.</div>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($suppliers as $s): ?>
                            <li class="list-group-item">
                                <strong><?php echo htmlspecialchars($s['name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($s['contact_email']); ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
        </main>
    </div>
    <button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
        <i class="fa fa-bars"></i>
    </button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
