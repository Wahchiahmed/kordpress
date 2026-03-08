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
    // Query to get all creators with product count
    $sql = "SELECT 
                c.user_id,
                c.store_name,
                c.bio,
                c.logo,
                c.commission_rate,
                u.first_name,
                u.last_name,
                u.email,
                COUNT(p.id) as product_count,
                SUM(p.views) as total_views,
                SUM(p.sales_count) as total_sales
            FROM creators c
            LEFT JOIN users u ON c.user_id = u.id
            LEFT JOIN products p ON c.user_id = p.creator_id AND p.status = 'active'
            WHERE c.verified = 1
            GROUP BY c.user_id, c.store_name, c.bio, c.logo, c.commission_rate, 
                     u.first_name, u.last_name, u.email
            ORDER BY c.store_name ASC";
    
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();
    
    $creators = [];
    foreach ($rows as $row) {
        $creators[] = [
            'user_id' => (int)$row['user_id'],
            'store_name' => $row['store_name'],
            'bio' => $row['bio'] ?? '',
            'logo' => $row['logo'] ?? '',
            'commission_rate' => (float)$row['commission_rate'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'email' => $row['email'],
            'product_count' => (int)$row['product_count'],
            'total_views' => (int)($row['total_views'] ?? 0),
            'total_sales' => (int)($row['total_sales'] ?? 0)
        ];
    }
    
    echo json_encode([
        'success' => true,
        'creators' => $creators
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching creators',
        'error' => $e->getMessage()
    ]);
}
?>