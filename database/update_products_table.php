<?php
// Update products table to add image, description, and category fields
include 'db_connection.php';

$sql = "ALTER TABLE products 
        ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT NULL AFTER name,
        ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL AFTER image,
        ADD COLUMN IF NOT EXISTS category VARCHAR(100) DEFAULT NULL AFTER description";

if ($conn->query($sql) === TRUE) {
    echo "Products table updated successfully!<br>";
    echo "Added columns: image, description, category<br>";
    echo "<br><a href='../products.php'>Go to Products Page</a>";
} else {
    // Try alternative approach for MySQL versions that don't support IF NOT EXISTS
    $columns_to_add = [
        'image' => "ALTER TABLE products ADD COLUMN image VARCHAR(255) DEFAULT NULL AFTER name",
        'description' => "ALTER TABLE products ADD COLUMN description TEXT DEFAULT NULL AFTER image",
        'category' => "ALTER TABLE products ADD COLUMN category VARCHAR(100) DEFAULT NULL AFTER description"
    ];
    
    foreach ($columns_to_add as $col => $sql) {
        // Check if column exists
        $check = $conn->query("SHOW COLUMNS FROM products LIKE '$col'");
        if ($check->num_rows == 0) {
            if ($conn->query($sql)) {
                echo "Added column: $col<br>";
            } else {
                echo "Error adding $col: " . $conn->error . "<br>";
            }
        } else {
            echo "Column $col already exists<br>";
        }
    }
    echo "<br><a href='../products.php'>Go to Products Page</a>";
}

$conn->close();
?>
