<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Ensure user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get order details
$stmt = $conn->prepare("
    SELECT o.*, u.username, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->bind_param("ii", $order_id, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: index.php');
    exit;
}

// Get order items
$stmt = $conn->prepare("
    SELECT oi.*, p.name, p.image_url 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-3xl mx-auto">
                <!-- Success Message -->
                <div class="bg-green-50 rounded-lg p-6 mb-8 text-center">
                    <i class="fas fa-check-circle text-green-500 text-5xl mb-4"></i>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Order Confirmed!</h1>
                    <p class="text-lg text-gray-600">Thank you for shopping with TechMart</p>
                </div>

                <!-- Order Details -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800 mb-2">Order #<?php echo $order_id; ?></h2>
                            <p class="text-gray-600">
                                Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600 mb-1">Order Status</p>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="divide-y">
                        <?php while ($item = $items->fetch_assoc()): ?>
                            <div class="py-4 flex items-center">
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     class="w-16 h-16 object-cover rounded">
                                <div class="ml-4 flex-1">
                                    <h3 class="text-sm font-medium text-gray-800">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </h3>
                                    <p class="text-sm text-gray-600">
                                        ₹<?php echo number_format($item['price'], 2); ?> × <?php echo $item['quantity']; ?>
                                    </p>
                                </div>
                                <span class="text-sm font-medium text-gray-800">
                                    ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <!-- Order Summary -->
                    <div class="border-t mt-6 pt-6">
                        <div class="space-y-2">
                            <?php if ($order['coupon_code']): ?>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Coupon Code</span>
                                <span class="font-medium text-blue-600"><?php echo htmlspecialchars($order['coupon_code']); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Subtotal</span>
                                <span class="font-medium text-gray-800">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <?php if ($order['coupon_discount'] > 0): ?>
                            <div class="flex justify-between text-sm text-green-600">
                                <span>Coupon Discount</span>
                                <span>-₹<?php echo number_format($order['coupon_discount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Shipping</span>
                                <span class="font-medium text-gray-800">Free</span>
                            </div>
                            <?php
                            $final_amount = $order['total_amount'] - $order['coupon_discount'];
                            ?>
                            <div class="flex justify-between items-center pt-4 border-t">
                                <span class="text-base font-medium text-gray-800">Total</span>
                                <?php if ($order['coupon_discount'] > 0): ?>
                                    <div class="text-right">
                                        <span class="text-sm text-gray-500 line-through block">
                                            ₹<?php echo number_format($order['total_amount'], 2); ?>
                                        </span>
                                        <span class="text-xl font-bold text-green-600">
                                            ₹<?php echo number_format($final_amount, 2); ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xl font-bold text-gray-800">
                                        ₹<?php echo number_format($final_amount, 2); ?>
                                    </span>
                                <?php endif; ?>
                            </div>                        </div>
                </div>

                <!-- Next Steps -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">What's Next?</h2>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <i class="fas fa-envelope text-blue-600 mt-1"></i>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-800">Order Confirmation Email</h3>
                                <p class="text-sm text-gray-600">
                                    We've sent a confirmation email to <?php echo htmlspecialchars($order['email']); ?>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-box text-blue-600 mt-1"></i>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-800">Track Your Order</h3>
                                <p class="text-sm text-gray-600">
                                    You can track your order status in your 
                                    <a href="profile.php" class="text-blue-600 hover:text-blue-700">account dashboard</a>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-headset text-blue-600 mt-1"></i>
                            <div class="ml-4">
                                <h3 class="text-sm font-medium text-gray-800">Need Help?</h3>
                                <p class="text-sm text-gray-600">
                                    Contact our support team at support@techmart.com
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Continue Shopping -->
                <div class="text-center mt-8">
                    <a href="index.php" class="inline-flex items-center text-blue-600 hover:text-blue-700">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
