<?php
// Disable HTML errors - JSON only
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database connection using your existing database.php
require_once '../config/database.php';
$BASE_URL = 'http://localhost/print_on_demand/';


$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($productId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product ID'
    ]);
    exit;
}

try {
    // Get product basic information
    $sql = "SELECT 
                p.*,
                c.store_name,
                c.bio as creator_bio,
                c.logo as creator_logo,
                CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                u.email as creator_email,
                u.phone as creator_phone
            FROM products p
            LEFT JOIN creators c ON p.creator_id = c.id
            LEFT JOIN users u ON c.user_id = u.id
            WHERE p.id = ?";
    
    $stmt = query($sql, [$productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Product not found'
        ]);
        exit;
    }
    
    // Get all product images
    $imagesSql = "SELECT image_url, is_primary, order_position 
                  FROM product_images 
                  WHERE product_id = ? 
                  ORDER BY is_primary DESC, order_position ASC";
    $imagesStmt = query($imagesSql, [$productId]);
    $imagesRows = $imagesStmt->fetchAll();
    
    $images = [];
   foreach ($imagesRows as $img) {
    $images[] = $BASE_URL . $img['image_url'];
}
    // Get product variants
    $variantsSql = "SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color";
    $variantsStmt = query($variantsSql, [$productId]);
    $variantsRows = $variantsStmt->fetchAll();
    
    $variants = [];
    foreach ($variantsRows as $variant) {
        $variants[] = [
            'id' => (int)$variant['id'],
            'size' => $variant['size'],
            'color' => $variant['color'],
            'color_hex' => $variant['color_hex'],
            'stock_quantity' => (int)$variant['stock_quantity'],
            'sku' => $variant['sku']
        ];
    }
    
    // Update view count
    $updateViewSql = "UPDATE products SET views = COALESCE(views, 0) + 1 WHERE id = ?";
    query($updateViewSql, [$productId]);
    
    // Prepare response
    $response = [
        'success' => true,
        'product' => [
            'id' => (int)$product['id'],
            'creator_id' => (int)$product['creator_id'],
            'category_id' => (int)$product['category_id'],
            'title' => $product['title'],
            'description' => $product['description'],
            'base_price' => (float)$product['base_price'],
            'selling_price' => (float)$product['selling_price'],
            'status' => $product['status'],
            'views' => (int)($product['views'] ?? 0) + 1,
            'sales_count' => (int)($product['sales_count'] ?? 0),
            'created_at' => $product['created_at'],
            'store_name' => $product['store_name'] ?? 'Unknown Store',
            'creator_bio' => $product['creator_bio'] ?? '',
            'creator_logo' => $product['creator_logo'] ?? '',
            'creator_name' => $product['creator_name'] ?? 'Unknown Creator',
            'creator_email' => $product['creator_email'] ?? '',
            'creator_phone' => $product['creator_phone'] ?? '',
            'images' => $images,
            'variants' => $variants
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching product details',
        'error' => $e->getMessage()
    ]);
}
?>