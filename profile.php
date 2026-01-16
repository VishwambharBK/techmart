<?php
require_once 'includes/functions.php';
require_once 'config/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user information
$user_sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    $_SESSION['error_msg'] = "User data not found. Please try logging in again.";
    header('Location: logout.php');
    exit();
}

// Get user's orders
$orders_sql = "SELECT o.*, 
               (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count 
               FROM orders o 
               WHERE o.user_id = ? 
               ORDER BY o.created_at DESC";
$stmt = $conn->prepare($orders_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();

// Fetch assigned coupon codes for the user
$assigned_coupons = [];
$coupon_stmt = $conn->prepare("SELECT uc.coupon_code, uc.assigned_at, uc.order_id, c.discount_type, c.discount_value, c.max_discount, c.min_order_amount, c.valid_from, c.valid_to FROM user_coupons uc JOIN coupons c ON uc.coupon_code = c.code WHERE uc.user_id = ? ORDER BY uc.assigned_at DESC");
$coupon_stmt->bind_param("i", $user_id);
$coupon_stmt->execute();
$coupon_result = $coupon_stmt->get_result();
while ($row = $coupon_result->fetch_assoc()) {
    $assigned_coupons[] = $row;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'update_profile') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validate current password
        if (!empty($current_password)) {
            if (!password_verify($current_password, $user['password'])) {
                $_SESSION['error_msg'] = "Current password is incorrect";
            } elseif ($new_password !== $confirm_password) {
                $_SESSION['error_msg'] = "New passwords do not match";
            } else {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $username, $email, $hashed_password, $user_id);
            }
        } else {
            // Update without password
            $sql = "UPDATE users SET username = ?, email = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $username, $email, $user_id);
        }
        
        if (!isset($_SESSION['error_msg']) && $stmt->execute()) {
            $_SESSION['success_msg'] = "Profile updated successfully";
            $_SESSION['username'] = $username;
        } elseif (!isset($_SESSION['error_msg'])) {
            $_SESSION['error_msg'] = "Failed to update profile";
        }
        
        header('Location: profile.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-4xl mx-auto">
                <!-- Profile Header -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                    <div class="flex items-center">
                        <div class="w-20 h-20 rounded-full bg-blue-600 flex items-center justify-center text-white text-2xl font-bold">
                            <?php echo $user ? strtoupper(substr($user['username'], 0, 2)) : '??'; ?>
                        </div>
                        <div class="ml-6">
                            <h1 class="text-2xl font-bold text-gray-800"><?php echo $user ? htmlspecialchars($user['username']) : 'Unknown User'; ?></h1>
                            <p class="text-gray-600">Member since <?php echo $user && $user['created_at'] ? date('F Y', strtotime($user['created_at'])) : 'Unknown'; ?></p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="mb-6">
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8">
                            <button onclick="showTab('profile')" 
                                    class="tab-button border-b-2 border-blue-600 py-4 px-1 text-sm font-medium text-blue-600">
                                Profile Settings
                            </button>
                            <button onclick="showTab('orders')"
                                    class="tab-button border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                Order History
                            </button>
                            <button onclick="showTab('coupons')"
                                    class="tab-button border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                Coupon Codes
                            </button>
                        </nav>
                    </div>
                </div>

                <?php if (isset($_SESSION['success_msg'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                        <?php 
                        echo $_SESSION['success_msg'];
                        unset($_SESSION['success_msg']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_msg'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                        <?php 
                        echo $_SESSION['error_msg'];
                        unset($_SESSION['error_msg']);
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Settings Tab -->
                <div id="profile-tab" class="tab-content">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-6">Update Profile</h2>
                        <form action="" method="POST" class="space-y-6">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required
                                       class="w-full px-4 py-2 rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                       class="w-full px-4 py-2 rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            
                            <div class="border-t pt-6">
                                <h3 class="text-lg font-medium text-gray-800 mb-4">Change Password</h3>
                                <p class="text-sm text-gray-600 mb-4">Leave password fields empty if you don't want to change it</p>
                                
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                                        <input type="password" name="current_password"
                                               class="w-full px-4 py-2 rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                                        <input type="password" name="new_password"
                                               class="w-full px-4 py-2 rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                                        <input type="password" name="confirm_password"
                                               class="w-full px-4 py-2 rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end">
                                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Order History Tab -->
                <div id="orders-tab" class="tab-content hidden">
                    <div class="bg-white rounded-lg shadow-sm divide-y">
                        <?php if ($orders->num_rows === 0): ?>
                            <div class="p-6 text-center">
                                <i class="fas fa-shopping-bag text-gray-400 text-5xl mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-800 mb-2">No Orders Yet</h3>
                                <p class="text-gray-600 mb-4">Start shopping to see your order history here</p>
                                <a href="index.php" class="text-blue-600 hover:text-blue-700 font-medium">
                                    <i class="fas fa-arrow-right mr-2"></i>Browse Products
                                </a>
                            </div>
                        <?php else: ?>
                            <?php while($order = $orders->fetch_assoc()): ?>
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <div>
                                            <h3 class="text-lg font-medium text-gray-800">
                                                Order #<?php echo $order['id']; ?>
                                            </h3>
                                            <p class="text-sm text-gray-600">
                                                Placed on <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-lg font-bold text-gray-800">
                                                $<?php echo number_format($order['total_amount'], 2); ?>
                                            </div>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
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
                                    </div>
                                    <div class="text-sm text-gray-600">
                                        <?php echo $order['item_count']; ?> items
                                    </div>
                                    <div class="mt-4 flex justify-end space-x-4">
                                        <button onclick="viewOrderDetails(<?php echo $order['id']; ?>)"
                                                class="text-blue-600 hover:text-blue-700 font-medium">
                                            View Details
                                        </button>
                                        <?php 
                                        // Check if the order is delivered and within the 7-day return window
                                        if ($order['status'] === 'delivered') {
                                            $delivery_date = new DateTime($order['delivered_at']); // Assuming 'delivered_at' is the column storing delivery date
                                            $now = new DateTime();
                                            $interval = $now->diff($delivery_date);
                                            $days_passed = $interval->days;
                                            
                                            if ($days_passed <= 7): 
                                        ?>
                                            <a href="return_item.php?order_id=<?php echo $order['id']; ?>"
                                               class="text-red-600 hover:text-red-700 font-medium">
                                                Return Item(s)
                                            </a>
                                        <?php endif; } ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- Coupon Codes Tab -->
                <div id="coupons-tab" class="tab-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-6">Assigned Coupon Codes</h2>
                        <?php if (empty($assigned_coupons)): ?>
                            <div class="text-center text-gray-600">No coupon codes assigned yet.</div>
                        <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Coupon Code</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned At</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Discount</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valid From</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valid To</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($assigned_coupons as $coupon): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap font-mono font-semibold text-blue-700"><?php echo htmlspecialchars($coupon['coupon_code']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($coupon['assigned_at'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo $coupon['order_id'] ? intval($coupon['order_id']) : '-'; ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php
                                                if ($coupon['discount_type'] === 'percent') {
                                                    echo $coupon['discount_value'] . '%';
                                                    if ($coupon['max_discount']) {
                                                        echo ' (Max $' . number_format($coupon['max_discount'], 2) . ')';
                                                    }
                                                } else {
                                                    echo '$' . number_format($coupon['discount_value'], 2);
                                                }
                                            ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($coupon['valid_from'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap"><?php echo date('M d, Y', strtotime($coupon['valid_to'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
    function showTab(tabName) {
        // Update tab buttons
        document.querySelectorAll('.tab-button').forEach(button => {
            if (button.textContent.toLowerCase().includes(tabName)) {
                button.classList.remove('text-gray-500', 'border-transparent');
                button.classList.add('text-blue-600', 'border-blue-600');
            } else {
                button.classList.remove('text-blue-600', 'border-blue-600');
                button.classList.add('text-gray-500', 'border-transparent');
            }
        });

        // Show selected tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });
        document.getElementById(tabName + '-tab').classList.remove('hidden');
    }

    function viewOrderDetails(orderId) {
        window.location.href = `order_details.php?id=${orderId}`;
    }
    </script>
</body>
</html>

<script>
function showTab(tab) {
    document.getElementById('profile-tab').classList.add('hidden');
    document.getElementById('orders-tab').classList.add('hidden');
    document.getElementById('coupons-tab').classList.add('hidden');
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('border-blue-600', 'text-blue-600'));
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.add('border-transparent', 'text-gray-500'));
    document.getElementById(tab + '-tab').classList.remove('hidden');
    event.target.classList.add('border-blue-600', 'text-blue-600');
    event.target.classList.remove('border-transparent', 'text-gray-500');
}
// Show profile tab by default
showTab('profile');
if (empty($assigned_coupons)) {
    $_SESSION['error_msg'] = "No coupons assigned to your account.";
}
</script>
</body>
</html>

