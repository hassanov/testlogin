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
if (!csrf_check($_POST['csrf_token'] ?? '')) { 
    echo 'Invalid CSRF token.'; 
    exit(); 
}

if ($action === 'create') {
    if ($role !== 'admin') {
        echo 'Access denied.'; 
        exit();
    }
    
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    $color = trim($_POST['color'] ?? 'primary');
    $description = trim($_POST['description'] ?? '');
    
    if ($name === '') { 
        echo 'Category name required.'; 
        exit(); 
    }
    
    $stmt = $conn->prepare('INSERT INTO categories (name, icon, color, description) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssss', $name, $icon, $color, $description);
    
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: products.php#categories');
        exit();
    } else {
        echo 'Error: Category name already exists.';
        $stmt->close();
        exit();
    }
}

if ($action === 'edit') {
    if ($role !== 'admin') { 
        echo 'Access denied.'; 
        exit(); 
    }
    
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'fa-tag');
    $color = trim($_POST['color'] ?? 'primary');
    $description = trim($_POST['description'] ?? '');
    
    if ($id <= 0 || $name === '') { 
        echo 'Invalid data.'; 
        exit(); 
    }
    
    $stmt = $conn->prepare('UPDATE categories SET name = ?, icon = ?, color = ?, description = ? WHERE id = ?');
    $stmt->bind_param('ssssi', $name, $icon, $color, $description, $id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: products.php#categories');
    exit();
}

if ($action === 'delete') {
    if ($role !== 'admin') { 
        echo 'Access denied.'; 
        exit(); 
    }
    
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) { 
        header('Location: products.php#categories'); 
        exit(); 
    }
    
    $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: products.php#categories');
    exit();
}

header('Location: products.php');
exit();
?>
