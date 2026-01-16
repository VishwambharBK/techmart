<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';

// Get category ID from URL
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get category details
$stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();

// If category doesn't exist or is invalid, redirect to home
if (!$category || $category_id <= 0) {
    header('Location: index.php');
    exit;
}

// Get products in this category
$products_query = "SELECT * FROM products WHERE category_id = ? AND stock > 0";
$stmt = $conn->prepare($products_query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$products = $stmt->get_result();

// Ensure category data exists before accessing
$category_name = isset($category['name']) ? $category['name'] : 'Category Not Found';
$category_description = isset($category['description']) ? $category['description'] : '';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category_name); ?> - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script src="assets/js/cart.js"></script>
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <!-- Category Header -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($category_name); ?></h1>
                <p class="text-gray-600"><?php echo htmlspecialchars($category_description); ?></p>
            </div>

            <!-- Products Grid -->
            <?php if (!$products || $products->num_rows === 0): ?>
                <div class="text-center py-8">
                    <i class="fas fa-box-open text-gray-400 text-5xl mb-4"></i>
                    <h2 class="text-2xl font-semibold text-gray-800 mb-2">No Products Found</h2>
                    <p class="text-gray-600">There are currently no products in this category.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php while($product = $products->fetch_assoc()): ?>
                        <?php if ($product): ?>
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden group">
                            <a href="product.php?id=<?php echo isset($product['id']) ? $product['id'] : 0; ?>" class="block h-full w-full">
                                <div class="relative w-full h-48">
                                    <img src="<?php echo htmlspecialchars(str_replace('assets/images/products/', './uploads/products/', $product['image_url'] ?? '')); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                                         class="w-full h-full object-contain group-hover:scale-105 transition">
                                    <?php if(isset($product['stock']) && $product['stock'] < 5): ?>
                                        <span class="absolute top-2 right-2 bg-red-500 text-white px-2 py-1 rounded text-sm">
                                            Low Stock
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="p-4">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-2">
                                        <?php echo htmlspecialchars($product['name'] ?? 'Product Name Not Available'); ?>
                                    </h3>
                                    <p class="text-gray-600 text-sm mb-4">
                                        <?php echo isset($product['description']) ? substr(htmlspecialchars($product['description']), 0, 100) . '...' : ''; ?>
                                    </p>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xl font-bold text-gray-800">
                                            ₹<?php echo isset($product['price']) ? number_format($product['price'], 2) : '0.00'; ?>
                                        </span>
                                        <button onclick="addToCart(<?php echo isset($product['id']) ? $product['id'] : 0; ?>)" 
                                                class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                                            Add to Cart
                                        </button>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
