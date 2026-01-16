<?php
// Get current page name for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<nav class="w-64 bg-gray-800 min-h-screen">
    <div class="px-4 py-5">
        <h2 class="text-2xl font-bold text-white">TechMart Admin</h2>
    </div>
    
    <div class="mt-5">
        <ul>
            <li>
                <a href="contact_messages.php" 
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200
                          <?php echo $current_page === 'contact_messages.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-envelope w-5 h-5 mr-3"></i>
                    <span>Contact Messages</span>
                </a>
            </li>
            <li>
                <a href="index.php" 
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200 
                          <?php echo $current_page === 'index.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-chart-line w-5 h-5 mr-3"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="products.php"
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200
                          <?php echo $current_page === 'products.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-box w-5 h-5 mr-3"></i>
                    <span>Products</span>
                </a>
            </li>
            <li>
                <a href="categories.php"
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200
                          <?php echo $current_page === 'categories.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-tags w-5 h-5 mr-3"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li>
                <a href="orders.php"
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200
                          <?php echo $current_page === 'orders.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-shopping-cart w-5 h-5 mr-3"></i>
                    <span>Orders</span>
                </a>
            </li>
            <li>
                <a href="users.php"
                   class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200
                          <?php echo $current_page === 'users.php' ? 'bg-gray-700 text-white' : ''; ?>">
                    <i class="fas fa-users w-5 h-5 mr-3"></i>
                    <span>Users</span>
                </a>
            </li>
            <li class="mt-6 border-t border-gray-700 pt-4">
                <a href="logout.php"
                   class="flex items-center px-6 py-3 text-red-400 hover:bg-gray-700 hover:text-red-300 transition-colors duration-200">
                    <i class="fas fa-sign-out-alt w-5 h-5 mr-3"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </div>
</nav>
