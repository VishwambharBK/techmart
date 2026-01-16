<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// Check admin authentication
check_admin_login();

// Get statistics
$stats = [
    'products' => $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'],
    'categories' => $conn->query("SELECT COUNT(*) as count FROM categories")->fetch_assoc()['count'],
    'users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE role != 'admin'")->fetch_assoc()['count'],
    'orders' => $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'],
    'pending_orders' => $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'],
    'total_sales' => $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'")->fetch_assoc()['total']
];

// Get recent orders
$recent_orders = $conn->query("
    SELECT o.*, u.username 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");

// Get low stock products (less than 10 items)
$low_stock = $conn->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock < 10 
    ORDER BY p.stock ASC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart Admin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- Include admin sidebar -->
        <?php include 'includes/admin_sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-7xl mx-auto">
                <h1 class="text-3xl font-bold text-gray-800 mb-8">Dashboard Overview</h1>
                
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Products Stats -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-blue-500 rounded-full">
                                <i class="fas fa-box text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Total Products</h2>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['products']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Categories Stats -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-green-500 rounded-full">
                                <i class="fas fa-tags text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Categories</h2>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['categories']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Users Stats -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-purple-500 rounded-full">
                                <i class="fas fa-users text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Total Users</h2>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['users']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Orders Stats -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-yellow-500 rounded-full">
                                <i class="fas fa-shopping-cart text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Total Orders</h2>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['orders']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Pending Orders -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-red-500 rounded-full">
                                <i class="fas fa-clock text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Pending Orders</h2>
                                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['pending_orders']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Total Sales -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex items-center">
                            <div class="p-3 bg-indigo-500 rounded-full">
                                <i class="fas fa-dollar-sign text-white text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-sm font-medium text-gray-600">Total Sales</h2>
                                <p class="text-2xl font-bold text-gray-900">$<?php echo number_format($stats['total_sales'], 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Recent Orders -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Recent Orders</h2>
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="border-b">
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Order ID</th>
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Customer</th>
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Amount</th>
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($order = $recent_orders->fetch_assoc()): ?>
                                        <tr class="border-b">
                                            <td class="py-2 text-sm">#<?php echo $order['id']; ?></td>
                                            <td class="py-2 text-sm"><?php echo htmlspecialchars($order['username']); ?></td>
                                            <td class="py-2 text-sm">$<?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td class="py-2">
                                                <?php
                                                $status_colors = [
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'processing' => 'bg-blue-100 text-blue-800',
                                                    'shipped' => 'bg-purple-100 text-purple-800',
                                                    'delivered' => 'bg-green-100 text-green-800',
                                                    'cancelled' => 'bg-red-100 text-red-800'
                                                ];
                                                $color = $status_colors[$order['status']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo $color; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            <a href="orders.php" class="text-blue-500 hover:text-blue-700 text-sm font-medium">
                                View All Orders <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Low Stock Alert -->
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Low Stock Alert</h2>
                        <div class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="border-b">
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Product</th>
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Category</th>
                                        <th class="text-left py-2 text-sm font-medium text-gray-500">Stock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($product = $low_stock->fetch_assoc()): ?>
                                        <tr class="border-b">
                                            <td class="py-2 text-sm"><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td class="py-2 text-sm"><?php echo htmlspecialchars($product['category_name']); ?></td>
                                            <td class="py-2">
                                                <span class="px-2 py-1 text-xs rounded-full <?php echo $product['stock'] <= 5 ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                    <?php echo $product['stock']; ?> left
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">
                            <a href="products.php" class="text-blue-500 hover:text-blue-700 text-sm font-medium">
                                Manage Products <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
