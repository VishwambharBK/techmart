<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_middleware.php';

// Get statistics
$sql_products = "SELECT COUNT(*) as total FROM products";
$sql_orders = "SELECT COUNT(*) as total FROM orders";
$sql_users = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";

$products_count = $conn->query($sql_products)->fetch_assoc()['total'];
$orders_count = $conn->query($sql_orders)->fetch_assoc()['total'];
$users_count = $conn->query($sql_users)->fetch_assoc()['total'];

// Include header
require_once __DIR__ . '/includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart Admin - Dashboard</title>
    <link rel="stylesheet" href="css/admin-style.css">
</head>
<body>
    <div class="admin-container">
        <nav class="sidebar">
            <div class="logo">
                <h2>TechMart Admin</h2>
            </div>
            <ul>
                <li class="active"><a href="dashboard.php">Dashboard</a></li>
                <li><a href="products.php">Products</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="orders.php">Orders</a></li>
                <li><a href="users.php">Users</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main class="content">
            <header>
                <h1>Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
            </header>
            
            <div class="stats-container">
                <div class="stat-card">
                    <h3>Total Products</h3>
                    <p><?php echo $products_count; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Orders</h3>
                    <p><?php echo $orders_count; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <p><?php echo $users_count; ?></p>
                </div>
            </div>
            
            <div class="recent-activity">
                <h2>Recent Orders</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT o.*, u.username FROM orders o 
                                JOIN users u ON o.user_id = u.id 
                                ORDER BY o.created_at DESC LIMIT 5";
                        $result = $conn->query($sql);
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>#" . $row['id'] . "</td>";
                            echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                            echo "<td>$" . number_format($row['total_amount'], 2) . "</td>";
                            echo "<td><span class='status " . $row['status'] . "'>" . ucfirst($row['status']) . "</span></td>";
                            echo "<td>" . date('M d, Y', strtotime($row['created_at'])) . "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
