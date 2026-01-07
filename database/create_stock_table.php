<?php
// Create stock table
include 'db_connection.php';

$sql = "CREATE TABLE IF NOT EXISTS stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    qty INT NOT NULL DEFAULT 0,
    location VARCHAR(255) DEFAULT 'Main Warehouse',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Stock table created successfully!<br>";
    
    // Insert sample stock data for existing products
    $products_result = $conn->query("SELECT id FROM products LIMIT 5");
    if ($products_result && $products_result->num_rows > 0) {
        $locations = ['Main Warehouse', 'Storage A', 'Storage B', 'Warehouse 2'];
        while ($product = $products_result->fetch_assoc()) {
            $product_id = $product['id'];
            $qty = rand(10, 100);
            $location = $locations[array_rand($locations)];
            
            $insert_sql = "INSERT INTO stock (product_id, qty, location) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($insert_sql);
            $stmt->bind_param('iis', $product_id, $qty, $location);
            $stmt->execute();
            $stmt->close();
        }
        echo "Sample stock data inserted successfully!<br>";
    }
    
    echo "<br><a href='../stock.php'>Go to Stock Page</a>";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
