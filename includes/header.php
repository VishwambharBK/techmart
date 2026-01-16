<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart_functions.php';
require_once __DIR__ . '/auth.php';

// Get all categories for navigation
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$nav_categories = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart - Your Electronics Store</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/techmart/assets/css/styles.css">
    <script src="/techmart/assets/js/cart.js"></script>
</head>
<body class="bg-gray-50">
    <header class="bg-white shadow-sm">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="/techmart/index.php" class="flex items-center">
                    <span class="text-2xl font-bold text-blue-600">TechMart</span>
                </a>

                <!-- Navigation -->
                <nav class="hidden md:flex space-x-8">
                    <!-- Search Bar -->
                    <form action="/techmart/search.php" method="GET" class="relative">
                        <input type="text" name="q" placeholder="Search products..." 
                               class="w-64 pl-10 pr-12 py-2 rounded-lg border border-gray-300 focus:outline-none focus:border-blue-500"
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                        <button type="submit" class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="button" id="voiceSearchBtn" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-blue-600">
                            <i class="fas fa-microphone"></i>
                        </button>
                    </form>
                    <script>
                        document.getElementById('voiceSearchBtn').addEventListener('click', function() {
                            if ('webkitSpeechRecognition' in window) {
                                const recognition = new webkitSpeechRecognition();
                                recognition.lang = 'en-US';
                                recognition.interimResults = false;
                                recognition.maxAlternatives = 1;

                                recognition.onresult = function(event) {
                                    const speechResult = event.results[0][0].transcript;
                                    document.querySelector('input[name="q"]').value = speechResult;
                                };

                                recognition.onerror = function(event) {
                                    console.error('Speech recognition error:', event.error);
                                };

                                recognition.start();
                            } else {
                                alert('Speech recognition is not supported in your browser.');
                            }
                        });
                    </script>
                    <a href="/techmart/index.php" class="text-gray-700 hover:text-blue-600">Home</a>
                    <?php while ($category = $nav_categories->fetch_assoc()): ?>
                        <a href="/techmart/category.php?id=<?php echo $category['id']; ?>" 
                           class="text-gray-700 hover:text-blue-600">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                    <?php endwhile; ?>
                </nav>

                <!-- User Actions -->
                <div class="flex items-center space-x-4">
                    <!-- Cart -->
                    <div class="relative cart-icon">
                        <a href="/techmart/cart.php" class="text-gray-700 hover:text-blue-600">
                            <i class="fas fa-shopping-cart text-xl"></i>
                            <span class="cart-count absolute -top-2 -right-2 bg-blue-600 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                <?php 
                                $cart = getCartItems();
                                echo $cart['count'];
                                ?>
                            </span>
                        </a>

                        <!-- Mini Cart -->
                        <div class="mini-cart hidden absolute right-0 top-full mt-2 w-80 bg-white rounded-lg shadow-lg z-50">
                            <div class="p-4">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Shopping Cart</h3>
                                <div class="mini-cart-items divide-y max-h-96 overflow-y-auto">
                                    <!-- Cart items will be inserted here by JavaScript -->
                                </div>
                                <div class="mt-4 pt-4 border-t">
                                    <div class="flex justify-between items-center mb-4">
                                        <span class="font-medium text-gray-800">Total:</span>
                                        <span class="mini-cart-total font-bold text-gray-800">₹0.00</span>
                                    </div>
                                    <div class="space-y-2">
                                        <a href="/techmart/cart.php" 
                                           class="block w-full bg-blue-600 text-white text-center px-4 py-2 rounded hover:bg-blue-700 transition">
                                            View Cart
                                        </a>
                                        <?php if (isLoggedIn()): ?>
                                            <a href="/techmart/checkout.php" 
                                               class="block w-full bg-green-600 text-white text-center px-4 py-2 rounded hover:bg-green-700 transition">
                                                Checkout
                                            </a>
                                        <?php else: ?>
                                            <a href="/techmart/login.php?redirect=checkout.php" 
                                               class="block w-full bg-green-600 text-white text-center px-4 py-2 rounded hover:bg-green-700 transition">
                                                Login to Checkout
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <?php if (isLoggedIn()): ?>
                        <div class="relative group">
                            <button class="flex items-center text-gray-700 hover:text-blue-600">
                                <i class="fas fa-user-circle text-xl"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </button>
                            <div class="absolute right-0 top-full mt-2 w-48 bg-white rounded-lg shadow-lg hidden group-hover:block">
                                <div class="py-1">
                                    <?php if (isAdmin()): ?>
                                        <a href="/techmart/admin/index.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                            <i class="fas fa-cog mr-2"></i>Admin Panel
                                        </a>
                                    <?php endif; ?>
                                    <a href="/techmart/profile.php#orders" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                        <i class="fas fa-box mr-2"></i>My Orders
                                    </a>
                                    <a href="/techmart/profile.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                        <i class="fas fa-user mr-2"></i>Profile
                                    </a>
                                    <a href="/techmart/logout.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">
                                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="/techmart/login.php" class="text-gray-700 hover:text-blue-600">
                            <i class="fas fa-sign-in-alt text-xl"></i>
                            <span class="ml-2">Login</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Menu -->
    <div class="md:hidden">
        <div class="px-2 pt-2 pb-3 space-y-1">
            <a href="/techmart/index.php" class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-blue-600">Home</a>
            <?php 
            $stmt->data_seek(0);
            while ($category = $nav_categories->fetch_assoc()): 
            ?>
                <a href="/techmart/category.php?id=<?php echo $category['id']; ?>" 
                   class="block px-3 py-2 text-base font-medium text-gray-700 hover:text-blue-600">
                    <?php echo htmlspecialchars($category['name']); ?>
                </a>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Notifications Container -->
    <div id="notifications-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- Cart Sidebar -->
    <div id="cartSidebar" class="fixed top-0 right-0 h-full w-96 bg-white shadow-lg transform translate-x-full transition-transform duration-300 z-50">
        <div class="p-6 h-full flex flex-col">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-semibold text-gray-800">Your Cart</h2>
                <button onclick="toggleCart()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="cartItems" class="flex-1 overflow-y-auto">
                <!-- Cart items will be loaded here via JavaScript -->
            </div>

            <div class="border-t pt-4">
                <div class="flex justify-between mb-4">
                    <span class="text-lg font-semibold text-gray-800">Total:</span>
                    <span id="cartTotal" class="text-lg font-bold text-blue-600">₹0.00</span>
                </div>
                <a href="/techmart/checkout.php" class="block w-full bg-blue-600 text-white text-center py-3 rounded-lg hover:bg-blue-700 transition">
                    Proceed to Checkout
                </a>
            </div>
        </div>
    </div>

    <!-- Cart Overlay -->
    <div id="cartOverlay" onclick="toggleCart()" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>

    <script>
    function toggleCart() {
        const sidebar = document.getElementById('cartSidebar');
        const overlay = document.getElementById('cartOverlay');
        
        if (sidebar.classList.contains('translate-x-full')) {
            sidebar.classList.remove('translate-x-full');
            overlay.classList.remove('hidden');
            loadCartItems();
        } else {
            sidebar.classList.add('translate-x-full');
            overlay.classList.add('hidden');
        }
    }

    function loadCartItems() {
        fetch('/techmart/ajax/get_cart.php')
            .then(response => response.json())
            .then(data => {
                const cartItems = document.getElementById('cartItems');
                const cartTotal = document.getElementById('cartTotal');
                
                if (data.items.length === 0) {
                    cartItems.innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-shopping-cart text-gray-300 text-5xl mb-4"></i>
                            <p class="text-gray-500">Your cart is empty</p>
                        </div>
                    `;
                    cartTotal.textContent = '₹0.00';
                    return;
                }

                let html = '';
                let total = 0;

                data.items.forEach(item => {
                    total += item.price * item.quantity;
                    html += `
                        <div class="flex items-center py-4 border-b">
                            <img src="${item.image_url}" alt="${item.name}" class="w-20 h-20 object-cover rounded">
                            <div class="ml-4 flex-1">
                                <h3 class="text-gray-800 font-medium">${item.name}</h3>
                                <div class="flex items-center mt-2">
                                    <button onclick="updateCart(${item.id}, ${item.quantity - 1})" 
                                            class="text-gray-500 hover:text-blue-600">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <span class="mx-3">${item.quantity}</span>
                                    <button onclick="updateCart(${item.id}, ${item.quantity + 1})"
                                            class="text-gray-500 hover:text-blue-600">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-blue-600 font-semibold">₹${(item.price * item.quantity).toFixed(2)}</p>
                                <button onclick="removeFromCart(${item.id})" 
                                        class="text-red-500 hover:text-red-600 mt-2">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });

                cartItems.innerHTML = html;
                cartTotal.textContent = `₹${total.toFixed(2)}`;
            });
    }

    function updateCart(productId, quantity) {
        if (quantity < 0) return;
        
        fetch('/techmart/ajax/update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ product_id: productId, quantity: quantity })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadCartItems();
                document.querySelector('.cart-count').textContent = data.cart_count;
            }
        });
    }

    function removeFromCart(productId) {
        updateCart(productId, 0);
    }
    </script>
