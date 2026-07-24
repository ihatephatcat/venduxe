<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/ProductModel.php';

// Only managers and admins can add/edit products
require_role(['manager', 'admin']);

$productModel = new ProductModel($conn);
$action = $_POST['_action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create_product') {
    $title       = trim($_POST['title'] ?? '');
    $price       = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $categoryId  = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    $description = trim($_POST['description'] ?? '');

    if (empty($title) || $price <= 0 || !$categoryId) {
        AuthController::setFlash('error', 'Please fill in all required fields (Title, Price, Category).');
        header('Location: ' . BASE_URL . '/manager/add_product.php');
        exit;
    }

    $imagePath = 'placeholder.png'; // Fallback if no file is uploaded or upload fails

    // Handle File Upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['product_image']['tmp_name'];
        $fileName = $_FILES['product_image']['name'];
        $fileSize = $_FILES['product_image']['size'];
        $fileType = $_FILES['product_image']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedfileExtensions = ['jpg', 'gif', 'png', 'jpeg', 'webp'];

        if (in_array($fileExtension, $allowedfileExtensions)) {
            // Generate unique filename
            $newFileName = uniqid('prod_', true) . '.' . $fileExtension;
            
            // Directory paths
            $uploadFileDir = __DIR__ . '/../public/uploads/products/';
            $dest_path = $uploadFileDir . $newFileName;

            // Ensure directory exists
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $imagePath = $newFileName; // Just store the filename in DB
            } else {
                AuthController::setFlash('error', 'There was an error moving the uploaded file to the upload directory. Make sure the upload directory is writable by web server.');
                header('Location: ' . BASE_URL . '/manager/add_product.php');
                exit;
            }
        } else {
            AuthController::setFlash('error', 'Upload failed. Allowed file types: ' . implode(',', $allowedfileExtensions));
            header('Location: ' . BASE_URL . '/manager/add_product.php');
            exit;
        }
    }

    // Insert Product
    $productId = $productModel->createProduct(
        $categoryId,
        $title,
        $description,
        $price,
        $imagePath,
        'draft' // Default to draft, can be published later
    );

    if ($productId) {
        AuthController::setFlash('success', 'Product "' . htmlspecialchars($title) . '" created successfully.');
        header('Location: ' . BASE_URL . '/manager/products.php');
    } else {
        AuthController::setFlash('error', 'Failed to create product in the database.');
        header('Location: ' . BASE_URL . '/manager/add_product.php');
    }
    exit;
}

// Fallback if accessed directly
header('Location: ' . BASE_URL . '/manager/products.php');
exit;
