<?php
// ─── Session & Auth ──────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';

require_role(['admin', 'manager']);

// ─── Models ──────────────────────────────────────────────────────────────────
require_once __DIR__ . '/../models/UserModel.php';
$userModel = new UserModel($conn);

// ─── Handle POST Requests ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_internal_user') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';
        
        if ($role === 'admin' && $_SESSION['role'] !== 'admin') {
            AuthController::setFlash('error', 'Only Admins can create new Admin accounts.');
        } elseif ($name === '' || $email === '' || $password === '' || $role === '') {
            AuthController::setFlash('error', 'All fields are required to create a user.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            AuthController::setFlash('error', 'Invalid email address format.');
        } elseif ($userModel->emailExists($email)) {
            AuthController::setFlash('error', 'That email is already registered.');
        } else {
            $newId = $userModel->createInternalUser($name, $email, $password, $role);
            if ($newId !== false) {
                AuthController::setFlash('success', "User '{$name}' created with role '{$role}'.");
            } else {
                AuthController::setFlash('error', 'Failed to create internal user.');
            }
        }
        
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    } elseif ($action === 'toggle_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        
        if ($userId > 0) {
            if ($userModel->toggleActive($userId)) {
                AuthController::setFlash('success', 'User status updated successfully.');
            } else {
                AuthController::setFlash('error', 'Failed to update user status.');
            }
        } else {
            AuthController::setFlash('error', 'Invalid user ID.');
        }
        
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }
}

// ─── Data ────────────────────────────────────────────────────────────────────
$users = $userModel->getAllUsers();

// ─── Flash ───────────────────────────────────────────────────────────────────
$flash = AuthController::getFlash();

// ─── Meta ────────────────────────────────────────────────────────────────────
$pageTitle = 'User Management — Admin Portal';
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
  <style>
    .badge--customer { background: #e0e7ff; color: #3730a3; }
    .badge--staff    { background: #dcfce7; color: #166534; }
    .badge--manager  { background: #fef08a; color: #854d0e; }
    .badge--admin    { background: #fee2e2; color: #991b1b; }
  </style>
</head>
<body>

<?php require_once __DIR__ . '/../includes/header.php'; ?>

<!-- ─── Page Body ───────────────────────────────────────────────────────────── -->
<main class="site-main">
  <div class="dashboard-layout">

    <!-- ── Sidebar ─────────────────────────────────────────────────────────── -->
    <aside class="dashboard-sidebar">
      <p class="sidebar-heading"><?= ucfirst($_SESSION['role']) ?> Portal</p>

      <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/<?= $_SESSION['role'] ?>/dashboard.php">Metrics Overview</a>
        <a href="<?= BASE_URL ?>/admin/users.php" class="is-active">User Management</a>
      </nav>

      <div class="sidebar-user">
        <p class="sidebar-user__name"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="sidebar-user__role"><?= ucfirst($_SESSION['role']) ?></p>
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
          <h1 class="dashboard-title">User Management</h1>
          <p class="muted body-sm" style="margin-top:var(--sp-2);">Manage all users and assign roles.</p>
        </div>
        <button type="button" onclick="document.getElementById('modal-create-user').classList.add('is-open')" class="btn-primary btn--sm">
            Create Internal User
        </button>
      </div>

      <!-- ── User Table ─────────────────────────────────────────────────────── -->
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Joined Date</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?= (int)$u['id'] ?></td>
                <td>
                  <strong style="color:var(--clr-text); font-weight:var(--fw-medium);">
                      <?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?>
                  </strong>
                </td>
                <td class="muted"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                  <span class="badge badge--<?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?>" style="border-radius: 2px;">
                    <?= ucfirst(htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8')) ?>
                  </span>
                </td>
                <td class="muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td style="text-align:right;">
                    <form method="POST" action="<?= BASE_URL ?>/admin/users.php" style="display:inline-block;">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <?php if ((int)$u['is_active'] === 1): ?>
                            <button type="submit" class="btn-primary btn--sm" style="background:#dcfce7;color:#166534;border-color:#dcfce7;" title="Click to deactivate">Active</button>
                        <?php else: ?>
                            <button type="submit" class="btn-secondary btn--sm" style="background:#f3f4f6;color:#374151;border-color:#f3f4f6;" title="Click to activate">Inactive</button>
                        <?php endif; ?>
                    </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:var(--sp-8); color:var(--clr-muted);">No users found.</td>
                </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </main>
    <!-- /.dashboard-main -->

    </div>
    <!-- /.dashboard-layout -->

<!-- ─── Create Internal User Modal ────────────────────────────────────────── -->
<div class="modal-overlay" id="modal-create-user" role="dialog" aria-modal="true" aria-labelledby="modal-create-user-title">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modal-create-user-title" class="heading-4">Create Internal User</h2>
            <button type="button" class="btn-icon" onclick="document.getElementById('modal-create-user').classList.remove('is-open')" aria-label="Close modal">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/admin/users.php">
            <input type="hidden" name="action" value="create_internal_user">
            
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="add-name">Full Name</label>
                    <input class="form-control" type="text" id="add-name" name="name" required placeholder="e.g. Jane Doe">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="add-email">Email Address</label>
                    <input class="form-control" type="email" id="add-email" name="email" required placeholder="name@venduxe.local">
                </div>
                
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--sp-4);">
                    <div>
                        <label class="form-label" for="add-password">Password</label>
                        <input class="form-control" type="password" id="add-password" name="password" required minlength="8" placeholder="At least 8 chars">
                    </div>
                    <div>
                        <label class="form-label" for="add-role">System Role</label>
                        <select id="add-role" name="role" class="form-control" required>
                            <option value="">Select a role...</option>
                            <option value="staff">Staff (Fulfillment)</option>
                            <option value="manager">Manager (Products)</option>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <option value="admin">Admin (System)</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="document.getElementById('modal-create-user').classList.remove('is-open')">Cancel</button>
                <button type="submit" class="btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
