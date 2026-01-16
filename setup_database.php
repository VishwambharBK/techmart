<?php
require_once 'config/database.php';

// Create tables
$sql = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        role ENUM('admin', 'user') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // Categories table
    "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT
    )",

    // Products table
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        image_url VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES categories(id)
    )",

    // Orders table
    "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        total_amount DECIMAL(10,2) NOT NULL,
        shipping_address JSON,
        payment_method ENUM('cod', 'online') DEFAULT 'cod',
        status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )",

    // Order items table
    "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        product_id INT,
        quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (order_id) REFERENCES orders(id),
        FOREIGN KEY (product_id) REFERENCES products(id)
    )"
];

// Execute each SQL statement
foreach ($sql as $query) {
    if (!$conn->query($query)) {
        die("Error creating tables: " . $conn->error);
    }
}

// Add default admin user
$admin_email = 'admin@techmart.com';
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$conn->query("INSERT IGNORE INTO users (username, email, password, role) VALUES ('admin', '$admin_email', '$admin_password', 'admin')");

// Add categories
$categories = [
    ['name' => 'Mobile Phones', 'description' => 'Smartphones and mobile devices'],
    ['name' => 'Laptops', 'description' => 'Notebooks and laptops'],
    ['name' => 'TVs', 'description' => 'Smart TVs and displays'],
    ['name' => 'Speakers', 'description' => 'Audio speakers and sound systems'],
    ['name' => 'Smart Watches', 'description' => 'Wearable smart devices']
];

foreach ($categories as $category) {
    $stmt = $conn->prepare("INSERT IGNORE INTO categories (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $category['name'], $category['description']);
    $stmt->execute();
}

// Sample products
$products = [
    [
        'category' => 'Mobile Phones',
        'name' => 'iPhone 13 Pro',
        'description' => '6.1-inch Super Retina XDR display, A15 Bionic chip, Pro camera system',
        'price' => 119900.00,
        'stock' => 10,
        'image_url' => 'assets/images/products/iphone13pro.jpg'
    ],
    [
        'category' => 'Mobile Phones',
        'name' => 'Samsung Galaxy S21',
        'description' => '6.2-inch Dynamic AMOLED display, Exynos 2100, Triple camera setup',
        'price' => 69999.00,
        'stock' => 15,
        'image_url' => 'assets/images/products/galaxys21.jpg'
    ],
    [
        'category' => 'Laptops',
        'name' => 'MacBook Pro 14"',
        'description' => '14-inch Liquid Retina XDR display, M1 Pro chip, Up to 17 hours battery life',
        'price' => 199900.00,
        'stock' => 5,
        'image_url' => 'assets/images/products/macbookpro.jpg'
    ],
    [
        'category' => 'Laptops',
        'name' => 'Dell XPS 13',
        'description' => '13.4-inch FHD+ display, Intel Core i7, 16GB RAM, 512GB SSD',
        'price' => 129900.00,
        'stock' => 8,
        'image_url' => 'assets/images/products/dellxps.jpg'
    ]
];

// Add products
foreach ($products as $product) {
    // Get category ID
    $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->bind_param("s", $product['category']);
    $stmt->execute();
    $result = $stmt->get_result();
    $category = $result->fetch_assoc();
    
    if ($category) {
        $stmt = $conn->prepare("INSERT IGNORE INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdis", $category['id'], $product['name'], $product['description'], $product['price'], $product['stock'], $product['image_url']);
        $stmt->execute();
    }
}

// Create product images directory
if (!file_exists('assets/images/products')) {
    mkdir('assets/images/products', 0777, true);
}

echo "Database setup completed successfully!";
?>
