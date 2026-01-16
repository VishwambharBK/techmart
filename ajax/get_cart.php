<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items = [];
$total = 0;

foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $sql = "SELECT id, name, price, image_url, stock FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if ($product) {
        // Ensure quantity doesn't exceed stock
        $quantity = min($quantity, $product['stock']);
        
        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'image_url' => $product['image_url'],
            'subtotal' => $product['price'] * $quantity
        ];
        
        $total += $product['price'] * $quantity;
    }
}

echo json_encode([
    'success' => true,
    'items' => $cart_items,
    'total' => $total,
    'cart_count' => count($_SESSION['cart'])
]);
