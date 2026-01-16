<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/cart_functions.php';

// Ensure request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get action and validate parameters
    $action = $_POST['action'] ?? '';
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    // Validate quantity
    if ($quantity < 0) {
        throw new Exception('Invalid quantity');
    }

    $response = [];

    switch ($action) {
        case 'add':
            if ($product_id <= 0) {
                throw new Exception('Invalid product');
            }
            $result = addToCart($product_id, $quantity);
            if ($result['success']) {
                $cart = getCartItems();
                $response = [
                    'success' => true,
                    'message' => $result['message'],
                    'cart' => $cart,
                    'item' => $result['item']
                ];
            } else {
                $response = $result;
            }
            break;

        case 'update':
            if ($product_id <= 0) {
                throw new Exception('Invalid product');
            }
            $result = updateCartItem($product_id, $quantity);
            if ($result['success']) {
                $cart = getCartItems();
                $response = [
                    'success' => true,
                    'message' => $result['message'],
                    'cart' => $cart,
                    'item' => $result['item']
                ];
            } else {
                $response = $result;
            }
            break;

        case 'get':
            $cart = getCartItems();
            $response = [
                'success' => true,
                'cart' => $cart
            ];
            break;

        case 'clear':
            $result = clearCart();
            $response = [
                'success' => true,
                'message' => 'Cart cleared',
                'cart' => ['items' => [], 'total' => 0, 'count' => 0]
            ];
            break;

        default:
            throw new Exception('Invalid action');
    }

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
