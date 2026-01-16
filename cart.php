<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';
require_once 'includes/auth.php';

$cart = getCartItems();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="/techmart/assets/css/styles.css">
    <script src="/techmart/assets/js/cart.js"></script>
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Shopping Cart</h1>

        <div class="cart-page">
            <?php if (empty($cart['items'])): ?>
                <div class="cart-empty bg-white rounded-lg shadow-sm p-8 text-center">
                    <i class="fas fa-shopping-cart text-gray-400 text-5xl mb-4"></i>
                    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Your cart is empty</h2>
                    <p class="text-gray-600 mb-8">Looks like you haven't added any items to your cart yet.</p>
                    <a href="index.php" class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                        Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-items grid md:grid-cols-3 gap-8">
                    <!-- Cart Items Table -->
                    <div class="md:col-span-2">
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                            <table class="cart-items-table w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-sm font-medium text-gray-500">Product</th>
                                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-500">Price</th>
                                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-500">Quantity</th>
                                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-500">Subtotal</th>
                                        <th class="px-6 py-3 text-center text-sm font-medium text-gray-500">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php foreach ($cart['items'] as $item): ?>
                                        <tr>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center">
                                                    <img src="<?php echo htmlspecialchars(!empty($item['image_url']) ? $item['image_url'] : 'assets/images/products/default.jpg'); ?>" 
                                                         loading="lazy"
                                                         onerror="this.onerror=null; this.src='assets/images/products/default.jpg';"
                                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                         class="w-16 h-16 object-cover rounded">
                                                    <div class="ml-4">
                                                        <h4 class="font-medium text-gray-800">
                                                            <?php echo htmlspecialchars($item['name']); ?>
                                                        </h4>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <?php echo formatPrice($item['price']); ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center justify-center space-x-4">
                                                    <button onclick="updateCartItem(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>)"
                                                            class="text-gray-500 hover:text-gray-700">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <span class="text-gray-800"><?php echo $item['quantity']; ?></span>
                                                    <button onclick="updateCartItem(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>)"
                                                            class="text-gray-500 hover:text-gray-700"
                                                            <?php echo $item['quantity'] >= $item['stock'] ? 'disabled' : ''; ?>>
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <?php echo formatPrice($item['subtotal']); ?>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <button onclick="removeFromCart(<?php echo $item['id']; ?>)"
                                                        class="text-red-500 hover:text-red-700">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Cart Summary -->
                    <div class="md:col-span-1">
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h2 class="text-lg font-semibold text-gray-800 mb-4">Cart Summary</h2>
                            
                            <div class="space-y-4">
                                <div class="flex justify-between text-gray-600">
                                    <span>Subtotal</span>
                                    <span><?php echo formatPrice($cart['total']); ?></span>
                                </div>
                                <?php if (!empty($cart['coupon_discount'])): ?>
                                <div class="flex justify-between text-sm text-green-600">
                                    <span>Coupon Discount</span>
                                    <span>-<?php echo formatPrice($cart['coupon_discount']); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="flex justify-between text-gray-600">
                                    <span>Shipping</span>
                                    <span>Free</span>
                                </div>
                                <div class="border-t pt-4">
                                    <div class="flex justify-between items-center">
                                        <span class="text-lg font-semibold text-gray-800">Total</span>
                                        <span class="text-2xl font-bold text-gray-800 cart-total">
                                            <?php echo formatPrice($cart['total'] - ($cart['coupon_discount'] ?? 0)); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-8 space-y-4">
                                <?php if (isLoggedIn()): ?>
                                    <a href="checkout.php" 
                                       class="block w-full bg-blue-600 text-white text-center px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                                        Proceed to Checkout
                                    </a>
                                <?php else: ?>
                                    <a href="login.php?redirect=checkout.php" 
                                       class="block w-full bg-blue-600 text-white text-center px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                                        Login to Checkout
                                    </a>
                                <?php endif; ?>
                                
                                <button onclick="clearCart()" 
                                        class="block w-full bg-red-600 text-white text-center px-6 py-3 rounded-lg hover:bg-red-700 transition">
                                    Clear Cart
                                </button>
                                
                                <a href="index.php" 
                                   class="block w-full bg-gray-200 text-gray-800 text-center px-6 py-3 rounded-lg hover:bg-gray-300 transition">
                                    Continue Shopping
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
