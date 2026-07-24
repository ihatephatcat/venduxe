<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/controllers/CartController.php';

$items = CartController::getCartItems($conn);
if (empty($items)) {
    AuthController::setFlash('info', 'Your cart is empty. Please add items before checking out.');
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$subtotal = CartController::getTotal($conn);
$shipping = $subtotal > 0 ? 15.00 : 0.00;
$grandTotal = $subtotal + $shipping;
$flash = AuthController::getFlash();

$pageTitle = 'Checkout — Venduxe';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        .checkout-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: var(--sp-12);
            padding-block: var(--sp-12);
        }
        @media (min-width: 992px) {
            .checkout-layout {
                grid-template-columns: 1fr 420px;
                align-items: start;
            }
        }
        .checkout-form {
            background-color: var(--clr-surface);
            padding: var(--sp-8);
            border: var(--border-thin);
        }
        .form-section-title {
            font-family: var(--ff-display);
            font-size: var(--fs-xl);
            margin-bottom: var(--sp-6);
            padding-bottom: var(--sp-4);
            border-bottom: var(--border-thin);
        }
        .order-summary {
            background-color: var(--clr-bg-alt);
            padding: var(--sp-8);
            position: sticky;
            top: var(--sp-8);
        }
        .summary-item {
            display: flex;
            align-items: center;
            gap: var(--sp-4);
            margin-bottom: var(--sp-4);
            padding-bottom: var(--sp-4);
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .summary-item__image {
            width: 60px;
            height: 80px;
            object-fit: cover;
            background-color: var(--clr-surface);
        }
        .summary-item__details {
            flex: 1;
        }
        .summary-item__title {
            font-weight: var(--fw-medium);
            margin-bottom: var(--sp-1);
        }
        .summary-item__price {
            font-size: var(--fs-sm);
            color: var(--clr-text-muted);
        }
        .summary-totals {
            margin-top: var(--sp-6);
        }
        .summary-totals__row {
            display: flex;
            justify-content: space-between;
            margin-bottom: var(--sp-2);
            font-size: var(--fs-sm);
            color: var(--clr-text-muted);
        }
        .summary-totals__row--grand {
            margin-top: var(--sp-4);
            padding-top: var(--sp-4);
            border-top: 1px solid rgba(0,0,0,0.1);
            font-size: var(--fs-lg);
            font-family: var(--ff-display);
            color: var(--clr-text);
            font-weight: var(--fw-medium);
        }
        .payment-method {
            margin-top: var(--sp-6);
            padding: var(--sp-4);
            background-color: rgba(168,152,128,0.1);
            border: 1px solid rgba(168,152,128,0.3);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            gap: var(--sp-3);
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="site-main">
    <div class="container">
        
        <?php if ($flash): ?>
        <div class="alert alert--<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="alert" style="margin-top:var(--sp-8);">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <div class="checkout-layout">
            <!-- Checkout Form -->
            <div class="checkout-form">
                <h1 class="form-section-title">Shipping Details</h1>
                
                <form action="<?= BASE_URL ?>/controllers/CheckoutController.php" method="POST" class="form" style="gap: var(--sp-5);">
                    <input type="hidden" name="_action" value="process_checkout">
                    
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="customer_name" class="form-control" required 
                               value="<?= is_logged_in() ? htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES) : '' ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="customer_email" class="form-control" required
                                   value="<?= is_logged_in() ? htmlspecialchars($_SESSION['user_email'] ?? '', ENT_QUOTES) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="customer_phone" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: var(--sp-4);">
                        <label class="form-label">Street Address *</label>
                        <input type="text" name="address" class="form-control" required placeholder="House number and street name">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">City *</label>
                            <input type="text" name="city" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Postal Code *</label>
                            <input type="text" name="postal_code" class="form-control" required>
                        </div>
                    </div>
                    
                    <h2 class="form-section-title" style="margin-top: var(--sp-8); font-size: var(--fs-lg);">Payment Method</h2>
                    <div class="payment-method">
                        <input type="radio" id="payment_cod" name="payment_method" value="cod" checked readonly style="pointer-events:none;">
                        <label for="payment_cod" style="font-weight: var(--fw-medium);">Cash on Delivery (COD)</label>
                    </div>
                    <p class="muted" style="font-size: var(--fs-xs); margin-top: var(--sp-2);">Pay with cash upon delivery of your order.</p>
                    
                    <button type="submit" class="btn-primary btn--lg" style="width: 100%; margin-top: var(--sp-8);">Complete Order</button>
                </form>
            </div>

            <!-- Order Summary Sidebar -->
            <aside class="order-summary">
                <h2 class="sidebar-heading" style="margin-bottom: var(--sp-6);">Order Summary</h2>
                
                <div style="max-height: 400px; overflow-y: auto; margin-bottom: var(--sp-6);">
                    <?php foreach ($items as $item): ?>
                        <div class="summary-item">
                            <img src="<?= htmlspecialchars($item['image'] ?: 'placeholder.png', ENT_QUOTES, 'UTF-8') ?>" alt="" class="summary-item__image">
                            <div class="summary-item__details">
                                <p class="summary-item__title"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="summary-item__price">Qty: <?= $item['quantity'] ?></p>
                            </div>
                            <p class="summary-item__price" style="font-weight: var(--fw-medium); color: var(--clr-text);">
                                $<?= number_format($item['line_total'], 2) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-totals">
                    <div class="summary-totals__row">
                        <span>Subtotal</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-totals__row">
                        <span>Shipping</span>
                        <span>$<?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="summary-totals__row summary-totals__row--grand">
                        <span>Total to Pay</span>
                        <span>$<?= number_format($grandTotal, 2) ?> USD</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
