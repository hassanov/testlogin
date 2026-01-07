<?php
// Add pricing fields to products table
include 'db_connection.php';

echo "<h3>Adding pricing fields to products table...</h3>";

// Check if columns already exist
$check_columns = array('purchase_price', 'selling_price', 'stock_qty', 'action_status');
$existing_columns = array();

$result = $conn->query("SHOW COLUMNS FROM products");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $existing_columns[] = $row['Field'];
    }
}

$sql_statements = array();

// Add purchase_price if not exists
if (!in_array('purchase_price', $existing_columns)) {
    $sql_statements[] = "ALTER TABLE products ADD COLUMN purchase_price DECIMAL(10,2) DEFAULT 0.00 AFTER price";
    echo "- Will add 'purchase_price' column<br>";
}

// Add selling_price if not exists
if (!in_array('selling_price', $existing_columns)) {
    $sql_statements[] = "ALTER TABLE products ADD COLUMN selling_price DECIMAL(10,2) DEFAULT 0.00 AFTER purchase_price";
    echo "- Will add 'selling_price' column<br>";
}

// Add stock_qty if not exists (separate from qty for warehouse tracking)
if (!in_array('stock_qty', $existing_columns)) {
    $sql_statements[] = "ALTER TABLE products ADD COLUMN stock_qty INT DEFAULT 0 AFTER qty";
    echo "- Will add 'stock_qty' column<br>";
}

// Add action_status if not exists
if (!in_array('action_status', $existing_columns)) {
    $sql_statements[] = "ALTER TABLE products ADD COLUMN action_status VARCHAR(50) DEFAULT 'active' AFTER stock_qty";
    echo "- Will add 'action_status' column<br>";
}

if (empty($sql_statements)) {
    echo "<br><div style='color: green; font-weight: bold;'>✓ All columns already exist! No changes needed.</div>";
} else {
    echo "<br><h4>Executing alterations...</h4>";
    foreach ($sql_statements as $sql) {
        if ($conn->query($sql) === TRUE) {
            echo "<div style='color: green;'>✓ Success: " . htmlspecialchars($sql) . "</div>";
        } else {
            echo "<div style='color: red;'>✗ Error: " . $conn->error . "</div>";
        }
    }
    echo "<br><div style='color: green; font-weight: bold;'>✓ Products table updated successfully!</div>";
}

echo "<br><br><a href='../products.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Go to Products Page</a>";

$conn->close();
?>
