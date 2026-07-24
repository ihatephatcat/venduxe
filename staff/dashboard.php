<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/OrderModel.php';

require_role('staff');

$orderModel = new OrderModel($conn);
$userId = (int) $_SESSION['user_id'];

// Handle POST request for status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'update_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');
    
    if ($orderId > 0 && in_array($newStatus, OrderModel::VALID_STATUSES, true)) {
        if ($orderModel->updateStatus($orderId, $newStatus)) {
            AuthController::setFlash('success', "Order #{$orderId} status updated to " . ucfirst($newStatus) . ".");
        } else {
            AuthController::setFlash('error', "Failed to update Order #{$orderId}.");
        }
    } else {
        AuthController::setFlash('error', "Invalid order or status.");
    }
    
    header('Location: ' . BASE_URL . '/staff/dashboard.php');
    exit;
}

$orders = $orderModel->getAllOrders();
$flash = AuthController::getFlash();

// Helper to colour-code statuses
function statusColor(string $s): string {
    return match($s) {
        'pending'    => 'color:#B8860B; background:rgba(184,134,11,0.1);', // DarkGoldenRod
        'processing' => 'color:#3A6BC8; background:rgba(58,107,200,0.1);', // Blue
        'shipped'    => 'color:#4A7A3A; background:rgba(90,140,80,0.1);',  // Green
        'delivered'  => 'color:#2E8B57; background:rgba(46,139,87,0.1);',  // SeaGreen
        'cancelled'  => 'color:#C0392B; background:rgba(192,57,43,0.1);',  // Red
        default      => 'color:var(--clr-text); background:var(--clr-bg-alt);'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Fulfillment — Venduxe</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: var(--sp-1) var(--sp-3);
            border-radius: var(--radius-pill);
            font-size: var(--fs-xs);
            font-weight: var(--fw-medium);
            letter-spacing: var(--ls-wide);
            text-transform: uppercase;
            white-space: nowrap;
        }
        .inline-form {
            display: flex;
            align-items: center;
            gap: var(--sp-2);
            flex-wrap: nowrap;
        }
        .inline-form .form-control {
            padding: var(--sp-2) var(--sp-3);
            font-size: var(--fs-xs);
            min-width: 120px;
        }
        .order-date {
            font-size: var(--fs-xs);
            color: var(--clr-text-muted);
            white-space: nowrap;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th {
            padding: var(--sp-4) var(--sp-5);
            text-transform: uppercase;
            font-size: var(--fs-xs);
            letter-spacing: var(--ls-widest);
            color: var(--clr-text-muted);
            border-bottom: var(--border-thin);
            font-weight: var(--fw-medium);
        }
        .table td {
            padding: var(--sp-5) var(--sp-5);
            vertical-align: middle;
            border-bottom: var(--border-thin);
        }
    </style>
</head>
<body>

<!-- ── Sticky Header ─────────────────────────────────────────────────────────── -->
<header class="site-header">
    <nav class="nav-container">
        <a href="<?= BASE_URL ?>/index.php" style="font-family:var(--ff-display);font-size:var(--fs-xl);letter-spacing:var(--ls-widest);font-weight:var(--fw-regular);">
            VENDUXE
        </a>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/index.php">View Shop</a></li>
            <li><a href="<?= BASE_URL ?>/logout.php">Sign Out</a></li>
        </ul>
    </nav>
</header>

<main class="site-main">
<div class="dashboard-layout">

    <!-- ══════════════════════════════════════════════ SIDEBAR ═══════ -->
    <aside class="dashboard-sidebar">
        <p class="sidebar-heading">Staff Panel</p>

        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>/staff/dashboard.php" class="is-active">Fulfillment</a>
        </nav>

        <div class="sidebar-user">
            <p class="sidebar-user__name"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="sidebar-user__role">Fulfillment Staff</p>
        </div>
    </aside>

    <!-- ══════════════════════════════════════════════ MAIN ══════════ -->
    <div class="dashboard-main">

        <?php if ($flash): ?>
        <div class="alert alert--<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"
             role="alert"
             style="margin-bottom:var(--sp-6);">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
        <?php endif; ?>

        <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:var(--sp-6);">
            <div>
                <h1 style="font-family:var(--ff-display); font-size:var(--fs-2xl); font-weight:var(--fw-regular);">Orders</h1>
                <p class="muted" style="margin-top:var(--sp-2);">Manage customer orders and update fulfillment status.</p>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:80px; text-align:left;">Order ID</th>
                        <th style="text-align:left;">Date</th>
                        <th style="text-align:left;">Customer</th>
                        <th style="text-align:right;">Amount</th>
                        <th style="text-align:center;">Current Status</th>
                        <th style="text-align:right;">Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:var(--sp-10) 0; color:var(--clr-text-muted);">
                            No orders found.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): 
                            $dt = new DateTime($order['created_at']);
                        ?>
                        <tr>
                            <td style="font-family:monospace; letter-spacing:1px; color:var(--clr-accent);">
                                #<?= htmlspecialchars(str_pad((string)$order['id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="order-date">
                                <?= $dt->format('M j, Y') ?><br>
                                <span style="font-size:0.9em; opacity:0.7;"><?= $dt->format('g:i A') ?></span>
                            </td>
                            <td>
                                <?= htmlspecialchars($order['customer_name'] ?? 'Guest', ENT_QUOTES, 'UTF-8') ?><br>
                                <span style="font-size:var(--fs-xs); color:var(--clr-text-muted);">
                                    <?= htmlspecialchars($order['customer_email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td style="text-align:right; font-weight:var(--fw-medium);">
                                $<?= number_format((float)$order['total_amount'], 2) ?>
                            </td>
                            <td style="text-align:center;">
                                <span class="status-badge" style="<?= statusColor($order['status']) ?>">
                                    <?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <form method="POST" class="inline-form" style="justify-content:flex-end;" action="<?= BASE_URL ?>/staff/dashboard.php">
                                    <input type="hidden" name="_action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                    <select name="status" class="form-control" required style="min-width:140px;">
                                        <?php foreach (OrderModel::VALID_STATUSES as $statusOpt): ?>
                                            <option value="<?= $statusOpt ?>" <?= $statusOpt === $order['status'] ? 'selected' : '' ?>>
                                                <?= ucfirst($statusOpt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-primary" style="padding:var(--sp-2) var(--sp-4); font-size:var(--fs-xs); margin-left:var(--sp-1);">
                                        Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
</main>
</body>
</html>
