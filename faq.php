<?php
require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs - TechMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        .faq-item.active .faq-answer {
            max-height: 500px;
            transition: max-height 0.5s ease-in;
        }
        .faq-icon {
            transition: transform 0.3s ease;
        }
        .faq-item.active .faq-icon {
            transform: rotate(180deg);
        }
    </style>
</head>
<body class="bg-gray-50">
    <main class="container mx-auto px-4 py-8 max-w-4xl">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 text-center">Frequently Asked Questions</h1>
        
        <!-- FAQ Categories -->
        <div class="space-y-6">
            <!-- Ordering & Account -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold mb-6 text-blue-600">
                    <i class="fas fa-shopping-cart mr-3"></i>Ordering & Account
                </h2>
                <div class="space-y-4">
                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">How do I create an account?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            Click on the "Register" link in the top navigation bar. Fill in your details including name, email, and password. Once submitted, you'll receive a confirmation email to activate your account.
                        </div>
                    </div>

                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">How can I track my order?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            Log into your account and go to the "Orders" section. Click on your order number to view detailed tracking information and current status.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping & Delivery -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold mb-6 text-blue-600">
                    <i class="fas fa-truck mr-3"></i>Shipping & Delivery
                </h2>
                <div class="space-y-4">
                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">What are the shipping costs?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            We offer free standard shipping on all orders across India. Express delivery is also available free of charge. For more details, visit our <a href="shipping.php" class="text-blue-600 hover:underline">shipping information page</a>.
                        </div>
                    </div>

                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">How long will delivery take?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            Standard delivery takes 3-5 business days. Express delivery arrives within 1-2 business days. Delivery times may vary based on your location and product availability.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Technical Support -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-2xl font-semibold mb-6 text-blue-600">
                    <i class="fas fa-headset mr-3"></i>Technical Support
                </h2>
                <div class="space-y-4">
                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">How can I get technical support?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            Contact our technical support team at 1-800-TECHMART or visit our <a href="contact.php" class="text-blue-600 hover:underline">contact page</a> to submit a support ticket. Our team is available 24/7 to assist you.
                        </div>
                    </div>

                    <div class="faq-item border rounded-lg p-4 cursor-pointer">
                        <div class="flex justify-between items-center">
                            <h3 class="font-medium">Do you offer warranty service?</h3>
                            <i class="fas fa-chevron-down text-blue-600 faq-icon"></i>
                        </div>
                        <div class="faq-answer mt-4 text-gray-600">
                            Yes, all our products come with a standard manufacturer warranty. Extended warranty options are available for select products at the time of purchase.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.querySelectorAll('.faq-item').forEach(item => {
            item.addEventListener('click', () => {
                item.classList.toggle('active');
            });
        });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>