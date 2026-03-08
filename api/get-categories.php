<?php
// Disable HTML errors - JSON only
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database connection using your existing database.php
require_once '../config/database.php';

try {
    // Query to get all categories with product count
    $sql = "SELECT 
                c.id,
                c.name,
                c.description,
                COUNT(p.id) as product_count
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id AND p.status = 'active'
            GROUP BY c.id, c.name, c.description
            ORDER BY c.name ASC";
    
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();
    
    $categories = [];
    foreach ($rows as $row) {
        $categories[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'description' => $row['description'] ?? '',
            'product_count' => (int)$row['product_count']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching categories',
        'error' => $e->getMessage()
    ]);
}
?>