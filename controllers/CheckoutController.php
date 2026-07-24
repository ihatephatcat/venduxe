<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/CartController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['_action'] ?? '') !== 'process_checkout') {
    header('Location: ' . BASE_URL . '/checkout.php');
    exit;
}

$items = CartController::getCartItems($conn);
if (empty($items)) {
    AuthController::setFlash('error', 'Your cart is empty.');
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

// 1. Gather Input
$customerName  = trim(filter_input(INPUT_POST, 'customer_name', FILTER_DEFAULT) ?: '');
$customerEmail = trim(filter_input(INPUT_POST, 'customer_email', FILTER_VALIDATE_EMAIL) ?: '');
$customerPhone = trim(filter_input(INPUT_POST, 'customer_phone', FILTER_DEFAULT) ?: '');
$address       = trim(filter_input(INPUT_POST, 'address', FILTER_DEFAULT) ?: '');
$city          = trim(filter_input(INPUT_POST, 'city', FILTER_DEFAULT) ?: '');
$postal        = trim(filter_input(INPUT_POST, 'postal_code', FILTER_DEFAULT) ?: '');

if (!$customerName || !$customerEmail || !$customerPhone || !$address || !$city || !$postal) {
    AuthController::setFlash('error', 'Please fill out all required shipping fields.');
    header('Location: ' . BASE_URL . '/checkout.php');
    exit;
}

// Format shipping address
$shippingAddress = "$address\n$city, $postal";

// Calculate Total
$subtotal = CartController::getTotal($conn);
$shipping = $subtotal > 0 ? 15.00 : 0.00;
$totalAmount = $subtotal + $shipping;

$userId = is_logged_in() ? (int)$_SESSION['user_id'] : null;

// 2. Transaction
$conn->begin_transaction();

try {
    // Insert Order
    $stmtOrder = $conn->prepare(
        'INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, total_amount, shipping_address, payment_method, status) 
         VALUES (?, ?, ?, ?, ?, ?, \'cod\', \'pending\')'
    );
    
    // Bind parameters (user_id can be NULL)
    // We cannot use 'i' for NULL with bind_param directly if it expects an integer type and we pass null, but PHP 8.1+ allows it. 
    // Wait, mysqli bind_param handles nulls if the variable is null.
    $stmtOrder->bind_param('isssds', $userId, $customerName, $customerEmail, $customerPhone, $totalAmount, $shippingAddress);
    $stmtOrder->execute();
    
    $orderId = (int)$conn->insert_id;
    $stmtOrder->close();

    // Insert Order Items
    $stmtItem = $conn->prepare(
        'INSERT INTO order_items (order_id, product_id, variant_id, quantity, price_at_time) 
         VALUES (?, ?, NULL, ?, ?)'
    );

    foreach ($items as $item) {
        $pId = $item['product_id'];
        $qty = $item['quantity'];
        $price = $item['price'];
        
        $stmtItem->bind_param('iiid', $orderId, $pId, $qty, $price);
        $stmtItem->execute();
    }
    $stmtItem->close();

    // Commit
    $conn->commit();

    // 3. Clear Cart & Redirect
    CartController::clear();
    header('Location: ' . BASE_URL . '/order_success.php?id=' . $orderId);
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    error_log("Checkout Error: " . $e->getMessage());
    AuthController::setFlash('error', 'Checkout failed: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/checkout.php');
    exit;
}
