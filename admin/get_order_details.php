<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// Check admin authentication
check_admin_login();

if (!isset($_GET['id'])) {
    echo '<div class="text-red-600 p-4">Order ID not provided</div>';
    exit;
}

$order_id = intval($_GET['id']);

// Get order details with user information
$sql = "SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo '<div class="text-red-600 p-4">Order not found</div>';
    exit;
}

// Get order items with product details
$sql = "SELECT oi.*, p.name as product_name, p.image_url 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();
?>

<div class="space-y-6">
    <!-- Order Summary -->
    <div class="bg-gray-50 p-4 rounded-lg">
        <div class="grid grid-cols-2 gap-4">
            <div>
                <h4 class="text-sm font-medium text-gray-500">Order Number</h4>
                <p class="text-lg font-semibold">#<?php echo $order['id']; ?></p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-gray-500">Order Date</h4>
                <p class="text-lg"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-gray-500">Status</h4>
                <p class="text-lg capitalize"><?php echo $order['status']; ?></p>
            </div>
            <div>
                <h4 class="text-sm font-medium text-gray-500">Total Amount</h4>
                <p class="text-lg font-semibold">$<?php echo number_format($order['total_amount'], 2); ?></p>
            </div>
            <?php if ($order['coupon_code']): ?>
            <div>
                <h4 class="text-sm font-medium text-gray-500">Coupon Applied</h4>
                <p class="text-lg"><?php echo htmlspecialchars($order['coupon_code']); ?></p>
                <p class="text-sm text-green-600">-$<?php echo number_format($order['coupon_discount'], 2); ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Customer Information -->
    <div>
        <h3 class="text-lg font-medium text-gray-900 mb-2">Customer Information</h3>
        <div class="bg-white p-4 rounded-lg shadow-sm space-y-2">
            <p class="text-gray-600">
                <span class="font-medium">Username:</span> <?php echo htmlspecialchars($order['username']); ?>
            </p>
            <p class="text-gray-600">
                <span class="font-medium">Email:</span> <?php echo htmlspecialchars($order['email']); ?>
            </p>
            <?php
            $shipping_address = json_decode($order['shipping_address'], true);
            if ($shipping_address): ?>
                <div class="border-t pt-2 mt-2">
                    <h4 class="text-sm font-medium text-gray-900 mb-2">Shipping Address</h4>
                    <p class="text-gray-600"><?php echo htmlspecialchars($shipping_address['name'] ?? ''); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($shipping_address['address'] ?? ''); ?></p>
                    <p class="text-gray-600">
                        <?php echo htmlspecialchars($shipping_address['city'] ?? ''); ?>
                        <?php echo !empty($shipping_address['pincode']) ? ' - ' . htmlspecialchars($shipping_address['pincode']) : ''; ?>
                    </p>
                    <?php if (!empty($shipping_address['phone'])): ?>
                        <p class="text-gray-600 mt-1">
                            <span class="font-medium">Phone:</span> <?php echo htmlspecialchars($shipping_address['phone']); ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['email'])): ?>
                        <p class="text-gray-600">
                            <span class="font-medium">Email:</span> <?php echo htmlspecialchars($shipping_address['email']); ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Items -->
    <div>
        <h3 class="text-lg font-medium text-gray-900 mb-2">Order Items</h3>
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php while($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <img src="<?php echo htmlspecialchars(!empty($item['image_url']) ? '../' . $item['image_url'] : '../assets/images/products/default.jpg'); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                             class="w-12 h-12 object-cover rounded">
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($item['product_name']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                $<?php echo number_format($item['price'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo $item['quantity']; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900 font-medium">
                                $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="px-6 py-4 text-right text-sm font-medium text-gray-900">
                            Total:
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900 font-medium">
                            $<?php echo number_format($order['total_amount'], 2); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
