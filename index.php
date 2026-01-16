<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';

// Get products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$products = getProducts($limit, $offset);
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechMart - Your Electronics Store</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script src="assets/js/cart.js"></script>
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <!-- Hero Section -->
        <div class="bg-blue-600 text-white py-12">
            <div class="container mx-auto px-4">
                <h1 class="text-4xl font-bold mb-4">Welcome to TechMart</h1>
                <p class="text-xl">Your one-stop shop for all electronics</p>
            </div>
        </div>

        <!-- Products Section -->
        <div class="container mx-auto px-4 py-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Latest Products</h2>
            
            <?php if (empty($products)): ?>
                <div class="text-center py-8">
                    <p class="text-gray-600">No products found</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                    <?php foreach ($products as $product): ?>
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden product-card">
                            <img src="<?php echo htmlspecialchars(str_replace('assets/images/products/', './uploads/products/', $product['image_url'])); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="w-full h-48 object-cover">
                            
                            <div class="p-4">
                                <h3 class="text-lg font-semibold text-gray-800 mb-2">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h3>
                                
                                <p class="text-gray-600 text-sm mb-2">
                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                </p>
                                
                                <div class="flex justify-between items-center mb-4">
                                    <span class="text-2xl font-bold text-gray-800">
                                        <?php echo formatPrice($product['price']); ?>
                                    </span>
                                    
                                    <?php if ($product['stock'] > 0): ?>
                                        <span class="text-sm text-green-600">
                                            In Stock (<?php echo $product['stock']; ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-sm text-red-600">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex space-x-2">
                                    <button onclick="addToCart(<?php echo $product['id']; ?>)"
                                            class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition"
                                            <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-cart-plus mr-2"></i>
                                        Add to Cart
                                    </button>
                                    
                                    <a href="product.php?id=<?php echo $product['id']; ?>"
                                       class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300 transition">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
