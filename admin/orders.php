<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// Check admin authentication
check_admin_login();

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'update_status':
            $order_id = $_POST['order_id'];
            $status = $_POST['status'];
            
            if (!empty($order_id) && !empty($status)) {
                if ($status === 'delivered') {
                    // Set the delivery date to the current date
                    $delivery_date = date('Y-m-d H:i:s');
                    $sql = "UPDATE orders SET status = ?, delivered_at = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssi", $status, $delivery_date, $order_id);
                } else {
                    $sql = "UPDATE orders SET status = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $status, $order_id);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['success_msg'] = "Order status updated successfully!";
                    // If status is 'shipped', redirect to generate invoice
                    if ($status === 'shipped') {
                        header('Location: generate_invoice.php?order_id=' . $order_id . '&action=generate');
                        exit();
                    }
                } else {
                    $_SESSION['error_msg'] = "Failed to update order status.";
                }
            }
            // Redirect back to orders page if not generating invoice
            header('Location: orders.php');
            exit();
            break;
            
        case 'process_return':
            $order_id = $_POST['order_id'];
            $decision = $_POST['decision'];
            if (!empty($order_id) && in_array($decision, ['approve', 'reject'])) {
                $new_status = $decision === 'approve' ? 'return_approved' : 'delivered';
                $sql = "UPDATE orders SET status = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $new_status, $order_id);
                if ($stmt->execute()) {
                    $_SESSION['success_msg'] = $decision === 'approve' ? "Return approved successfully!" : "Return rejected.";
                    
                    // Notify user about the return decision
                    $notification_message = $decision === 'approve' ? "Your return has been approved." : "Your return request was not approved. The order status is now 'Delivered'.";
                    sendNotificationToUser($order_id, $notification_message);
                } else {
                    $_SESSION['error_msg'] = "Failed to process return request.";
                }
            }
            header('Location: orders.php');
            exit();
            break;
            
        case 'delete':
            $order_id = $_POST['order_id'];
            
            // First delete order items
            $sql = "DELETE FROM order_items WHERE order_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            
            // Then delete the order
            $sql = "DELETE FROM orders WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $order_id);
            
            if ($stmt->execute()) {
                $_SESSION['success_msg'] = "Order deleted successfully!";
            } else {
                $_SESSION['error_msg'] = "Failed to delete order.";
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    header('Location: orders.php');
    exit();
}

// Get all orders with user information
$orders = $conn->query("
    SELECT o.*, u.username, u.email,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");

// Status options from MEMORIES
$status_options = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'return_requested', 'return_approved', 'return_rejected'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart Admin - Orders</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- Include admin sidebar -->
        <?php include 'includes/admin_sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <h1 class="text-2xl font-bold text-gray-800 mb-6">Manage Orders</h1>

                <?php if (isset($_SESSION['success_msg'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                        <?php 
                        echo $_SESSION['success_msg'];
                        unset($_SESSION['success_msg']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_msg'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                        <?php 
                        echo $_SESSION['error_msg'];
                        unset($_SESSION['error_msg']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <!-- Orders Table -->
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while($order = $orders->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        #<?php echo $order['id']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($order['username']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($order['email']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo $order['item_count']; ?> items
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        $<?php echo number_format($order['total_amount'], 2); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($order['status'] === 'return_requested'): ?>
                                            <span class="bg-yellow-100 text-yellow-800 text-sm rounded-full px-2 py-1">Return Requested</span>
                                        <?php else: ?>
                                            <form method="POST" class="inline-flex items-center" 
                                                      onsubmit="return confirm('Are you sure you want to update this order\'s status?');">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <select name="status" onchange="this.form.submit()"
                                                            class="text-sm rounded-full px-2 py-1 border-0 focus:ring-2 focus:ring-offset-2 focus:ring-blue-500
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
                                                                       case 'return_approved':
                                                                           echo 'bg-green-100 text-green-800';
                                                                           break;
                                                                       case 'return_rejected':
                                                                           echo 'bg-red-100 text-red-800';
                                                                           break;
                                                                       default:
                                                                           echo 'bg-gray-100 text-gray-800';
                                                                   }
                                                                   ?>">
                                                        <?php foreach($status_options as $status): ?>
                                                            <?php if ($status !== 'return_requested'): // Exclude 'return_requested' ?>
                                                                <option value="<?php echo $status; ?>" 
                                                                        <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                                                    <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                                                </option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button onclick="viewOrderDetails(<?php echo $order['id']; ?>)"
                                                class="text-blue-600 hover:text-blue-900 mr-3">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <button onclick="deleteOrder(<?php echo $order['id']; ?>)"
                                                class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                        <?php if ($order['status'] === 'shipped' || $order['status'] === 'delivered'): ?>
                                            <a href="generate_invoice.php?order_id=<?php echo $order['id']; ?>&action=download"
                                               target="_blank"
                                               class="text-green-600 hover:text-green-900 ml-3">
                                                <i class="fas fa-file-pdf"></i> Invoice
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($order['status'] === 'return_requested'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="process_return">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" name="decision" value="approve" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700 transition mr-2">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                                <button type="submit" name="decision" value="reject" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div id="orderModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Order Details</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="orderDetails" class="mt-2">
                <!-- Order details will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        function viewOrderDetails(orderId) {
            const modal = document.getElementById('orderModal');
            const detailsContainer = document.getElementById('orderDetails');
            
            // Show loading state
            detailsContainer.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            modal.classList.remove('hidden');
            
            // Fetch order details
            fetch(`get_order_details.php?id=${orderId}`)
                .then(response => response.text())
                .then(html => {
                    detailsContainer.innerHTML = html;
                })
                .catch(error => {
                    detailsContainer.innerHTML = `
                        <div class="text-center py-4 text-red-600">
                            <i class="fas fa-exclamation-circle"></i> 
                            Failed to load order details
                        </div>`;
                });
        }
        
        function closeModal() {
            document.getElementById('orderModal').classList.add('hidden');
        }
        
        function deleteOrder(orderId) {
            if (confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="order_id" value="${orderId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target === modal) {
                modal.classList.add('hidden');
            }
        }
    </script>
</body>
</html>
