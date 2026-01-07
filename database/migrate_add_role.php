<?php
// Adds `role` column to userdata if missing
require_once __DIR__ . '/db_connection.php';
if (!isset($conn)) {
    echo "DB connection not available.\n";
    exit;
}

$colExists = false;
$res = $conn->query("SHOW COLUMNS FROM userdata LIKE 'role'");
if ($res && $res->num_rows > 0) {
    $colExists = true;
}

if ($colExists) {
    echo "Column `role` already exists.\n";
    $conn->close();
    exit;
}

$sql = "ALTER TABLE userdata ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user'";
if ($conn->query($sql) === TRUE) {
    echo "Added role column to userdata.\n";
    // Optionally set admin user if exists
    $conn->query("UPDATE userdata SET role='admin' WHERE email='admin@example.com'");
} else {
    echo "Error adding column: " . $conn->error . "\n";
}

$conn->close();
?>