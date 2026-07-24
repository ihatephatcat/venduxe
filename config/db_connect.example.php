<?php
declare(strict_types=1);

/**
 * Database Connection Example — Venduxe
 * Copy this file to 'db_connect.php' and update the credentials
 * to match your local or production database environment.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'luxury_apparel_db');
define('DB_PORT', 3306);

/**
 * BASE_URL — subfolder prefix for all root-relative URLs.
 * Set to '' (empty string) if the app runs at document root.
 * Set to '/venduxe' for http://localhost/venduxe/ on XAMPP.
 */
define('BASE_URL', '/venduxe');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // In production, log this error instead of exposing it.
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed. Please try again later.'
    ]));
}
