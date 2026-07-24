<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/ProductModel.php';

require_role(['manager', 'admin']);

$productModel = new ProductModel($conn);
$products = $productModel->getAllProducts();
$flash = AuthController::getFlash();

function statusColor(string $s): string {
    return match($s) {
        'published' => 'color:#2E8B57; background:rgba(46,139,87,0.1);',
        'draft'     => 'color:#B8860B; background:rgba(184,134,11,0.1);',
        'archived'  => 'color:var(--clr-text-muted); background:var(--clr-bg-alt);',
        default     => 'color:var(--clr-text); background:var(--clr-bg-alt);'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard — Venduxe</title>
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
        .thumb-sm {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            background-color: var(--clr-bg-alt);
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: var(--sp-6);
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
        <p class="sidebar-heading">Manager Panel</p>

        <nav class="sidebar-nav">
            <a href="<?= BASE_URL ?>/admin/users.php">User Management</a>
            <a href="<?= BASE_URL ?>/manager/products.php" class="is-active">Products</a>
            <a href="#">Inventory</a>
        </nav>

        <div class="sidebar-user">
            <p class="sidebar-user__name"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="sidebar-user__role">Manager</p>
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

        <div class="header-actions">
            <div>
                <h1 style="font-family:var(--ff-display); font-size:var(--fs-2xl); font-weight:var(--fw-regular);">Products</h1>
                <p class="muted" style="margin-top:var(--sp-2);">Manage the product catalog and inventory.</p>
            </div>
            <a href="<?= BASE_URL ?>/manager/add_product.php" class="btn-primary">Add New Product</a>
        </div>

        <div class="table-wrapper" style="background:var(--clr-surface); border:var(--border-thin);">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:50px;"></th>
                        <th style="text-align:left;">Product</th>
                        <th style="text-align:left;">Category</th>
                        <th style="text-align:right;">Price</th>
                        <th style="text-align:center;">Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:var(--sp-10) 0; color:var(--clr-text-muted);">
                            No products found.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <?php 
                                $imgFilename = $p['featured_image_path'] ?? '';
                                $hasImage = !empty($imgFilename) && $imgFilename !== 'placeholder.png';
                                $imgSrc = (strpos($imgFilename, '/') !== false) 
                                            ? BASE_URL . $imgFilename 
                                            : BASE_URL . '/public/uploads/products/' . $imgFilename;
                                ?>
                                <?php if ($hasImage): ?>
                                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="Thumb" class="thumb-sm">
                                <?php else: ?>
                                    <div class="thumb-sm" style="display:flex; align-items:center; justify-content:center; color:var(--clr-accent-pale);">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="18" height="18" rx="1"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="color:var(--clr-text); font-weight:var(--fw-medium);">
                                    <?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>
                            <td class="muted">
                                <?= htmlspecialchars($p['category_name'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td style="text-align:right;">
                                $<?= number_format((float)$p['price'], 2) ?>
                            </td>
                            <td style="text-align:center;">
                                <span class="status-badge" style="<?= statusColor($p['status']) ?>">
                                    <?= htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td style="text-align:right;">
                                <a href="#" class="muted" style="font-size:var(--fs-xs); text-decoration:underline;">Edit</a>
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
