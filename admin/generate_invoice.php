<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/../config/db.php';

// Check admin authentication
check_admin_login();

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if (!$order_id) {
    die('Invalid request.');
}

// Fetch order and user details
$sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    die('Order not found.');
}

// Decode shipping address JSON
$shipping_address = json_decode($order['shipping_address'], true);

// Fetch order items
$sql = "SELECT oi.*, p.name as product_name, p.image_url FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $order['id']; ?> - TechMart</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; color: #222; }
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 0;
            border: 1px solid #888;
            width: 90%;
            max-width: 850px;
            box-shadow: 0 0 10px #eee;
            border-radius: 8px;
            position: relative;
        }
        .close {
            color: #aaa;
            position: absolute;
            right: 20px;
            top: 10px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .invoice-box { max-width: 800px; margin: auto; border: 1px solid #eee; padding: 30px; box-shadow: 0 0 10px #eee; }
        h1, h2 { text-align: center; }
        .details, .order-details { margin-bottom: 20px; }
        .details td { padding: 4px 8px; }
        .order-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .order-table th, .order-table td { border: 1px solid #ddd; padding: 8px; }
        .order-table th { background: #f7f7f7; }
        .total-row td { font-weight: bold; }
        .footer { text-align: center; font-size: 12px; color: #888; margin-top: 30px; }
        .show-invoice-btn { margin: 20px auto; display: block; padding: 10px 24px; background: #007bff; color: #fff; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        @media print {
            .no-print, .close { display: none !important; }
            body { margin: 0; }
            .modal-content { box-shadow: none; border: none; }
        }
    </style>
</head>
<body>
<div id="invoiceModal" class="modal" style="display: block;">
    <div class="modal-content">
        <span class="close no-print" onclick="closeInvoiceModal()">&times;</span>
        <div class="invoice-box">
            <h1>TechMart Invoice</h1>
            <h2>Thank you for shopping with TechMart!</h2>
            <hr>
            <table class="details">
                <tr><td colspan="2"><strong>Customer Details</strong></td></tr>
                <tr><td>Name:</td><td><?php echo htmlspecialchars($order['username']); ?></td></tr>
                <tr><td>Email:</td><td><?php echo htmlspecialchars($order['email']); ?></td></tr>
                <tr><td>Phone:</td><td><?php
                    echo isset($shipping_address['phone']) && $shipping_address['phone'] ? htmlspecialchars($shipping_address['phone']) : 'N/A';
                ?></td></tr>
                <tr><td>Address:</td><td><?php
                    echo isset($shipping_address['address']) ? htmlspecialchars($shipping_address['address']) :
                        ((isset($shipping_address['street']) ? htmlspecialchars($shipping_address['street']) . ', ' : '') .
                        (isset($shipping_address['city']) ? htmlspecialchars($shipping_address['city']) . ', ' : '') .
                        (isset($shipping_address['state']) ? htmlspecialchars($shipping_address['state']) . ', ' : '') .
                        (isset($shipping_address['zip']) ? htmlspecialchars($shipping_address['zip']) : ''));
                ?></td></tr>
            </table>
            <table class="order-details">
                <tr><td colspan="2"><strong>Order Details</strong></td></tr>
                <tr><td>Order ID:</td><td>#<?php echo $order['id']; ?></td></tr>
                <tr><td>Order Date:</td><td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td></tr>
            </table>
            <table class="order-table">
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
                <?php $total = 0; while ($item = $items->fetch_assoc()):
                    $line_total = $item['quantity'] * $item['price'];
                    $total += $line_total;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td style="text-align:center;"><?php echo $item['quantity']; ?></td>
                    <td style="text-align:right;">$<?php echo number_format($item['price'],2); ?></td>
                    <td style="text-align:right;">$<?php echo number_format($line_total,2); ?></td>
                </tr>
                <?php endwhile; ?>
                <tr class="total-row">
                    <td colspan="3" style="text-align:right;">Grand Total</td>
                    <td style="text-align:right;">$<?php echo number_format($total,2); ?></td>
                </tr>
            </table>
            <div class="footer">
                If you have any questions about your order, contact us at support@techmart.com<br>
                <button class="no-print" onclick="window.print()">Print</button>
            </div>
        </div>
    </div>
</div>
<script>
function showInvoiceModal() {
    document.getElementById('invoiceModal').style.display = 'block';
}
function closeInvoiceModal() {
    window.location.href = 'orders.php';
}
window.onload = function() {
    document.getElementById('invoiceModal').style.display = 'block';
};
window.onclick = function(event) {
    var modal = document.getElementById('invoiceModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>