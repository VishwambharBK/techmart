<?php
require_once 'includes/functions.php';
require_once 'config/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get order ID from URL
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    $_SESSION['error_msg'] = "Invalid order ID.";
    header('Location: profile.php');
    exit();
}
$order_id = (int)$_GET['order_id'];

// Fetch the specific order details for the user
$order_sql = "SELECT o.*, oi.id as item_id, oi.product_id, oi.quantity, oi.price, p.name as product_name, p.image_url 
              FROM orders o 
              JOIN order_items oi ON o.id = oi.order_id
              JOIN products p ON oi.product_id = p.id
              WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$order_items = [];
$order_details = null;
while ($row = $result->fetch_assoc()) {
    if ($order_details === null) {
        $order_details = [
            'id' => $row['id'],
            'total_amount' => $row['total_amount'],
            'status' => $row['status'],
            'created_at' => $row['created_at']
        ];
    }
    $order_items[] = $row;
}

// Check if order exists and belongs to the user
if ($order_details === null) {
    $_SESSION['error_msg'] = "Order not found or you do not have permission to view it.";
    header('Location: profile.php');
    exit();
}

// Check if the order is eligible for return (delivered within 7 days)
$order_date = new DateTime($order_details['created_at']);
$now = new DateTime();
$interval = $now->diff($order_date);
$days_passed = $interval->days;

// Use the return policy defined in returns.php (7 days)
$return_window_days = 7; 

if ($order_details['status'] !== 'delivered' || $days_passed > $return_window_days) {
    $_SESSION['error_msg'] = "This order is not eligible for return. Returns are allowed within {$return_window_days} days of delivery.";
    header('Location: profile.php');
    exit();
}

// Handle return request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_return'])) {
    // Update order status to 'return_requested'
    $update_sql = "UPDATE orders SET status = 'return_requested' WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);

    if (!$update_stmt) {
        error_log("Prepare failed: (" . $conn->errno . ") " . $conn->error);
        $_SESSION['error_msg'] = "An unexpected error occurred while preparing the return request. Please try again later.";
        header('Location: profile.php');
        exit();
    }

    $update_stmt->bind_param("ii", $order_id, $user_id);

    if ($update_stmt->execute()) {
        $_SESSION['success_msg'] = "Return request submitted successfully for Order #{$order_id}. We will process it shortly.";
    } else {
        error_log("Execute failed: (" . $update_stmt->errno . ") " . $update_stmt->error);
        $_SESSION['error_msg'] = "Failed to submit return request. Please try again. If the problem persists, contact support.";
    }

    $update_stmt->close();
    header('Location: profile.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Order #<?php echo $order_id; ?> - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css"> <!-- Ensure your main stylesheet is linked -->
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Return Items from Order #<?php echo $order_id; ?></h1>
            
            <div class="mb-6 border-b pb-4">
                <p class="text-gray-700"><span class="font-semibold">Order Date:</span> <?php echo date('M d, Y', strtotime($order_details['created_at'])); ?></p>
                <p class="text-gray-700"><span class="font-semibold">Total Amount:</span> <?php echo formatPrice($order_details['total_amount']); ?></p>
                <p class="text-gray-700"><span class="font-semibold">Status:</span> <span class="capitalize font-medium text-green-600"><?php echo htmlspecialchars($order_details['status']); ?></span></p>
            </div>

            <h2 class="text-xl font-semibold text-gray-700 mb-4">Items in this Order:</h2>
            <div class="space-y-4 mb-6">
                <?php foreach ($order_items as $item): ?>
                    <div class="flex items-center border-b pb-4 last:border-b-0">
                        <img src="<?php echo htmlspecialchars(str_starts_with($item['image_url'], 'http') ? $item['image_url'] : $item['image_url']); ?>" 
                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                             class="w-16 h-16 object-cover rounded mr-4 border">
                        <div class="flex-grow">
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($item['product_name']); ?></p>
                            <p class="text-sm text-gray-600">Quantity: <?php echo $item['quantity']; ?></p>
                            <p class="text-sm text-gray-600">Price per item: <?php echo formatPrice($item['price']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-lg mb-6">
                <h3 class="text-md font-semibold text-blue-800 mb-2"><i class="fas fa-info-circle mr-2"></i>Return Information</h3>
                <p class="text-sm text-blue-700">You are requesting to return all items in this order. Please ensure items are in their original condition as per our <a href="returns.php" class="font-medium underline hover:text-blue-600">Return Policy</a>.</p>
                <p class="text-sm text-blue-700 mt-1">Returns are accepted within <?php echo $return_window_days; ?> days of the delivery date.</p>
            </div>

            <form action="" method="POST">
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                <div class="flex justify-end space-x-3">
                    <a href="profile.php#orders-tab" class="bg-gray-200 text-gray-700 px-6 py-2 rounded hover:bg-gray-300 transition">
                        Cancel
                    </a>
                    <button type="submit" name="confirm_return" class="bg-red-600 text-white px-6 py-2 rounded hover:bg-red-700 transition">
                        <i class="fas fa-undo-alt mr-2"></i>Confirm Return Request
                    </button>
                </div>
            </form>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>