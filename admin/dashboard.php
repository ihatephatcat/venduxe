<?php
// ─── Session & Auth ──────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';

require_role('admin');

// ─── Models ──────────────────────────────────────────────────────────────────
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/ProductModel.php';

// ─── Data ────────────────────────────────────────────────────────────────────
$userModel    = new UserModel($conn);
$orderModel   = new OrderModel($conn);
$productModel = new ProductModel($conn);

$totalUsers   = $userModel->countAll();
$totalOrders  = $orderModel->countAll();
$totalRevenue = $orderModel->getTotalRevenue();
$totalProducts= $productModel->countAll();

// ─── Flash ───────────────────────────────────────────────────────────────────
$flash = AuthController::getFlash();

// ─── Meta ────────────────────────────────────────────────────────────────────
$pageTitle = 'Admin Dashboard — Venduxe';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">

  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
</head>
<body>

<!-- ─── Sticky Header ───────────────────────────────────────────────────────── -->
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<!-- ─── Page Body ───────────────────────────────────────────────────────────── -->
<main class="site-main">
  <div class="dashboard-layout">

    <!-- ── Sidebar ─────────────────────────────────────────────────────────── -->
    <aside class="dashboard-sidebar">
      <p class="sidebar-heading">Admin Portal</p>

      <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="is-active">Metrics Overview</a>
        <a href="<?= BASE_URL ?>/admin/users.php">User Management</a>
      </nav>

      <div class="sidebar-user">
        <p class="sidebar-user__name"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="sidebar-user__role">Admin</p>
      </div>
    </aside>

    <!-- ── Dashboard Main ──────────────────────────────────────────────────── -->
    <main class="dashboard-main">

      <!-- Flash message -->
      <?php if ($flash): ?>
        <div class="alert alert--<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
          <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <!-- Header row -->
      <div class="dashboard-header">
        <div>
          <h1 class="dashboard-title">System Overview</h1>
          <p class="muted body-sm" style="margin-top:var(--sp-2);">High-level business metrics and system status.</p>
        </div>
      </div>

      <!-- ── Stat cards ─────────────────────────────────────────────────────── -->
      <div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">

        <div class="stat-card">
          <p class="stat-card__label">Total Revenue</p>
          <p class="stat-card__value">$<?= number_format((float)$totalRevenue, 2) ?></p>
          <p class="stat-card__delta">
            <span style="color:var(--clr-success);">Lifetime Value</span>
          </p>
        </div>

        <div class="stat-card">
          <p class="stat-card__label">Total Orders</p>
          <p class="stat-card__value"><?= number_format($totalOrders) ?></p>
          <p class="stat-card__delta">
            <span style="color:var(--clr-text);">System-wide</span>
          </p>
        </div>

        <div class="stat-card">
          <p class="stat-card__label">Total Users</p>
          <p class="stat-card__value"><?= number_format($totalUsers) ?></p>
          <p class="stat-card__delta">
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn-ghost">Manage users</a>
          </p>
        </div>
        
        <div class="stat-card">
          <p class="stat-card__label">Total Products</p>
          <p class="stat-card__value"><?= number_format($totalProducts) ?></p>
          <p class="stat-card__delta">
            <span style="color:var(--clr-text);">Catalog size</span>
          </p>
        </div>

      </div>

    </main>
    <!-- /.dashboard-main -->

    </div>
    <!-- /.dashboard-layout -->

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
