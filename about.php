<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - TechMart</title>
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
                <h1 class="text-4xl font-bold mb-4">About TechMart</h1>
                <p class="text-xl">Your Trusted Electronics Partner Since 2025</p>
            </div>
        </div>

        <!-- Company Overview Section -->
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center mb-16">
                <div>
                    <h2 class="text-3xl font-bold text-gray-800 mb-4">Our Story</h2>
                    <p class="text-gray-600 mb-4">TechMart began with a simple mission: to make quality electronics accessible to everyone. What started as a small store has grown into a trusted destination for tech enthusiasts and casual shoppers alike.</p>
                    <p class="text-gray-600">Today, we pride ourselves on offering the latest technology, expert advice, and exceptional customer service to our valued customers.</p>
                </div>
                <div class="flex justify-center">
                    <i class="fas fa-store text-blue-600 text-9xl"></i>
                </div>
            </div>

            <!-- Mission & Values -->
            <div class="bg-white rounded-lg shadow-sm p-8 mb-16">
                <h2 class="text-3xl font-bold text-gray-800 mb-8 text-center">Our Mission & Values</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="text-center">
                        <i class="fas fa-award text-blue-600 text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Quality First</h3>
                        <p class="text-gray-600">We ensure every product meets our high standards of quality and performance.</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-users text-blue-600 text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Customer Focus</h3>
                        <p class="text-gray-600">Your satisfaction is our top priority, with expert support at every step.</p>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-rocket text-blue-600 text-4xl mb-4"></i>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Innovation</h3>
                        <p class="text-gray-600">Staying ahead with the latest technology and shopping experience.</p>
                    </div>
                </div>
            </div>

            <!-- Mobile App Section -->
            <div class="bg-gray-100 rounded-lg p-8 mb-16">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                    <div>
                        <h2 class="text-3xl font-bold text-gray-800 mb-4">Shop on the Go</h2>
                        <p class="text-gray-600 mb-6">Download our mobile app for a seamless shopping experience. Get exclusive deals and stay updated with the latest products.</p>
                        <div class="flex flex-wrap gap-4">
                            <img src="assets/app-store.png" alt="Download on App Store" class="h-12">
                            <img src="assets/google-play.png" alt="Get it on Google Play" class="h-12">
                        </div>
                    </div>
                    <div class="flex justify-center">
                        <i class="fas fa-mobile-alt text-blue-600 text-9xl"></i>
                    </div>
                </div>
            </div>

            <!-- Store Locations -->
            <div class="mb-16">
                <h2 class="text-3xl font-bold text-gray-800 mb-8 text-center">Visit Our Stores</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Main Store</h3>
                        <p class="text-gray-600 mb-2">123 Tech Street<br>Manipal, Udupi, Karnataka 576104</p>
                        <p class="text-gray-600 mb-2">Mumbai, Maharashtra</p>
                        <p class="text-gray-600">Phone: (555) 123-4567</p>
                    </div>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Delhi Branch</h3>
                        <p class="text-gray-600 mb-2">456 Digital Avenue</p>
                        <p class="text-gray-600 mb-2">New Delhi, Delhi</p>
                        <p class="text-gray-600">Phone: (555) 234-5678</p>
                    </div>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Bangalore Branch</h3>
                        <p class="text-gray-600 mb-2">789 Innovation Park</p>
                        <p class="text-gray-600 mb-2">Bangalore, Karnataka</p>
                        <p class="text-gray-600">Phone: (555) 345-6789</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>