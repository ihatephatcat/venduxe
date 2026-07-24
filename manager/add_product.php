<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/ProductModel.php';

require_role(['manager', 'admin']);

$productModel = new ProductModel($conn);
$categories = $productModel->getAllCategories();
$flash = AuthController::getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product — Venduxe Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        .form-section {
            background: var(--clr-surface);
            padding: var(--sp-8);
            border: var(--border-thin);
            margin-bottom: var(--sp-6);
        }
        .form-section-title {
            font-family: var(--ff-display);
            font-size: var(--fs-lg);
            margin-bottom: var(--sp-6);
            padding-bottom: var(--sp-4);
            border-bottom: var(--border-thin);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: var(--sp-6);
        }
        @media (min-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
            .full-width {
                grid-column: 1 / -1;
            }
        }
        .file-input-wrapper {
            border: 2px dashed var(--clr-border);
            padding: var(--sp-8);
            text-align: center;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: border-color var(--duration-fast);
        }
        .file-input-wrapper:hover {
            border-color: var(--clr-text);
        }
        .file-input-wrapper input[type="file"] {
            display: none;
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
            <a href="<?= BASE_URL ?>/manager/products.php" class="is-active">Products</a>
            <a href="#">Inventory</a>
        </nav>

        <div class="sidebar-user">
            <p class="sidebar-user__name"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <p class="sidebar-user__role">Stock Manager</p>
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

        <div style="margin-bottom:var(--sp-6);">
            <a href="<?= BASE_URL ?>/manager/products.php" class="muted" style="font-size:var(--fs-sm); display:inline-flex; align-items:center; gap:var(--sp-2);">
                &larr; Back to Products
            </a>
            <h1 style="font-family:var(--ff-display); font-size:var(--fs-2xl); font-weight:var(--fw-regular); margin-top:var(--sp-4);">Add New Product</h1>
        </div>

        <form action="<?= BASE_URL ?>/controllers/ProductController.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="_action" value="create_product">

            <div class="form-section">
                <h2 class="form-section-title">Basic Details</h2>
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="title" class="form-label">Product Name *</label>
                        <input type="text" id="title" name="title" class="form-control" required placeholder="e.g. Double Gauze Oversized Shirt">
                    </div>
                    
                    <div class="form-group">
                        <label for="price" class="form-label">Price (USD) *</label>
                        <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" required placeholder="185.00">
                    </div>

                    <div class="form-group">
                        <label for="category_id" class="form-label">Category *</label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select Category...</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>">
                                    <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?> (<?= ucfirst($c['gender']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="5" placeholder="Product details, fabric, and care instructions..."></textarea>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2 class="form-section-title">Product Image</h2>
                <p class="muted" style="font-size:var(--fs-sm); margin-bottom:var(--sp-4);">Upload a high-quality featured image (JPEG, PNG, WEBP).</p>
                
                <label class="file-input-wrapper" for="product_image" id="drop-zone">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom:var(--sp-3); opacity:0.6;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                    <p class="form-label" style="margin-bottom:0;" id="file-name-display">Click to browse or drag image here</p>
                    <input type="file" id="product_image" name="product_image" accept="image/*" required>
                </label>
            </div>

            <div style="text-align:right;">
                <button type="submit" class="btn-primary" style="padding:var(--sp-3) var(--sp-8);">Save Product</button>
            </div>
        </form>

    </div>
</div>
</main>

<script>
    // Simple script to show selected file name
    const fileInput = document.getElementById('product_image');
    const fileNameDisplay = document.getElementById('file-name-display');

    fileInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
            fileNameDisplay.textContent = this.files[0].name;
            fileNameDisplay.style.color = 'var(--clr-text)';
        } else {
            fileNameDisplay.textContent = 'Click to browse or drag image here';
            fileNameDisplay.style.color = '';
        }
    });
</script>
</body>
</html>
