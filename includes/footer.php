<footer class="bg-white border-t relative">
    <div class="container mx-auto px-4 py-6">
        <!-- Newsletter Section -->
        <div class="max-w-3xl mx-auto text-center mb-6">
            <h3 class="text-lg font-bold text-gray-800 mb-2">Stay Updated with TechMart</h3>
            <p class="text-sm text-gray-600 mb-3">Subscribe to our newsletter for exclusive deals and tech news</p>
            <form class="flex max-w-md mx-auto">
                <input type="email" placeholder="Enter your email" 
                       class="flex-1 px-3 py-1.5 rounded-l-lg border-2 border-r-0 border-gray-200 focus:outline-none focus:border-blue-500 text-sm">
                <button type="submit" class="px-4 py-1.5 bg-blue-600 text-white rounded-r-lg hover:bg-blue-700 transition text-sm">
                    Subscribe
                </button>
            </form>
        </div>

        <!-- Main Footer Content -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <!-- About Section -->
            <div>
                <div class="flex items-center space-x-2 mb-3">
                    <i class="fas fa-laptop text-lg text-blue-600"></i>
                    <span class="text-base font-bold text-gray-800">Tech<span class="text-blue-600">Mart</span></span>
                </div>
                <p class="text-xs text-gray-600 mb-3">Your one-stop destination for premium electronics.</p>
                <div class="flex space-x-3">
                    <a href="#" class="text-gray-400 hover:text-blue-600 transition">
                        <i class="fab fa-facebook-f text-sm"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-blue-600 transition">
                        <i class="fab fa-twitter text-sm"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-blue-600 transition">
                        <i class="fab fa-instagram text-sm"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-blue-600 transition">
                        <i class="fab fa-linkedin-in text-sm"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="text-sm font-semibold text-gray-800 mb-3">Quick Links</h4>
                <ul class="space-y-1.5 text-xs">
                    <li>
                        <a href="about.php" class="text-gray-600 hover:text-blue-600 transition flex items-center">
                            <i class="fas fa-chevron-right text-[10px] mr-1"></i>About Us
                        </a>
                    </li>
                    <li>
                        <a href="contact.php" class="text-gray-600 hover:text-blue-600 transition flex items-center">
                            <i class="fas fa-chevron-right text-[10px] mr-1"></i>Contact Us
                        </a>
                    </li>
                    <li>
                        <a href="faq.php" class="text-gray-600 hover:text-blue-600 transition flex items-center">
                            <i class="fas fa-chevron-right text-[10px] mr-1"></i>FAQs
                        </a>
                    </li>
                    <li>
                        <a href="shipping.php" class="text-gray-600 hover:text-blue-600 transition flex items-center">
                            <i class="fas fa-chevron-right text-[10px] mr-1"></i>Shipping Info
                        </a>
                    </li>
                    <li>
                        <a href="returns.php" class="text-gray-600 hover:text-blue-600 transition flex items-center">
                            <i class="fas fa-chevron-right text-[10px] mr-1"></i>Returns Policy
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div>
                <h4 class="text-sm font-semibold text-gray-800 mb-3">Contact Info</h4>
                <ul class="space-y-1.5 text-xs">
                    <li class="flex items-start">
                        <i class="fas fa-map-marker-alt text-blue-600 mt-0.5 mr-1.5"></i>
                        <span class="text-gray-600">123 Tech Street<br>Manipal, Udupi, Karnataka 576104</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-phone-alt text-blue-600 mr-1.5"></i>
                        <span class="text-gray-600">+1 (234) 567-8900</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-envelope text-blue-600 mr-1.5"></i>
                        <span class="text-gray-600">support@techmart.com</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-clock text-blue-600 mr-1.5"></i>
                        <span class="text-gray-600">Mon - Fri: 9:00 AM - 6:00 PM</span>
                    </li>
                </ul>
            </div>

            <!-- Download App -->
            <div>
                <h4 class="text-sm font-semibold text-gray-800 mb-3">Download Our App</h4>
                <p class="text-xs text-gray-600 mb-2">Shop on the go with our mobile app.</p>
                <div class="space-y-2">
                    <a href="#" class="block">
                        <img src="assets/app-store.png" alt="Download on App Store" class="h-6">
                    </a>
                    <a href="#" class="block">
                        <img src="assets/google-play.png" alt="Get it on Google Play" class="h-6">
                    </a>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="border-t border-gray-200 pt-4">
            <div class="flex flex-wrap justify-center gap-3 mb-3">
                <img src="assets/payment/visa.png" alt="Visa" class="h-5">
                <img src="assets/payment/mastercard.png" alt="Mastercard" class="h-5">
                <img src="assets/payment/amex.png" alt="American Express" class="h-5">
                <img src="assets/payment/paypal.png" alt="PayPal" class="h-5">
                <img src="assets/payment/apple-pay.png" alt="Apple Pay" class="h-5">
                <img src="assets/payment/google-pay.png" alt="Google Pay" class="h-5">
            </div>
            <div class="text-center text-xs text-gray-600">
                <p>&copy; <?php echo date('Y'); ?> TechMart. All rights reserved.</p>
                <div class="flex justify-center space-x-3 mt-1.5">
                    <a href="privacy.php" class="hover:text-blue-600 transition">Privacy Policy</a>
                    <span class="text-gray-300">|</span>
                    <a href="terms.php" class="hover:text-blue-600 transition">Terms of Service</a>
                    <span class="text-gray-300">|</span>
                    <a href="sitemap.php" class="hover:text-blue-600 transition">Sitemap</a>
                </div>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
