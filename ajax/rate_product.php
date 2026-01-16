<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth_functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please log in to rate products.']);
    exit;
}

// Get user ID
$user_id = $_SESSION['user_id'];

// Get input data
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;

// Validate input
if ($product_id <= 0 || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

// Check if product exists
$stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit;
}
$stmt->close();

// Insert or update rating
try {
    $stmt = $conn->prepare("INSERT INTO ratings (product_id, user_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating)");
    $stmt->bind_param("iii", $product_id, $user_id, $rating);
    $stmt->execute();
    $stmt->close();

    // Calculate new average rating and count
    $stmt = $conn->prepare("SELECT AVG(rating) as average_rating, COUNT(*) as rating_count FROM ratings WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'success' => true,
        'average_rating' => round($result['average_rating'], 1),
        'rating_count' => (int)$result['rating_count']
    ]);

} catch (Exception $e) {
    // Log error if needed: error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while submitting your rating.']);
}

$conn->close();
?>