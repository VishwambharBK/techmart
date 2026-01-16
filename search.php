<?php
require_once 'includes/functions.php';
require_once 'config/db.php';

// Helper function to remove a specific query parameter while keeping others
function removeQueryParam($param) {
    $params = $_GET;
    unset($params[$param]);
    
    if (empty($params)) {
        return 'search.php';
    }
    
    return 'search.php?' . http_build_query($params);
}

// Get search query
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : PHP_FLOAT_MAX;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';

// Build search query
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        WHERE p.stock > 0";

$params = [];
$types = "";

if (!empty($query)) {
    $search_term = "%{$query}%";
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

if ($category_id > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

$sql .= " AND p.price BETWEEN ? AND ?";
$params[] = $min_price;
$params[] = $max_price;
$types .= "dd";

// Add sorting
switch ($sort) {
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'newest':
        $sql .= " ORDER BY p.created_at DESC";
        break;
    case 'oldest':
        $sql .= " ORDER BY p.created_at ASC";
        break;
    default: // relevance - products matching name first, then description
        if (!empty($query)) {
            $sql .= " ORDER BY (p.name LIKE ?) DESC, (p.description LIKE ?) DESC, p.name";
            $exact_match = "{$query}%";
            $params[] = $exact_match;
            $params[] = $exact_match;
            $types .= "ss";
        } else {
            $sql .= " ORDER BY p.name";
        }
}

// Prepare and execute query
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

// Get all categories for filter
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <!-- Search Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <?php if (!empty($query)): ?>
                        Search Results for "<?php echo htmlspecialchars($query); ?>"
                    <?php else: ?>
                        All Products
                    <?php endif; ?>
                </h1>
                <p class="text-gray-600"><?php echo $products->num_rows; ?> products found</p>
                
                <!-- Active Filters Display -->
                <?php if (!empty($query) || $category_id > 0 || $min_price > 0 || $max_price < PHP_FLOAT_MAX): ?>
                <div class="mt-4">
                    <h3 class="text-sm font-medium text-gray-700 mb-2">Active Filters:</h3>
                    <div class="flex flex-wrap gap-2">
                        <?php if (!empty($query)): ?>
                            <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center">
                                <span>Search: <?php echo htmlspecialchars($query); ?></span>
                                <a href="<?php echo removeQueryParam('q'); ?>" class="ml-2 text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($category_id > 0): 
                            $cat_name = '';
                            $categories->data_seek(0);
                            while($c = $categories->fetch_assoc()) {
                                if ($c['id'] == $category_id) {
                                    $cat_name = $c['name'];
                                    break;
                                }
                            }
                        ?>
                            <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center">
                                <span>Category: <?php echo htmlspecialchars($cat_name); ?></span>
                                <a href="<?php echo removeQueryParam('category'); ?>" class="ml-2 text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($min_price > 0): ?>
                            <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center">
                                <span>Min Price: $<?php echo number_format($min_price, 2); ?></span>
                                <a href="<?php echo removeQueryParam('min_price'); ?>" class="ml-2 text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($max_price < PHP_FLOAT_MAX): ?>
                            <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center">
                                <span>Max Price: $<?php echo number_format($max_price, 2); ?></span>
                                <a href="<?php echo removeQueryParam('max_price'); ?>" class="ml-2 text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($sort !== 'relevance'): ?>
                            <div class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm flex items-center">
                                <span>Sort: <?php echo ucfirst(str_replace('_', ' ', $sort)); ?></span>
                                <a href="<?php echo removeQueryParam('sort'); ?>" class="ml-2 text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-times-circle"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <a href="search.php" class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm flex items-center">
                            <span>Clear All</span>
                            <i class="fas fa-times-circle ml-2"></i>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Filters Sidebar -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4">Filters</h2>
                        <form action="" method="GET" class="space-y-6">
                            <?php if (!empty($query)): ?>
                                <input type="hidden" name="q" value="<?php echo htmlspecialchars($query); ?>">
                            <?php endif; ?>

                            <!-- Categories -->
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 mb-2">Categories</h3>
                                <div class="space-y-2">
                                    <?php while($category = $categories->fetch_assoc()): ?>
                                        <label class="flex items-center">
                                            <input type="radio" name="category" value="<?php echo $category['id']; ?>"
                                                   <?php echo $category_id == $category['id'] ? 'checked' : ''; ?>
                                                   class="text-blue-600 focus:ring-blue-500">
                                            <span class="ml-2 text-gray-600"><?php echo htmlspecialchars($category['name']); ?></span>
                                        </label>
                                    <?php endwhile; ?>
                                </div>
                            </div>

                            <!-- Price Range -->
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 mb-2">Price Range</h3>
                                <div class="flex items-center space-x-4">
                                    <input type="number" name="min_price" value="<?php echo $min_price; ?>" 
                                           placeholder="Min" min="0"
                                           class="w-full rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <span class="text-gray-500">to</span>
                                    <input type="number" name="max_price" value="<?php echo $max_price !== PHP_FLOAT_MAX ? $max_price : ''; ?>" 
                                           placeholder="Max" min="0"
                                           class="w-full rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                </div>
                            </div>

                            <!-- Sort By -->
                            <div>
                                <h3 class="text-sm font-medium text-gray-700 mb-2">Sort By</h3>
                                <select name="sort" class="w-full rounded border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="relevance" <?php echo $sort === 'relevance' ? 'selected' : ''; ?>>Relevance</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                                </select>
                            </div>

                            <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                                Apply Filters
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="lg:col-span-3">
                    <?php if ($products->num_rows === 0): ?>
                        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
                            <i class="fas fa-search text-gray-400 text-5xl mb-4"></i>
                            <h2 class="text-2xl font-semibold text-gray-800 mb-2">No Products Found</h2>
                            <p class="text-gray-600 mb-4">Try adjusting your search or filter criteria</p>
                            <a href="index.php" class="text-blue-600 hover:text-blue-700 font-medium">
                                <i class="fas fa-arrow-left mr-2"></i>Return to Homepage
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                                    <a href="product.php?id=<?php echo $product['id']; ?>">
                                        <img src="<?php echo htmlspecialchars(str_replace('assets/images/products/', './uploads/products/', $product['image_url'])); ?>"
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-full h-48 object-cover">
                                    </a>
                                    <div class="p-4">
                                        <h3 class="text-lg font-semibold text-gray-800">
                                            <a href="product.php?id=<?php echo $product['id']; ?>"
                                               class="hover:text-blue-600">
                                               <?php echo htmlspecialchars($product['name']); ?>
                                            </a>
                                        </h3>
                                        <p class="text-gray-600"><?php echo formatPrice($product['price']); ?></p>
                                        <button onclick="addToCart(<?php echo $product['id']; ?>)"
                                                class="mt-2 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                                            Add to Cart
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="script.js"></script>
</body>
</html>
