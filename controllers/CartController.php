<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/AuthController.php';

/**
 * CartController
 *
 * Manages the session-based shopping cart for all users (guests and logged-in).
 * Cart structure in session: $_SESSION['cart'] = [ product_id => quantity ]
 */
class CartController
{
    /**
     * Ensure the cart array exists in the session.
     */
    private static function init(): void
    {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
     * Add a product to the cart or increment its quantity.
     */
    public static function add(int $productId, int $qty = 1): void
    {
        self::init();
        if ($qty < 1) $qty = 1;

        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId] += $qty;
        } else {
            $_SESSION['cart'][$productId] = $qty;
        }
    }

    /**
     * Update the quantity of a product in the cart.
     * If quantity is <= 0, remove it.
     */
    public static function update(int $productId, int $qty): void
    {
        self::init();

        if ($qty <= 0) {
            self::remove($productId);
        } else {
            $_SESSION['cart'][$productId] = $qty;
        }
    }

    /**
     * Remove a product from the cart completely.
     */
    public static function remove(int $productId): void
    {
        self::init();
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
        }
    }

    /**
     * Empty the cart entirely.
     */
    public static function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    /**
     * Get the total number of distinct items (or sum of quantities).
     * Let's return the sum of quantities for a more accurate badge.
     */
    public static function getCount(): int
    {
        self::init();
        return (int) array_sum($_SESSION['cart']);
    }

    /**
     * Get the full cart details (joining with the products table).
     */
    public static function getCartItems(mysqli $conn): array
    {
        self::init();
        if (empty($_SESSION['cart'])) {
            return [];
        }

        $items = [];
        $ids = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        $stmt = $conn->prepare("SELECT id, title, price, featured_image_path FROM products WHERE id IN ($placeholders)");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $pid = (int)$row['id'];
            $qty = (int)$_SESSION['cart'][$pid];
            $items[] = [
                'product_id' => $pid,
                'title' => $row['title'],
                'price' => (float)$row['price'],
                'image' => $row['featured_image_path'],
                'quantity' => $qty,
                'line_total' => (float)$row['price'] * $qty
            ];
        }
        $stmt->close();

        return $items;
    }

    /**
     * Get the grand total of the cart.
     */
    public static function getTotal(mysqli $conn): float
    {
        $items = self::getCartItems($conn);
        $total = 0.0;
        foreach ($items as $item) {
            $total += $item['line_total'];
        }
        return $total;
    }
}

// ── POST Router for Cart Actions ──────────────────────────────────────────────
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'CartController.php' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = trim((string)($_POST['_action'] ?? ''));
    $productId = (int)($_POST['product_id'] ?? 0);
    $qty       = (int)($_POST['quantity'] ?? 1);

    if ($productId > 0) {
        switch ($action) {
            case 'add':
                CartController::add($productId, $qty);
                AuthController::setFlash('success', 'Item added to your cart.');
                break;
            case 'update':
                CartController::update($productId, $qty);
                AuthController::setFlash('success', 'Cart updated.');
                break;
            case 'remove':
                CartController::remove($productId);
                AuthController::setFlash('success', 'Item removed from cart.');
                break;
            case 'clear':
                CartController::clear();
                AuthController::setFlash('success', 'Cart cleared.');
                break;
        }
    }

    // Check if this is an AJAX request
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
           || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

    if ($isAjax) {
        header('Content-Type: application/json');
        $message = $_SESSION['flash']['message'] ?? 'Action completed.';
        unset($_SESSION['flash']); // prevent it from showing on next reload
        echo json_encode([
            'success'   => true,
            'message'   => $message,
            'cartCount' => CartController::getCount()
        ]);
        exit;
    }

    // Default redirect to cart page, unless a specific redirect is requested
    $redirect = $_POST['_redirect'] ?? (BASE_URL . '/cart.php');
    header("Location: $redirect");
    exit;
}
