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
    <title>Return Policy - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <script src="assets/js/cart.js"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 to-blue-100 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>
    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <div class="flex items-center mb-8">
                <div class="bg-blue-600 text-white rounded-full p-4 shadow-lg mr-4">
                    <i class="fa-solid fa-rotate-left fa-2x"></i>
                </div>
                <h1 class="text-4xl font-extrabold text-blue-700 tracking-tight">Return Policy</h1>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8 border border-blue-100">
                <p class="text-gray-700 mb-4 text-lg">At TechMart, we want you to be completely satisfied with your purchase. If you are not satisfied, you may return most items within <span class="font-semibold text-blue-700">7 days</span> of delivery for a full refund or exchange, subject to the following conditions:</p>
                <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-lg mb-4">
                    <ul class="list-disc pl-8 text-gray-800 space-y-2">
                        <li>Items must be returned in their original condition, unused, and with all original packaging and accessories.</li>
                        <li>Products that are damaged, altered, or show signs of use may not be eligible for a refund.</li>
                        <li>Some items, such as software, digital goods, and perishable products, are non-returnable unless defective.</li>
                        <li>To initiate a return, please contact our customer support team with your order details.</li>
                        <li>Return shipping costs are the responsibility of the customer unless the item is defective or incorrect.</li>
                    </ul>
                </div>
                <div class="mb-4">
                    <span class="inline-block bg-yellow-100 text-yellow-800 text-sm font-semibold px-3 py-1 rounded-full mr-2"><i class="fa-solid fa-clock mr-1"></i> Refunds processed in 5-7 business days</span>
                </div>
                <p class="text-gray-700 mb-2">Once your return is received and inspected, we will notify you of the approval or rejection of your refund. Approved refunds will be processed to your original payment method within <span class="font-semibold text-blue-700">5-7 business days</span>.</p>
                <p class="text-gray-700">For any questions or assistance, please contact our support team at <a href="mailto:support@techmart.com" class="text-blue-600 hover:underline hover:text-blue-800 transition-colors">support@techmart.com</a>.</p>
            </div>
        </div>
    </main>
    <?php include 'includes/footer.php'; ?>
</body>
</html>