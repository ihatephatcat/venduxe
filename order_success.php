<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db_connect.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$pageTitle = 'Order Successful — Venduxe';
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
        .success-container {
            max-width: 600px;
            margin: var(--sp-16) auto;
            text-align: center;
            padding: var(--sp-12) var(--sp-6);
            background-color: var(--clr-surface);
            border: var(--border-thin);
        }
        .success-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background-color: rgba(90, 140, 80, 0.1);
            color: #4A7A3A;
            margin-bottom: var(--sp-6);
        }
        .success-title {
            font-family: var(--ff-display);
            font-size: var(--fs-2xl);
            margin-bottom: var(--sp-4);
        }
        .order-number {
            display: inline-block;
            margin-block: var(--sp-6);
            padding: var(--sp-3) var(--sp-6);
            background-color: var(--clr-bg-alt);
            border: 1px dashed rgba(0,0,0,0.1);
            font-size: var(--fs-lg);
            font-family: monospace;
            letter-spacing: 2px;
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="site-main">
    <div class="container">
        <div class="success-container">
            <div class="success-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
            
            <h1 class="success-title">Thank You for Your Order.</h1>
            <p class="muted" style="line-height: var(--lh-loose);">
                Your order has been successfully placed.<br>
                You have selected Cash on Delivery, so please have payment ready when your package arrives.
            </p>
            
            <div class="order-number">
                ORDER #<?= htmlspecialchars(str_pad((string)$orderId, 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?>
            </div>
            
            <div style="margin-top: var(--sp-8);">
                <a href="<?= BASE_URL ?>/index.php" class="btn-primary">Continue Shopping</a>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
