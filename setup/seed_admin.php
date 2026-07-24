<?php
declare(strict_types=1);

/**
 * seed_admin.php — Venduxe
 *
 * One-time database seeder to create the initial admin account.
 * Run via browser: http://localhost/venduxe/seed_admin.php
 * DELETE THIS FILE after seeding is confirmed.
 */

// ── Safety guard: only run from CLI or localhost ──────────────────────────────
$allowedHosts = ['localhost', '127.0.0.1', '::1'];
$remoteAddr   = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddr, $allowedHosts, true) && PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Access denied. This script may only be run from localhost.');
}

require_once __DIR__ . '/config/db_connect.php';

$email = 'admin@venduxe.local';
$name = 'System Administrator';
$password = 'Admin123!';
$role = 'admin';

// Check if already exists
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    die("Admin account ($email) already exists.");
}
$stmt->close();

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare('INSERT INTO users (name, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
$stmt->bind_param('ssss', $name, $email, $hash, $role);

if ($stmt->execute()) {
    echo "Successfully seeded superadmin account.<br>";
    echo "Email: <strong>$email</strong><br>";
    echo "Password: <strong>$password</strong><br><br>";
    echo "<strong>IMPORTANT:</strong> Please delete this file immediately.";
} else {
    echo "Error creating admin account: " . $conn->error;
}
$stmt->close();
