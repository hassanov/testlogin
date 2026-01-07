<?php
session_start();
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}
include 'database/db_connection.php';
include 'includes/csrf.php';
// determine role
$role = 'user';
if (isset($_SESSION['email'])) {
    $s = $conn->prepare('SELECT role FROM userdata WHERE email = ?');
    $s->bind_param('s', $_SESSION['email']);
    $s->execute();
    $s->bind_result($r);
    $s->fetch();
    if ($r) $role = $r;
    $s->close();
}
if (!in_array($role, ['worker','admin'])) {
    echo 'Access denied.';
    exit();
}

$id = intval($_GET['id'] ?? 0);
$product = null;
if ($id) {
    $stmt = $conn->prepare('SELECT id, name, qty FROM products WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->bind_result($pid,$name,$qty);
        if ($stmt->fetch()) {
            $product = ['id'=>$pid,'name'=>$name,'qty'=>$qty];
        }
        $stmt->close();
    }
}
if (!$product) {
    echo 'Product not found.';
    exit();
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
<title>Edit Stock</title>
<?php include __DIR__ . '/includes/layout_styles.php'; ?>
</head>
<body>
<div class="layout-container">
    <div class="sidebar-wrapper">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
    </div>
    <main class="main-content">
            <h2>Edit Stock for <?php echo htmlspecialchars($product['name']); ?></h2>
            <form method="post" action="products_action.php">
        <input type="hidden" name="action" value="update_stock">
        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
        <?php echo csrf_input(); ?>
        <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input class="form-control" name="qty" type="number" required value="<?php echo htmlspecialchars($product['qty']); ?>">
        </div>
        <button class="btn btn-primary" type="submit">Save</button>
            <a href="products.php" class="btn btn-secondary">Cancel</a>
            </form>
    </main>
</div>
<button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
    <i class="fa fa-bars"></i>
</button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
