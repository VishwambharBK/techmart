<?php
require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Information - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <main class="container mx-auto px-4 py-8 max-w-7xl">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 text-center">Shipping Information</h1>
        
        <div class="grid md:grid-cols-2 gap-8">
            <!-- Shipping Methods -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold mb-6">Shipping Methods</h2>
                <div class="space-y-4">
                    <div class="border rounded-lg p-4 bg-blue-50 hover:shadow-md transition duration-200">
                        <div class="flex items-start space-x-4">
                            <div class="text-blue-600">
                                <i class="fas fa-truck text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-medium">Standard Delivery</h3>
                                <p class="text-gray-600">3-5 business days</p>
                                <p class="text-green-600 font-semibold">FREE</p>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-lg p-4 bg-blue-50 hover:shadow-md transition duration-200">
                        <div class="flex items-start space-x-4">
                            <div class="text-blue-600">
                                <i class="fas fa-shipping-fast text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-medium">Express Delivery</h3>
                                <p class="text-gray-600">1-2 business days</p>
                                <p class="text-green-600 font-semibold">FREE</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Areas -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold mb-6">Delivery Areas</h2>
                <div class="space-y-4">
                    <div class="flex items-start space-x-4">
                        <div class="text-blue-600">
                            <i class="fas fa-map-marked-alt text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-medium">Coverage</h3>
                            <ul class="text-gray-600 space-y-2 mt-2">
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    Free delivery across all of India
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    Available for all order values
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    No minimum purchase required
                                </li>
                                <li class="flex items-center">
                                    <i class="fas fa-check text-green-500 mr-2"></i>
                                    PO Box delivery available for standard delivery
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Shipping Support -->
                <div class="mt-8 bg-blue-50 rounded-lg p-4">
                    <div class="flex items-start space-x-4">
                        <div class="text-blue-600">
                            <i class="fas fa-headset text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-medium">Questions About Shipping?</h3>
                            <p class="text-gray-600 mt-2">
                                Contact our customer service at
                                <a href="tel:1-800-TECHMART" class="text-blue-600 hover:text-blue-700">1-800-TECHMART</a>
                                for assistance with shipping-related inquiries.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>