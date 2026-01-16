<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../config/razorpay.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validate required payment data
if (!isset($data['razorpay_payment_id']) || !isset($data['razorpay_order_id']) || !isset($data['razorpay_signature'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payment data']);
    exit;
}

try {
    // Verify payment signature
    $attributes = array(
        'razorpay_order_id' => $data['razorpay_order_id'],
        'razorpay_payment_id' => $data['razorpay_payment_id'],
        'razorpay_signature' => $data['razorpay_signature']
    );
    
    $signature = hash_hmac('sha256', $data['razorpay_order_id'] . '|' . $data['razorpay_payment_id'], RAZORPAY_KEY_SECRET);
    
    if ($signature !== $data['razorpay_signature']) {
        throw new Exception('Invalid payment signature');
    }
    
    // Verify payment signature
    $attributes = [
        'razorpay_order_id' => $data['razorpay_order_id'],
        'razorpay_payment_id' => $data['razorpay_payment_id'],
        'razorpay_signature' => $data['razorpay_signature']
    ];
    
    $api->utility->verifyPaymentSignature($attributes);

    // Update order status in database
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("UPDATE orders SET status = 'confirmed', payment_id = ?, payment_status = 'completed' WHERE user_id = ? AND status = 'awaiting_payment' ORDER BY id DESC LIMIT 1");
        $stmt->bind_param('si', $data['razorpay_payment_id'], $_SESSION['user_id']);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Payment verified successfully']);
        } else {
            throw new Exception('Order not found or already processed');
        }
    } catch (Exception $e) {
        $conn->rollback();
        throw new Exception('Failed to update order status: ' . $e->getMessage());
    }
} catch (Razorpay\Api\Errors\SignatureVerificationError $e) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payment signature']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
