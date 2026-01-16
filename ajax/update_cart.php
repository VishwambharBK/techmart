<?php
require_once '../includes/functions.php';
require_once '../config/db.php';

header('Content-Type: application/json');

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['product_id']) || !isset($data['quantity'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
    exit;
}

$product_id = intval($data['product_id']);
$quantity = intval($data['quantity']);

// Validate product exists and has enough stock
$sql = "SELECT stock FROM products WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
    exit;
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Update cart
if ($quantity > 0) {
    // Ensure quantity doesn't exceed stock
    $quantity = min($quantity, $product['stock']);
    $_SESSION['cart'][$product_id] = $quantity;
} else {
    // Remove item if quantity is 0
    unset($_SESSION['cart'][$product_id]);
}

echo json_encode([
    'success' => true,
    'cart_count' => count($_SESSION['cart']),
    'message' => 'Cart updated successfully'
]);
