<?php
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';
require_once 'config/database.php'; // Changed from db.php if needed, ensure correct path
require_once 'includes/auth_functions.php'; // Added for is_logged_in()

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get product details
$product = null;
if ($product_id > 0) {
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
}

// If product not found, redirect to home page
if (!$product) {
    header('Location: index.php');
    exit;
}

// Get average rating and count
$average_rating = 0;
$rating_count = 0;
$stmt = $conn->prepare("SELECT AVG(rating) as average_rating, COUNT(*) as rating_count FROM ratings WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$rating_result = $stmt->get_result()->fetch_assoc();
if ($rating_result && $rating_result['rating_count'] > 0) {
    $average_rating = round($rating_result['average_rating'], 1);
    $rating_count = (int)$rating_result['rating_count'];
}
$stmt->close();

// Get related products
$stmt = $conn->prepare("SELECT * FROM products 
                       WHERE category_id = ? AND id != ? 
                       LIMIT 4");
$stmt->bind_param("ii", $product['category_id'], $product_id);
$stmt->execute();
$related_products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="assets/js/cart.js"></script>
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        <!-- Product Details -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="grid md:grid-cols-2 gap-8 p-8">
                <!-- Product Image -->
                <div class="flex items-center justify-center">
                    <img src="<?php echo htmlspecialchars(str_replace('assets/images/products/', './uploads/products/', $product['image_url'])); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="max-w-full h-auto rounded-lg">
                </div>

                <!-- Product Info -->
                <div class="space-y-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h1>
                        <p class="text-gray-600 mt-2">
                            Category: <?php echo htmlspecialchars($product['category_name']); ?>
                        </p>
                        <!-- Display Average Rating -->
                        <div class="mt-2 flex items-center" id="product-rating-display">
                            <?php if ($rating_count > 0): ?>
                                <div class="flex text-yellow-400">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $average_rating): ?>
                                            <i class="fas fa-star"></i>
                                        <?php elseif ($i - 0.5 <= $average_rating): ?>
                                            <i class="fas fa-star-half-alt"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <span class="ml-2 text-gray-600">(<?php echo $average_rating; ?> based on <?php echo $rating_count; ?> reviews)</span>
                            <?php else: ?>
                                <span class="text-gray-500">No ratings yet.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="border-t pt-6">
                        <p class="text-4xl font-bold text-gray-800">
                            <?php echo formatPrice($product['price']); ?>
                        </p>
                        
                        <?php if ($product['stock'] > 0): ?>
                            <p class="text-green-600 mt-2">
                                <i class="fas fa-check-circle"></i> In Stock
                                <?php if ($product['stock'] < 5): ?>
                                    <span class="text-red-600">
                                        (Only <?php echo $product['stock']; ?> left)
                                    </span>
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p class="text-red-600 mt-2">
                                <i class="fas fa-times-circle"></i> Out of Stock
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="border-t pt-6">
                        <p class="text-gray-700">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </p>
                    </div>

                    <!-- User Rating Section (Placeholder) -->
                    <?php if (is_logged_in()): ?>
                    <div class="border-t pt-6" id="user-rating-section">
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Rate this product:</h3>
                        <!-- Star input will go here -->
                        <div class="flex text-2xl text-gray-400 cursor-pointer">
                            <i class="far fa-star" data-value="1"></i>
                            <i class="far fa-star ml-1" data-value="2"></i>
                            <i class="far fa-star ml-1" data-value="3"></i>
                            <i class="far fa-star ml-1" data-value="4"></i>
                            <i class="far fa-star ml-1" data-value="5"></i>
                        </div>
                        <p id="rating-feedback" class="text-sm mt-2"></p>
                    </div>
                    <?php else: ?>
                    <div class="border-t pt-6">
                         <p class="text-gray-600"><a href="login.php" class="text-blue-600 hover:underline">Log in</a> to rate this product.</p>
                    </div>
                    <?php endif; ?>

                    <div class="border-t pt-6 space-y-4">
                        <?php if ($product['stock'] > 0): ?>
                            <div class="flex items-center space-x-4">
                                <label for="quantity" class="text-gray-700">Quantity:</label>
                                <select id="quantity" class="border border-gray-300 rounded-lg px-3 py-2">
                                    <?php for ($i = 1; $i <= min(5, $product['stock']); $i++): ?>
                                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <button onclick="addToCart(<?php echo $product['id']; ?>, document.getElementById('quantity').value)"
                                    class="w-full bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                                Add to Cart
                            </button>

                            <button onclick="buyNow(<?php echo $product['id']; ?>, document.getElementById('quantity').value)"
                                    class="w-full bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition">
                                Buy Now
                            </button>
                        <?php else: ?>
                            <button disabled
                                    class="w-full bg-gray-300 text-gray-500 px-6 py-3 rounded-lg cursor-not-allowed">
                                Out of Stock
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div class="mt-12">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Related Products</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php foreach ($related_products as $related): ?>
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                            <a href="product.php?id=<?php echo $related['id']; ?>">
                                <img src="<?php echo htmlspecialchars(str_replace('assets/images/products/', './uploads/products/', $related['image_url'])); ?>"
                                     alt="<?php echo htmlspecialchars($related['name']); ?>"
                                     class="w-full h-48 object-cover">
                            </a>
                            <div class="p-4">
                                <h3 class="text-lg font-semibold text-gray-800">
                                    <a href="product.php?id=<?php echo $related['id']; ?>"
                                       class="hover:text-blue-600">
                                        <?php echo htmlspecialchars($related['name']); ?>
                                    </a>
                                </h3>
                                <p class="text-gray-600 mt-1">
                                    <?php echo formatPrice($related['price']); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
    function addToCart(productId, quantity) {
        $.ajax({
            url: 'ajax/add_to_cart.php',
            method: 'POST',
            data: {
                product_id: productId,
                quantity: quantity
            },
            success: function(response) {
                if (response.success) {
                    showNotification('Product added to cart!', 'success');
                    updateCartCount(response.cart_count);
                    updateMiniCart();
                } else {
                    showNotification(response.message || 'Error adding to cart', 'error');
                }
            },
            error: function() {
                showNotification('Error adding to cart', 'error');
            }
        });
    }

    // --- Rating Script --- 
    $(document).ready(function() {
        const stars = $('#user-rating-section .fa-star');
        const productId = <?php echo $product_id; ?>;
        const ratingDisplay = $('#product-rating-display');
        const feedback = $('#rating-feedback');

        // Function to set visual stars
        function setStars(rating) {
            stars.each(function() {
                const starValue = $(this).data('value');
                if (starValue <= rating) {
                    $(this).removeClass('far').addClass('fas text-yellow-400');
                } else {
                    $(this).removeClass('fas text-yellow-400').addClass('far');
                }
            });
        }

        // Hover effect
        stars.on('mouseover', function() {
            const rating = $(this).data('value');
            setStars(rating);
        });

        stars.on('mouseout', function() {
            // Reset to current rating or 0 if none selected yet (logic to fetch user's current rating could be added here)
            setStars(0); // Simple reset for now
        });

        // Click to rate
        stars.on('click', function() {
            const rating = $(this).data('value');
            feedback.text('Submitting your rating...').removeClass('text-red-500 text-green-500');

            $.ajax({
                url: 'ajax/rate_product.php',
                method: 'POST',
                data: {
                    product_id: productId,
                    rating: rating
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        feedback.text('Thank you for your rating!').addClass('text-green-500');
                        // Update average rating display
                        let avgHtml = '';
                        if (response.rating_count > 0) {
                            avgHtml += '<div class="flex text-yellow-400">';
                            for (let i = 1; i <= 5; i++) {
                                if (i <= response.average_rating) {
                                    avgHtml += '<i class="fas fa-star"></i>';
                                } else if (i - 0.5 <= response.average_rating) {
                                    avgHtml += '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    avgHtml += '<i class="far fa-star"></i>';
                                }
                            }
                            avgHtml += '</div>';
                            avgHtml += `<span class="ml-2 text-gray-600">(${response.average_rating} based on ${response.rating_count} reviews)</span>`;
                        } else {
                            avgHtml = '<span class="text-gray-500">No ratings yet.</span>';
                        }
                        ratingDisplay.html(avgHtml);
                        // Optionally disable further rating or visually confirm selection
                        setStars(rating); // Keep selected stars highlighted
                        stars.off('mouseover mouseout click'); // Disable further interaction
                    } else {
                        feedback.text(response.message || 'Error submitting rating.').addClass('text-red-500');
                    }
                },
                error: function() {
                    feedback.text('An error occurred. Please try again.').addClass('text-red-500');
                }
            });
        });

        // TODO: Add logic here to fetch and display the user's *current* rating for this product if they've already rated it.
        // This would involve another AJAX call on page load if the user is logged in.
    });
    </script>
</body>
</html>
<script>
function buyNow(productId, quantity) {
    // Add the item to the cart
    $.ajax({
        url: 'ajax/add_to_cart.php',
        method: 'POST',
        data: {
            product_id: productId,
            quantity: quantity
        },
        success: function(response) {
            if (response.success) {
                // Redirect to the checkout page after successfully adding to cart
                window.location.href = 'checkout.php';
            } else {
                showNotification(response.message || 'Error adding to cart', 'error');
            }
        },
        error: function() {
            showNotification('Error adding to cart', 'error');
        }
    });
}
</script>
