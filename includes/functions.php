<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

/**
 * Get all products
 */
function getProducts($limit = 12, $offset = 0, $category_id = null) {
    global $conn;
    
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id";
    
    if ($category_id) {
        $sql .= " WHERE p.category_id = ?";
    }
    
    $sql .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    
    if ($category_id) {
        $stmt->bind_param("iii", $category_id, $limit, $offset);
    } else {
        $stmt->bind_param("ii", $limit, $offset);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    return $products;
}

/**
 * Get product by ID
 */
function getProduct($id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Get all categories
 */
function getCategories() {
    global $conn;
    
    $result = $conn->query("SELECT * FROM categories ORDER BY name");
    
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    
    return $categories;
}

/**
 * Format price with Indian Rupee symbol
 */
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Get user by ID
 */
function getUser($id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Create new order
 */
function createOrder($user_id, $items, $total_amount) {
    global $conn;
    
    try {
        $conn->begin_transaction();
        
        // Create order
        $stmt = $conn->prepare("
            INSERT INTO orders (user_id, total_amount, status, created_at) 
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->bind_param("id", $user_id, $total_amount);
        $stmt->execute();
        
        $order_id = $conn->insert_id;
        
        // Add order items
        $stmt = $conn->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price) 
            VALUES (?, ?, ?, ?)
        ");
        
        // Update product stock
        $update_stock = $conn->prepare("
            UPDATE products 
            SET stock = stock - ? 
            WHERE id = ? AND stock >= ?
        ");
        
        foreach ($items as $item) {
            // Add order item
            $stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
            $stmt->execute();
            
            // Update stock
            $update_stock->bind_param("iii", $item['quantity'], $item['id'], $item['quantity']);
            $result = $update_stock->execute();
            
            if ($update_stock->affected_rows === 0) {
                throw new Exception("Not enough stock for product ID: " . $item['id']);
            }
        }
        
        $conn->commit();
        return $order_id;
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Get order by ID
 */
function getOrder($order_id, $user_id = null) {
    global $conn;
    
    $sql = "
        SELECT o.*, u.username, u.email,
               oi.product_id, oi.quantity, oi.price,
               p.name as product_name, p.image_url
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.id = ?
    ";
    
    $params = [$order_id];
    $types = "i";
    
    if ($user_id !== null) {
        $sql .= " AND o.user_id = ?";
        $params[] = $user_id;
        $types .= "i";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return null;
    }
    
    $order = null;
    $items = [];
    
    while ($row = $result->fetch_assoc()) {
        if ($order === null) {
            $order = [
                'id' => $row['id'],
                'user_id' => $row['user_id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'total_amount' => $row['total_amount'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'items' => []
            ];
        }
        
        $order['items'][] = [
            'product_id' => $row['product_id'],
            'name' => $row['product_name'],
            'quantity' => $row['quantity'],
            'price' => $row['price'],
            'image_url' => !empty($row['image_url']) ? $row['image_url'] : 'assets/images/products/default.jpg'
        ];
    }
    
    return $order;
}

/**
 * Get user orders
 */
function getUserOrders($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT * FROM orders 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    $orders = [];
    
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    return $orders;
}

/**
 * Update order status
 */
function updateOrderStatus($order_id, $status) {
    global $conn;
    
    $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    
    if (!in_array($status, $valid_statuses)) {
        throw new Exception('Invalid order status');
    }
    
    $stmt = $conn->prepare("
        UPDATE orders 
        SET status = ? 
        WHERE id = ?
    ");
    
    $stmt->bind_param("si", $status, $order_id);
    return $stmt->execute();
}
?>
