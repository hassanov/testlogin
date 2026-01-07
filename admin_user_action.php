<?php
session_start();
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}
include 'database/db_connection.php';
include 'includes/csrf.php';

// verify admin
$role = null;
$stmt = $conn->prepare('SELECT role FROM userdata WHERE email = ?');
$stmt->bind_param('s', $_SESSION['email']);
$stmt->execute();
$stmt->bind_result($role);
$stmt->fetch();
$stmt->close();
if ($role !== 'admin') {
    echo 'Access denied.';
    exit();
}
$action = $_POST['action'] ?? '';
// CSRF protection
if (!csrf_check($_POST['csrf_token'] ?? '')) { echo 'Invalid CSRF token.'; exit(); }
$user_id = intval($_POST['user_id'] ?? 0);
if ($action === 'update_role' && $user_id) {
    $newRole = $_POST['role'] ?? 'user';
    $allowed = ['user','worker','admin'];
    if (!in_array($newRole, $allowed)) $newRole = 'user';
    $up = $conn->prepare('UPDATE userdata SET role = ? WHERE id = ?');
    $up->bind_param('si', $newRole, $user_id);
    $up->execute();
    $up->close();
    header('Location: admin_users.php');
    exit();
} elseif ($action === 'delete' && $user_id) {
    $del = $conn->prepare('DELETE FROM userdata WHERE id = ?');
    $del->bind_param('i', $user_id);
    $del->execute();
    $del->close();
    header('Location: admin_users.php');
    exit();
}

header('Location: admin_users.php');
exit();
?>