<?php
// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

/**
 * Add item to cart
 */
function addToCart($product_id, $quantity = 1) {
    global $conn;
    
    // Validate product exists and has stock
    $stmt = $conn->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    // If item already exists in cart, keep current quantity, otherwise set to 1
    $new_quantity = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 1;
    
    if ($new_quantity > $product['stock']) {
        return ['success' => false, 'message' => 'Not enough stock available'];
    }
    
    // Add or update cart
    $_SESSION['cart'][$product_id] = $new_quantity;
    
    return [
        'success' => true, 
        'message' => 'Product added to cart',
        'item' => [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $new_quantity
        ]
    ];
}

/**
 * Update cart item quantity
 */
function updateCartItem($product_id, $quantity) {
    global $conn;
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
        return ['success' => true, 'message' => 'Item removed from cart'];
    }
    
    // Validate stock
    $stmt = $conn->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    
    if (!$product) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    if ($quantity > $product['stock']) {
        return ['success' => false, 'message' => 'Not enough stock available'];
    }
    
    $_SESSION['cart'][$product_id] = $quantity;
    
    return [
        'success' => true, 
        'message' => 'Cart updated',
        'item' => [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity
        ]
    ];
}

/**
 * Get cart items with product details
 */
function getCartItems() {
    global $conn;
    
    $items = [];
    $total = 0;
    $count = 0;
    
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $product_ids = array_keys($_SESSION['cart']);
        if (!empty($product_ids)) {
            $ids_string = str_repeat('?,', count($product_ids) - 1) . '?';
            
            $stmt = $conn->prepare("SELECT id, name, price, image_url, stock FROM products WHERE id IN ($ids_string)");
            $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($product = $result->fetch_assoc()) {
                $quantity = $_SESSION['cart'][$product['id']];
                
                // Ensure quantity doesn't exceed stock
                if ($quantity > $product['stock']) {
                    $quantity = $product['stock'];
                    $_SESSION['cart'][$product['id']] = $quantity;
                }
                
                $subtotal = $product['price'] * $quantity;
                
                $items[] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image_url' => $product['image_url'],
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'stock' => $product['stock']
                ];
                
                $total += $subtotal;
                $count += $quantity;
            }
        }
    }
    
    return [
        'items' => $items,
        'total' => $total,
        'count' => $count
    ];
}

/**
 * Clear the cart
 */
function clearCart() {
    $_SESSION['cart'] = array();
    return ['success' => true, 'message' => 'Cart cleared'];
}
?>
