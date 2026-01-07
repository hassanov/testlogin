<?php
// Create categories table
include 'db_connection.php';

$sql = "CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'fa-tag',
    color VARCHAR(20) DEFAULT 'primary',
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "Categories table created successfully!<br>";
    
    // Insert default categories
    $default_categories = array(
        array('Electronics', 'fa-laptop', 'primary', 'Electronic devices and gadgets'),
        array('Clothing', 'fa-shopping-bag', 'success', 'Apparel and fashion items'),
        array('Food', 'fa-cutlery', 'warning', 'Food and beverages'),
        array('Books', 'fa-book', 'info', 'Books and publications'),
        array('Toys', 'fa-gamepad', 'danger', 'Toys and games'),
        array('Furniture', 'fa-home', 'secondary', 'Home and office furniture'),
        array('Other', 'fa-ellipsis-h', 'dark', 'Miscellaneous items')
    );
    
    $stmt = $conn->prepare("INSERT IGNORE INTO categories (name, icon, color, description) VALUES (?, ?, ?, ?)");
    foreach ($default_categories as $cat) {
        $stmt->bind_param('ssss', $cat[0], $cat[1], $cat[2], $cat[3]);
        $stmt->execute();
    }
    $stmt->close();
    
    echo "Default categories inserted!<br>";
    echo "<br><a href='../products.php'>Go to Products Page</a>";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?>
