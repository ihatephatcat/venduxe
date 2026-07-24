<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/controllers/CartController.php';

$items = CartController::getCartItems($conn);
$subtotal = CartController::getTotal($conn);
$shipping = $subtotal > 0 ? 15.00 : 0.00;
$grandTotal = $subtotal + $shipping;
$flash = AuthController::getFlash();

$pageTitle = 'Shopping Cart — Venduxe';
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
        .cart-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: var(--sp-12);
            padding-block: var(--sp-12);
        }
        @media (min-width: 992px) {
            .cart-layout {
                grid-template-columns: 1fr 380px;
                align-items: start;
            }
        }
        .cart-items {
            display: flex;
            flex-direction: column;
            gap: var(--sp-6);
        }
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr;
            gap: var(--sp-6);
            padding-bottom: var(--sp-6);
            border-bottom: var(--border-thin);
        }
        .cart-item__image {
            width: 100%;
            aspect-ratio: 3/4;
            object-fit: cover;
            background-color: var(--clr-bg-alt);
        }
        .cart-item__details {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .cart-item__header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: var(--sp-4);
        }
        .cart-item__title {
            font-size: var(--fs-md);
            font-family: var(--ff-display);
            color: var(--clr-text);
            text-decoration: none;
            line-height: 1.2;
        }
        .cart-item__price {
            font-size: var(--fs-sm);
            color: var(--clr-text-muted);
            margin-top: var(--sp-1);
        }
        .cart-item__actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: var(--sp-4);
        }
        .qty-stepper {
            display: inline-flex;
            align-items: center;
            border: var(--border-thin);
            border-radius: var(--radius-sm);
            overflow: hidden;
        }
        .qty-stepper button {
            background: none;
            border: none;
            padding: var(--sp-2) var(--sp-3);
            color: var(--clr-text-muted);
            cursor: pointer;
            transition: color var(--duration-fast), background var(--duration-fast);
        }
        .qty-stepper button:hover {
            color: var(--clr-text);
            background: var(--clr-bg-alt);
        }
        .qty-stepper input {
            width: 40px;
            text-align: center;
            border: none;
            background: none;
            font-size: var(--fs-sm);
            font-weight: var(--fw-medium);
            color: var(--clr-text);
            pointer-events: none;
        }
        .cart-summary {
            background-color: var(--clr-surface);
            padding: var(--sp-8);
            border: var(--border-thin);
            position: sticky;
            top: var(--sp-8);
        }
        .cart-summary__row {
            display: flex;
            justify-content: space-between;
            margin-bottom: var(--sp-4);
            font-size: var(--fs-sm);
            color: var(--clr-text-muted);
        }
        .cart-summary__row--total {
            margin-top: var(--sp-6);
            padding-top: var(--sp-6);
            border-top: var(--border-thin);
            font-size: var(--fs-lg);
            font-family: var(--ff-display);
            color: var(--clr-text);
            margin-bottom: 0;
        }
        .empty-cart {
            text-align: center;
            padding-block: var(--sp-24);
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

        <div class="section-header" style="margin-top: var(--sp-12); margin-bottom: 0; border-bottom: none;">
            <h1 class="display-2">Your Cart</h1>
        </div>

        <?php if (empty($items)): ?>
            <div class="empty-cart">
                <p class="muted" style="margin-bottom: var(--sp-6);">Your shopping cart is currently empty.</p>
                <a href="<?= BASE_URL ?>/index.php" class="btn-primary">Return to Shop</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($items as $item): ?>
                        <div class="cart-item">
                            <?php 
                            $imgFilename = $item['image'] ?? '';
                            $hasImage = !empty($imgFilename) && $imgFilename !== 'placeholder.png';
                            $imgSrc = (strpos($imgFilename, '/') !== false) 
                                        ? BASE_URL . $imgFilename 
                                        : BASE_URL . '/public/uploads/products/' . $imgFilename;
                            ?>
                            <?php if ($hasImage): ?>
                                <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" class="cart-item__image">
                            <?php else: ?>
                                <div class="cart-item__image" style="display:flex;align-items:center;justify-content:center;color:var(--clr-accent-pale);">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="18" height="18" rx="1"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </div>
                            <?php endif; ?>
                            
                            <div class="cart-item__details">
                                <div class="cart-item__header">
                                    <div>
                                        <a href="<?= BASE_URL ?>/product.php?id=<?= $item['product_id'] ?>" class="cart-item__title">
                                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <p class="cart-item__price">$<?= number_format($item['price'], 2) ?></p>
                                    </div>
                                    <p class="cart-item__price" style="font-weight: var(--fw-medium); color: var(--clr-text);">
                                        $<?= number_format($item['line_total'], 2) ?>
                                    </p>
                                </div>
                                
                                <div class="cart-item__actions">
                                    <form method="POST" action="<?= BASE_URL ?>/controllers/CartController.php" style="display:flex; align-items:center; gap:var(--sp-4);">
                                        <input type="hidden" name="_action" value="update">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        
                                        <div class="qty-stepper">
                                            <button type="button" onclick="this.parentNode.querySelector('input').stepDown(); this.form.submit();" aria-label="Decrease quantity">-</button>
                                            <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="0" max="99" readonly>
                                            <button type="button" onclick="this.parentNode.querySelector('input').stepUp(); this.form.submit();" aria-label="Increase quantity">+</button>
                                        </div>
                                    </form>

                                    <form method="POST" action="<?= BASE_URL ?>/controllers/CartController.php">
                                        <input type="hidden" name="_action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                        <button type="submit" class="btn-ghost" style="padding:var(--sp-1) var(--sp-2); font-size:var(--fs-xs);">Remove</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-summary">
                    <h2 class="sidebar-heading" style="margin-bottom: var(--sp-6); font-size: var(--fs-md);">Order Summary</h2>
                    
                    <div class="cart-summary__row">
                        <span>Subtotal</span>
                        <span>$<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="cart-summary__row">
                        <span>Shipping</span>
                        <span>$<?= number_format($shipping, 2) ?></span>
                    </div>
                    
                    <div class="cart-summary__row cart-summary__row--total">
                        <span>Total</span>
                        <span>$<?= number_format($grandTotal, 2) ?> USD</span>
                    </div>

                    <a href="<?= BASE_URL ?>/checkout.php" class="btn-primary" style="width: 100%; margin-top: var(--sp-8); text-align: center;">Proceed to Checkout</a>
                    
                    <div style="margin-top: var(--sp-4); text-align: center;">
                        <a href="<?= BASE_URL ?>/index.php" class="muted" style="font-size: var(--fs-xs); text-decoration: underline;">Continue Shopping</a>
                    </div>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
