<?php
session_start();
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}
include 'includes/csrf.php';
include 'database/db_connection.php';
// get role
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

$action = $_POST['action'] ?? '';
// CSRF check for all POST actions
if (!csrf_check($_POST['csrf_token'] ?? '')) { echo 'Invalid CSRF token.'; exit(); }

if ($action === 'create') {
    if ($role !== 'admin') {
        echo 'Access denied.'; exit();
    }
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $purchase_price = floatval($_POST['purchase_price'] ?? 0);
    $selling_price = floatval($_POST['selling_price'] ?? 0);
    $qty = intval($_POST['qty'] ?? 0);
    $stock_qty = intval($_POST['stock_qty'] ?? 0);
    $action_status = trim($_POST['action_status'] ?? 'active');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    
    if ($name === '') { echo 'Name required.'; exit(); }
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['image']['type'], $allowed_types) && $_FILES['image']['size'] <= $max_size) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('product_') . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = $upload_path;
            }
        }
    }
    
    // Check if new pricing columns exist
    $check_cols = $conn->query("SHOW COLUMNS FROM products LIKE 'purchase_price'");
    $has_pricing = ($check_cols && $check_cols->num_rows > 0);
    
    if ($has_pricing) {
        // New table structure with all fields
        $stmt = $conn->prepare('INSERT INTO products (name, image, description, category, sku, price, purchase_price, selling_price, qty, stock_qty, action_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssdddiis', $name, $image_path, $description, $category, $sku, $price, $purchase_price, $selling_price, $qty, $stock_qty, $action_status);
    } else {
        // Check if description column exists
        $check_desc = $conn->query("SHOW COLUMNS FROM products LIKE 'description'");
        if ($check_desc && $check_desc->num_rows > 0) {
            $stmt = $conn->prepare('INSERT INTO products (name, image, description, category, sku, price, qty) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('sssssdi', $name, $image_path, $description, $category, $sku, $price, $qty);
        } else {
            // Old table structure
            $stmt = $conn->prepare('INSERT INTO products (name, sku, price, qty) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssdi', $name, $sku, $price, $qty);
        }
    }
    
    $stmt->execute();
    $stmt->close();
    header('Location: products.php');
    exit();
}

if ($action === 'edit') {
    if ($role !== 'admin') { echo 'Access denied.'; exit(); }
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $purchase_price = floatval($_POST['purchase_price'] ?? 0);
    $selling_price = floatval($_POST['selling_price'] ?? 0);
    $qty = intval($_POST['qty'] ?? 0);
    $stock_qty = intval($_POST['stock_qty'] ?? 0);
    $action_status = trim($_POST['action_status'] ?? 'active');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if ($id <= 0 || $name === '') { echo 'Invalid data.'; exit(); }
    
    // Check if new pricing columns exist
    $check_cols = $conn->query("SHOW COLUMNS FROM products LIKE 'purchase_price'");
    $has_pricing = ($check_cols && $check_cols->num_rows > 0);
    
    if ($has_pricing) {
        $stmt = $conn->prepare('UPDATE products SET name = ?, sku = ?, price = ?, purchase_price = ?, selling_price = ?, qty = ?, stock_qty = ?, action_status = ?, category = ?, description = ? WHERE id = ?');
        $stmt->bind_param('ssdddiisssi', $name, $sku, $price, $purchase_price, $selling_price, $qty, $stock_qty, $action_status, $category, $description, $id);
    } else {
        $stmt = $conn->prepare('UPDATE products SET name = ?, sku = ?, price = ?, qty = ? WHERE id = ?');
        $stmt->bind_param('ssdii', $name, $sku, $price, $qty, $id);
    }
    
    $stmt->execute();
    $stmt->close();
    header('Location: products.php');
    exit();
}

if ($action === 'delete') {
    if ($role !== 'admin') { echo 'Access denied.'; exit(); }
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) { header('Location: products.php'); exit(); }
    $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    header('Location: products.php');
    exit();
}

if ($action === 'update_stock') {
    if (!in_array($role, ['worker','admin'])) { echo 'Access denied.'; exit(); }
    $id = intval($_POST['id'] ?? 0);
    $qty = intval($_POST['qty'] ?? 0);
    if ($id <= 0) { echo 'Invalid product id.'; exit(); }
    $stmt = $conn->prepare('UPDATE products SET qty = ? WHERE id = ?');
    $stmt->bind_param('ii', $qty, $id);
    $stmt->execute();
    $stmt->close();
    header('Location: products.php');
    exit();
}

header('Location: products.php');
exit();
?>