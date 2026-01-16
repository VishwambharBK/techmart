<?php
require_once '../config/database.php';

// Add sample categories
$categories = [
    ['name' => 'Mobile Phones', 'description' => 'Smartphones and mobile devices'],
    ['name' => 'Laptops', 'description' => 'Notebooks and laptops'],
    ['name' => 'TVs', 'description' => 'Smart TVs and displays'],
    ['name' => 'Speakers', 'description' => 'Audio speakers and sound systems'],
    ['name' => 'Smart Watches', 'description' => 'Wearable smart devices']
];

foreach ($categories as $category) {
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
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
    ],
    [
        'category' => 'TVs',
        'name' => 'LG C1 65" OLED',
        'description' => '65-inch 4K OLED display, α9 Gen4 AI Processor, Perfect Black',
        'price' => 229900.00,
        'stock' => 3,
        'image_url' => 'assets/images/products/lgc1.jpg'
    ],
    [
        'category' => 'TVs',
        'name' => 'Samsung QN90A Neo QLED',
        'description' => '65-inch Neo QLED 4K, Quantum Matrix Technology, Object Tracking Sound+',
        'price' => 209900.00,
        'stock' => 4,
        'image_url' => 'assets/images/products/samsungneo.jpg'
    ],
    [
        'category' => 'Speakers',
        'name' => 'Sony HT-A7000',
        'description' => '7.1.2ch Dolby Atmos Soundbar, 360 Spatial Sound Mapping',
        'price' => 109900.00,
        'stock' => 6,
        'image_url' => 'assets/images/products/sonya7000.jpg'
    ],
    [
        'category' => 'Speakers',
        'name' => 'Bose SoundLink Revolve+',
        'description' => '360° Bluetooth speaker, Water-resistant, 17-hour battery life',
        'price' => 24900.00,
        'stock' => 12,
        'image_url' => 'assets/images/products/boselink.jpg'
    ],
    [
        'category' => 'Smart Watches',
        'name' => 'Apple Watch Series 7',
        'description' => 'Always-On Retina display, Blood oxygen sensor, ECG app',
        'price' => 41900.00,
        'stock' => 20,
        'image_url' => 'assets/images/products/applewatch.jpg'
    ],
    [
        'category' => 'Smart Watches',
        'name' => 'Samsung Galaxy Watch 4',
        'description' => 'Bioelectrical Impedance Analysis, Advanced Sleep Coaching',
        'price' => 26999.00,
        'stock' => 15,
        'image_url' => 'assets/images/products/galaxywatch.jpg'
    ]
];

// Create products directory if it doesn't exist
if (!file_exists('../assets/images/products')) {
    mkdir('../assets/images/products', 0777, true);
}

// Add products
foreach ($products as $product) {
    // Get category ID
    $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt->bind_param("s", $product['category']);
    $stmt->execute();
    $category_id = $stmt->get_result()->fetch_assoc()['id'];
    
    // Add product
    $stmt = $conn->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdis", $category_id, $product['name'], $product['description'], $product['price'], $product['stock'], $product['image_url']);
    $stmt->execute();
}

echo "Sample data added successfully!";
?>
