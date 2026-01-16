<?php
require_once 'includes/functions.php';
require_once 'config/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get order details
$order_sql = "SELECT o.*, u.username, u.email 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: profile.php');
    exit();
}

// Get order items
$items_sql = "SELECT oi.*, p.name, p.image_url, p.mrp, p.discounted_price 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();

// Get order status history (if implemented)
$status_history = [
    ['status' => 'pending', 'date' => $order['created_at'], 'completed' => true],
    ['status' => 'processing', 'date' => null, 'completed' => $order['status'] != 'pending'],
    ['status' => 'shipped', 'date' => null, 'completed' => in_array($order['status'], ['shipped', 'delivered'])],
    ['status' => 'delivered', 'date' => null, 'completed' => $order['status'] == 'delivered']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order_id; ?> - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <!-- Back Button -->
            <a href="profile.php" class="inline-flex items-center text-blue-600 hover:text-blue-700 mb-6">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Profile
            </a>

            <!-- Order Header -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800 mb-2">Order #<?php echo $order_id; ?></h1>
                        <p class="text-gray-600">Placed on <?php echo date('F d, Y', strtotime($order['created_at'])); ?></p>

                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                               <?php
                               switch($order['status']) {
                                   case 'pending':
                                       echo 'bg-yellow-100 text-yellow-800';
                                       break;
                                   case 'processing':
                                       echo 'bg-blue-100 text-blue-800';
                                       break;
                                   case 'shipped':
                                       echo 'bg-purple-100 text-purple-800';
                                       break;
                                   case 'delivered':
                                       echo 'bg-green-100 text-green-800';
                                       break;
                                   case 'cancelled':
                                       echo 'bg-red-100 text-red-800';
                                       break;
                               }
                               ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </div>

                <!-- Order Progress -->
                <?php if ($order['status'] !== 'cancelled'): ?>
                    <div class="relative">
                        <div class="overflow-hidden h-2 mb-4 text-xs flex rounded bg-gray-200">
                            <?php
                            $progress = match($order['status']) {
                                'pending' => 25,
                                'processing' => 50,
                                'shipped' => 75,
                                'delivered' => 100,
                                default => 0
                            };
                            ?>
                            <div style="width:<?php echo $progress; ?>%" 
                                 class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-600">
                            </div>
                        </div>
                        <div class="flex justify-between">
                            <?php foreach($status_history as $status): ?>
                                <div class="text-center">
                                    <div class="w-6 h-6 mx-auto <?php echo $status['completed'] ? 'bg-blue-600' : 'bg-gray-200'; ?> rounded-full text-lg text-white flex items-center">
                                        <span class="text-white w-full text-center">
                                            <i class="fas fa-check text-xs"></i>
                                        </span>
                                    </div>
                                    <div class="text-xs mt-1 <?php echo $status['completed'] ? 'text-blue-600' : 'text-gray-400'; ?>">
                                        <?php echo ucfirst($status['status']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Order Details -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Order Items -->
                <div class="md:col-span-2">
                    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                        <div class="p-6">
                            <h2 class="text-lg font-semibold text-gray-800 mb-4">Order Items</h2>
                            <div class="divide-y">
                                <?php while($item = $items->fetch_assoc()): ?>
                                    <div class="py-4 flex items-center">
                                        <img src="<?php echo htmlspecialchars(!empty($item['image_url']) ? $item['image_url'] : 'assets/images/products/default.jpg'); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                                             class="w-16 h-16 object-cover rounded">
                                        <div class="ml-4 flex-1">
                                            <h3 class="text-sm font-medium text-gray-800">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </h3>
                                            <p class="text-sm text-gray-600">
                                                Quantity: <?php echo $item['quantity']; ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <?php if ($item['mrp'] > $item['discounted_price']): ?>
                                                <p class="text-sm">
                                                    <span class="line-through text-gray-400">$<?php echo number_format($item['mrp'], 2); ?></span>
                                                    <span class="text-green-600">$<?php echo number_format($item['discounted_price'], 2); ?></span>
                                                </p>
                                            <?php else: ?>
                                                <p class="text-sm font-medium text-gray-800">
                                                    $<?php echo number_format($item['mrp'], 2); ?>
                                                </p>
                                            <?php endif; ?>
                                            <p class="text-xs text-gray-500">
                                                per unit
                                            </p>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-6 py-4">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Subtotal</span>
                                <span class="text-gray-800">$<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="flex justify-between text-sm mt-2">
                                <span class="text-gray-600">Shipping</span>
                                <span class="text-gray-800">Free</span>
                            </div>
                            <div class="flex justify-between text-base font-medium mt-4 pt-4 border-t">
                                <span class="text-gray-900">Total</span>
                                <span class="text-gray-900">$<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Info -->
                <div class="md:col-span-1">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Customer Information</h2>
                        <div class="space-y-4">
                            <div>
                                <h3 class="text-sm font-medium text-gray-600">Name</h3>
                                <p class="mt-1"><?php echo htmlspecialchars($order['username']); ?></p>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-600">Email</h3>
                                <p class="mt-1"><?php echo htmlspecialchars($order['email']); ?></p>
                            </div>
                            <?php if ($order['status'] !== 'delivered' && $order['status'] !== 'cancelled'): ?>
                                <div class="pt-4 border-t">
                                    <h3 class="text-sm font-medium text-gray-800 mb-2">Need Help?</h3>
                                    <a href="contact.php" class="text-blue-600 hover:text-blue-700 text-sm">
                                        Contact Support
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
