<?php
// Installer for database schema and sample data
require_once __DIR__ . '/db_connection.php';

if (!isset($conn)) {
    echo "Database connection not available.\n";
    exit;
}

$sql = file_get_contents(__DIR__ . '/schema.sql');
if ($sql === false) {
    echo "Failed to read schema.sql\n";
    exit;
}

if ($conn->multi_query($sql)) {
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "Tables created or already exist.\n";
} else {
    echo "Error creating tables: " . $conn->error . "\n";
    exit;
}
// Insert sample user if not exists
$adminEmail = 'admin@example.com';
$adminPassword = 'Password123';
$adminUsername = 'admin';
$adminRole = 'admin';

$stmt = $conn->prepare('SELECT id FROM userdata WHERE email = ?');
$stmt->bind_param('s', $adminEmail);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    // include role column if present
    $colRes = $conn->query("SHOW COLUMNS FROM userdata LIKE 'role'");
    if ($colRes && $colRes->num_rows > 0) {
        $ins = $conn->prepare('INSERT INTO userdata (email, password, username, role) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $adminEmail, $hash, $adminUsername, $adminRole);
    } else {
        $ins = $conn->prepare('INSERT INTO userdata (email, password, username) VALUES (?, ?, ?)');
        $ins->bind_param('sss', $adminEmail, $hash, $adminUsername);
    }
    if ($ins->execute()) {
        echo "Inserted sample user: {$adminEmail} with password: {$adminPassword}\n";
    } else {
        echo "Failed to insert sample user: " . $ins->error . "\n";
    }
    $ins->close();
} else {
    echo "Sample user already exists.\n";
    $stmt->close();
}

// Insert sample products
$sampleProducts = [
    ['Widget A', 'WGT-A', 9.99, 100],
    ['Widget B', 'WGT-B', 14.5, 50],
];
$haveProducts = $conn->query("SELECT COUNT(*) AS cnt FROM products")->fetch_assoc()['cnt'] ?? 0;
if ($haveProducts == 0) {
    $pstmt = $conn->prepare('INSERT INTO products (name, sku, price, qty) VALUES (?, ?, ?, ?)');
    foreach ($sampleProducts as $p) {
        $pstmt->bind_param('ssdi', $p[0], $p[1], $p[2], $p[3]);
        $pstmt->execute();
    }
    $pstmt->close();
    echo "Inserted sample products.\n";
} else {
    echo "Products table not empty; skipped sample inserts.\n";
}

// Insert sample suppliers
$haveSuppliers = $conn->query("SELECT COUNT(*) AS cnt FROM suppliers")->fetch_assoc()['cnt'] ?? 0;
if ($haveSuppliers == 0) {
    $sstmt = $conn->prepare('INSERT INTO suppliers (name, contact_email) VALUES (?, ?)');
    $sstmt->bind_param('ss', $name, $email);
    $suppliers = [
        ['Acme Corp', 'sales@acme.example'],
        ['SupplyCo', 'info@supplyco.example']
    ];
    foreach ($suppliers as $sp) {
        $name = $sp[0]; $email = $sp[1];
        $sstmt->execute();
    }
    $sstmt->close();
    echo "Inserted sample suppliers.\n";
} else {
    echo "Suppliers table not empty; skipped sample inserts.\n";
}

// Insert sample stock (link to first product)
$haveStock = $conn->query("SELECT COUNT(*) AS cnt FROM stock")->fetch_assoc()['cnt'] ?? 0;
if ($haveStock == 0) {
    $prod = $conn->query("SELECT id FROM products ORDER BY id LIMIT 1")->fetch_assoc();
    if ($prod) {
        $pid = $prod['id'];
        $st = $conn->prepare('INSERT INTO stock (product_id, qty, location) VALUES (?, ?, ?)');
        $loc = 'Main Warehouse';
        $qty = 100;
        $st->bind_param('iis', $pid, $qty, $loc);
        $st->execute();
        $st->close();
        echo "Inserted sample stock for product id {$pid}.\n";
    } else {
        echo "No products found to create stock entries.\n";
    }
} else {
    echo "Stock table not empty; skipped sample inserts.\n";
}

echo "Done.\n";
$conn->close();
?>