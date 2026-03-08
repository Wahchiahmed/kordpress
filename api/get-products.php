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

try {
    // Query to get products with creator information and primary image
    $sql = "SELECT 
                p.id,
                p.creator_id,
                p.category_id,
                p.title,
                p.description,
                p.base_price,
                p.selling_price,
                p.status,
                COALESCE(p.views, 0) as views,
                COALESCE(p.sales_count, 0) as sales_count,
                p.created_at,
                c.store_name,
                c.bio as creator_bio,
                CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                u.email as creator_email,
                pi.image_url
            FROM products p
            LEFT JOIN creators c ON p.creator_id = c.id
            LEFT JOIN users u ON c.user_id = u.id
            LEFT JOIN (
                SELECT product_id, image_url
                FROM product_images
                WHERE is_primary = 1
                GROUP BY product_id
                
            ) pi ON p.id = pi.product_id
            WHERE p.status = 'active'
            ORDER BY p.created_at DESC";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    $products = [];
    foreach ($rows as $row) {
        $products[] = [
            'id' => (int)$row['id'],
            'creator_id' => (int)$row['creator_id'],
            'category_id' => (int)$row['category_id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'base_price' => (float)$row['base_price'],
            'selling_price' => (float)$row['selling_price'],
            'status' => $row['status'],
            'views' => (int)$row['views'],
            'sales_count' => (int)$row['sales_count'],
            'created_at' => $row['created_at'],
            'store_name' => $row['store_name'] ?? 'Unknown Store',
            'creator_bio' => $row['creator_bio'] ?? '',
            'creator_name' => $row['creator_name'] ?? 'Unknown Creator',
            'creator_email' => $row['creator_email'] ?? '',
            'image_url' => $row['image_url']
                ? $BASE_URL . $row['image_url']
                : $BASE_URL . 'assets/images/placeholder.png'

        ];
    }

    echo json_encode([
        'success' => true,
        'products' => $products,
        'total' => count($products)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching products',
        'error' => $e->getMessage()
    ]);
}
