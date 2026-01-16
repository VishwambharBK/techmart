<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/cart_functions.php';

// Generate a random coupon code
function generateRandomCouponCode($length = 8) {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// Generate a random date within a range
function generateRandomDate($startDate, $endDate) {
    $timestamp = mt_rand(strtotime($startDate), strtotime($endDate));
    return date('Y-m-d', $timestamp);
}

// Example usage
$randomCouponCode = generateRandomCouponCode();
$randomValidFrom = generateRandomDate('2025-01-01', '2025-12-31');
$randomValidTo = generateRandomDate('2025-01-01', '2025-12-31');

// Use these values in your logic
// For example, when creating a new coupon
$stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, discount_value, valid_from, valid_to, status) VALUES (?, 'percentage', 10, ?, ?, 'active')");
$stmt->bind_param("sss", $randomCouponCode, $randomValidFrom, $randomValidTo);
$stmt->execute();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

// Get cart items
$cart = getCartItems();

// Redirect to cart if empty
if (empty($cart['items'])) {
    header('Location: cart.php');
    exit;
}

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$error_message = null;
$coupon_discount = 0;
$coupon_message = '';
$coupon_valid = false;

// Coupon code logic
if (isset($_POST['apply_coupon'])) {
    $coupon_code = trim($_POST['coupon_code'] ?? '');
    if ($coupon_code === '') {
        $coupon_message = 'Please enter a coupon code.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active'");
        $stmt->bind_param("s", $coupon_code);
        $stmt->execute();
        $coupon = $stmt->get_result()->fetch_assoc();
        if ($coupon) {
            // Check coupon date validity
            if ($coupon['valid_from'] !== null && strtotime($coupon['valid_from']) > strtotime(date('Y-m-d'))) {
                $coupon_message = 'This coupon is not valid yet. Valid from: ' . date('d M Y', strtotime($coupon['valid_from']));
            } elseif ($coupon['valid_to'] !== null && strtotime($coupon['valid_to']) < strtotime(date('Y-m-d'))) {
                $coupon_message = 'This coupon has expired. Was valid until: ' . date('d M Y', strtotime($coupon['valid_to']));
            } elseif ($coupon['valid_from'] !== null && $coupon['valid_to'] !== null && strtotime($coupon['valid_to']) < strtotime($coupon['valid_from'])) {
                $coupon_message = 'This coupon has invalid date range.';
            } elseif ($cart['total'] < $coupon['min_order_amount']) {
                $coupon_message = 'Order does not meet minimum amount for this coupon.';
            } elseif ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
                $coupon_message = 'Coupon usage limit reached.';
            } else {
                // Calculate discount
                if ($coupon['discount_type'] === 'percentage') {
                    $discount = ($cart['total'] * $coupon['discount_value']) / 100;
                    if ($coupon['max_discount'] !== null && $discount > $coupon['max_discount']) {
                        $discount = $coupon['max_discount'];
                    }
                } else {
                    $discount = $coupon['discount_value'];
                }
                $coupon_discount = min($discount, $cart['total']);
                $coupon_message = 'Coupon applied successfully!';
                $coupon_valid = true;
                // Increment the used count, deactivate the coupon, and delete from user_coupons
                $stmt = $conn->prepare("UPDATE coupons SET used_count = used_count + 1, status = 'inactive' WHERE code = ?");
                $stmt->bind_param("s", $coupon_code);
                $stmt->execute();
                
                // Delete the coupon from user_coupons table
                $delete_stmt = $conn->prepare("DELETE FROM user_coupons WHERE user_id = ? AND coupon_code = ?");
                $delete_stmt->bind_param("is", $_SESSION['user_id'], $coupon_code);
                $delete_stmt->execute();
            }
        } else {
            $coupon_message = 'Invalid or expired coupon code.';
        }
    }
}

// Initialize Razorpay order if needed
if (isset($_POST['create_razorpay_order'])) {
    require_once 'config/razorpay.php';
    require_once 'vendor/autoload.php';
    
    $api = new Razorpay\Api\Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

    // Ensure there's an order to associate with
    $conn->begin_transaction();
    // Calculate final total amount after coupon discount
    $final_total = $cart['total'] - $coupon_discount;
    $stmt = $conn->prepare("
        INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, status) 
        VALUES (?, ?, ?, 'online', 'awaiting_payment')
    ");
    $shipping_address = json_encode($_POST);
    $stmt->bind_param("ids", $_SESSION['user_id'], $final_total, $shipping_address);
    $stmt->execute();
    
    $order_id = $stmt->insert_id;
    $conn->commit();

    // Create Razorpay Order
    $order = $api->order->create([
        'receipt' => (string)$order_id,
        'amount' => $final_total * 100, // Amount in paise
        'currency' => RAZORPAY_CURRENCY,
        'payment_capture' => 1
    ]);

    echo json_encode(['id' => $order->id]);
    exit;
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->begin_transaction();
        
        // For online payment, verify payment status
        if (isset($_POST['payment_method']) && $_POST['payment_method'] === 'online') {
            if (!isset($_POST['razorpay_payment_id'], $_POST['razorpay_order_id'], $_POST['razorpay_signature'])) {
                throw new Exception('Payment verification required for online payment');
            }
            
            // Verify payment signature
            $signature = hash_hmac('sha256', $_POST['razorpay_order_id'] . '|' . $_POST['razorpay_payment_id'], RAZORPAY_KEY_SECRET);
            if ($signature !== $_POST['razorpay_signature']) {
                throw new Exception('Invalid payment signature');
            }
        }
        
        // Validate required fields
        $required_fields = ['name', 'email', 'address', 'city', 'pincode', 'phone'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }
        
        // Validate phone and pincode
        if (!preg_match("/^[0-9]{10}$/", $_POST['phone'])) {
            throw new Exception("Invalid phone number");
        }
        if (!preg_match("/^[0-9]{6}$/", $_POST['pincode'])) {
            throw new Exception("Invalid PIN code");
        }
        
        // Create shipping address
        $shipping_address = json_encode([
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'address' => $_POST['address'],
            'city' => $_POST['city'],
            'pincode' => $_POST['pincode'],
            'phone' => $_POST['phone']
        ]);
        
        $user_id = $_SESSION['user_id'];
        $coupon_code = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';
        $coupon_discount_to_apply = 0;
        $coupon_code_to_apply = $coupon_code;
        $coupon_discount_to_apply = $coupon_discount;
        if ($coupon_code !== '') {
            // Validate coupon again for order submission
            $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active'");
            $stmt->bind_param("s", $coupon_code);
            $stmt->execute();
            $coupon = $stmt->get_result()->fetch_assoc();
            if ($coupon) {
                // Check if the coupon is expired
                if (strtotime($coupon['valid_to']) < strtotime(date('Y-m-d'))) {
                    $coupon_message = 'Coupon code is expired.';
                } elseif ($cart['total'] < $coupon['min_order_amount']) {
                    $coupon_message = 'Order does not meet minimum amount for this coupon.';
                } elseif ($coupon['usage_limit'] !== null && $coupon['used_count'] >= $coupon['usage_limit']) {
                    $coupon_message = 'Coupon usage limit reached.';
                } else {
                    // Calculate discount
                    if ($coupon['discount_type'] === 'percentage') {
                        $discount = ($cart['total'] * $coupon['discount_value']) / 100;
                        if ($coupon['max_discount'] !== null && $discount > $coupon['max_discount']) {
                            $discount = $coupon['max_discount'];
                        }
                    } else {
                        $discount = $coupon['discount_value'];
                    }
                    $coupon_discount = min($discount, $cart['total']);
                    $coupon_message = 'Coupon applied successfully!';
                    $coupon_valid = true;
                    // Increment the used count and deactivate the coupon
                    $stmt = $conn->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
                    $stmt->bind_param("s", $coupon_code);
                    $stmt->execute();
                }
            } else {
                $coupon_message = 'Invalid or expired coupon code.';
            }
        }
        $total_amount = $cart['total'] - $coupon_discount;
        $payment_method = $_POST['payment_method'] ?? '';
        // Validate payment method
        if (!in_array($payment_method, ['cod', 'online'])) {
            throw new Exception("Invalid payment method");
        }
        // Create order
        $status = $payment_method === 'cod' ? 'pending' : 'awaiting_payment';
        $stmt = $conn->prepare("
            INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, status, coupon_code, coupon_discount) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("idssssd", $user_id, $total_amount, $shipping_address, $payment_method, $status, $coupon_code_to_apply, $coupon_discount_to_apply);
        if (!$stmt->execute()) {
            throw new Exception("Failed to create order");
        }
        $order_id = $stmt->insert_id;
        
        // Always assign a coupon code to the user for this order
        if (true) { // Always assign a coupon after every order
            // Select a random active coupon code
            $coupon_stmt = $conn->prepare("SELECT code FROM coupons WHERE status = 'active' ORDER BY RAND() LIMIT 1");
            $coupon_stmt->execute();
            $coupon_result = $coupon_stmt->get_result();
            if ($coupon_row = $coupon_result->fetch_assoc()) {
                $assigned_coupon_code = $coupon_row['code'];
                $valid_from = date('Y-m-d'); // Set valid from to current date
                $valid_to = date('Y-m-d', strtotime('+5 weeks')); // Set valid to 5 weeks from now
                // Update coupon validity dates
                $update_coupon_stmt = $conn->prepare("UPDATE coupons SET valid_from = ?, valid_to = ? WHERE code = ?");
                $update_coupon_stmt->bind_param("sss", $valid_from, $valid_to, $assigned_coupon_code);
                $update_coupon_stmt->execute();
                // Insert into user_coupons table
                $insert_coupon_stmt = $conn->prepare("INSERT INTO user_coupons (user_id, coupon_code, order_id) VALUES (?, ?, ?)");
                $insert_coupon_stmt->bind_param("isi", $user_id, $assigned_coupon_code, $order_id);
                $insert_coupon_stmt->execute();
            }
        }
        
        // Add order items and update stock
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $update_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
        
        foreach ($cart['items'] as $item) {
            // Add order item
            $stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
            if (!$stmt->execute()) {
                throw new Exception("Failed to add order item");
            }
            
            // Update stock
            $update_stock->bind_param("iii", $item['quantity'], $item['id'], $item['quantity']);
            if (!$update_stock->execute() || $update_stock->affected_rows === 0) {
                throw new Exception("Not enough stock available for " . $item['name']);
            }
        }
        
        // Clear cart and commit transaction
        clearCart();
        $conn->commit();
        
        // Redirect to order confirmation
        header("Location: order_confirmation.php?id=$order_id");
        exit;
        
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - TechMart</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-gray-50 min-h-full flex flex-col">
    <?php include 'includes/header.php'; ?>

    <main class="flex-grow">
        <div class="container mx-auto px-4 py-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Checkout</h1>

            <?php if (isset($error_message)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-8">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700"><?php echo htmlspecialchars($error_message); ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Order Summary -->
                <div>
                    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Order Summary</h2>
                        <div class="divide-y">
                            <?php if (!empty($cart['items'])): ?>
                                <?php foreach ($cart['items'] as $item): ?>
                                    <div class="py-4 flex items-center">
                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                                             class="w-16 h-16 object-cover rounded">
                                        <div class="ml-4 flex-1">
                                            <h3 class="text-sm font-medium text-gray-800">
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </h3>
                                            <p class="text-sm text-gray-600">
                                                ₹<?php echo number_format($item['price'], 2); ?> × <?php echo $item['quantity']; ?>
                                            </p>
                                        </div>
                                        <span class="text-sm font-medium text-gray-800">
                                            ₹<?php echo number_format($item['subtotal'], 2); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="border-t pt-4 mt-4">
                            <form method="POST" class="flex items-center mb-4" id="coupon-form">
                                <input type="text" name="coupon_code" placeholder="Enter coupon code" class="w-1/2 rounded-l-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500 px-4 py-2" value="<?php echo isset($_POST['coupon_code']) ? htmlspecialchars($_POST['coupon_code']) : ''; ?>">
                                <button type="submit" name="apply_coupon" class="bg-blue-600 text-white px-4 py-2 rounded-r-lg hover:bg-blue-700 transition">Apply</button>
                            </form>
                            <?php if (isset($coupon_message)): ?>
                                <div class="text-sm mb-2 <?php echo $coupon_valid ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo htmlspecialchars($coupon_message); ?>
                                </div>
                            <?php endif; ?>
                            <div class="flex justify-between text-sm text-gray-600 mb-2">
                                <span>Subtotal</span>
                                <span>₹<?php echo number_format($cart['total'], 2); ?></span>
                            </div>
                            <?php if (!empty($coupon_discount)): ?>
                            <div class="flex justify-between text-sm text-green-600 mb-2">
                                <span>Coupon Discount</span>
                                <span>-₹<?php echo number_format($coupon_discount, 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="flex justify-between text-sm text-gray-600 mb-4">
                                <span>Shipping</span>
                                <span>Free</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold text-gray-800">
                                <span>Total</span>
                                <span>₹<?php echo number_format($cart['total'] - ($coupon_discount ?? 0), 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Checkout Form -->
                <div>
                    <form method="POST" class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Shipping Information</h2>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($user['username']); ?>" required
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                                <textarea name="address" required rows="3"
                                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"></textarea>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                                    <input type="text" name="city" required
                                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">PIN Code</label>
                                    <input type="text" name="pincode" required pattern="[0-9]{6}"
                                           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                <input type="tel" name="phone" required pattern="[0-9]{10}"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <div class="mt-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Payment Method</h3>
                            <div class="space-y-3">
                                <label class="flex items-center">
                                    <input type="radio" name="payment_method" value="cod" checked
                                           class="text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2">Cash on Delivery</span>
                                </label>
                                <label class="flex items-center opacity-50 cursor-not-allowed">
                                    <input type="radio" name="payment_method" value="online"
                                           class="text-blue-600 focus:ring-blue-500" disabled>
                                    <span class="ml-2">Pay Online (Razorpay)-coming soon</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-blue-600 text-white px-6 py-3 rounded-lg mt-6 hover:bg-blue-700 transition">
                            Place Order
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.querySelector('form').addEventListener('submit', async function(e) {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    
    if (paymentMethod === 'online') {
        e.preventDefault();
        
        try {
            // Step 1: Create Razorpay order on server
            const orderResponse = await fetch('checkout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'create_razorpay_order=true'
            });

            const orderData = await orderResponse.json();
            if (!orderResponse.ok) throw new Error('Failed to create Razorpay order');

            // Step 2: Initialize Razorpay payment
            const options = {
                key: '<?php echo RAZORPAY_KEY_ID; ?>', 
                amount: <?php echo $cart['total'] * 100; ?>,
                currency: '<?php echo RAZORPAY_CURRENCY; ?>',
                order_id: orderData.id,
                name: 'TechMart',
                description: 'Purchase Payment',
                handler: async function (response) {
                    try {
                        // Step 3: Verify payment on server
                        const verifyResponse = await fetch('ajax/process_payment.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                razorpay_payment_id: response.razorpay_payment_id,
                                razorpay_order_id: response.razorpay_order_id,
                                razorpay_signature: response.razorpay_signature
                            })
                        });

                        const result = await verifyResponse.json();
                        if (!verifyResponse.ok || !result.success) throw new Error(result.error || 'Payment verification failed');

                        // Step 4: Add payment details to form and submit
                        const paymentFields = [
                            { name: 'razorpay_payment_id', value: response.razorpay_payment_id },
                            { name: 'razorpay_order_id', value: response.razorpay_order_id },
                            { name: 'razorpay_signature', value: response.razorpay_signature }
                        ];

                        paymentFields.forEach(field => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = field.name;
                            input.value = field.value;
                            document.querySelector('form').appendChild(input);
                        });
                        
                        document.querySelector('form').submit();
                    } catch (error) {
                        alert('Payment verification failed: ' + error.message);
                    }
                },
                prefill: {
                    name: '<?php echo htmlspecialchars($user["username"]); ?>',
                    email: '<?php echo htmlspecialchars($user["email"]); ?>'
                },
                theme: {
                    color: '#2563EB'
                }
            };

            const rzp = new Razorpay(options);
            rzp.open();
        } catch (error) {
            console.error('Error initializing payment:', error);
            alert('An error occurred while processing your payment.');
        }
    }
});
</script>

</body>
</html>
<input type="hidden" name="coupon_code" value="<?php echo isset($_POST['coupon_code']) ? htmlspecialchars($_POST['coupon_code']) : ''; ?>">
</form>
</div>
