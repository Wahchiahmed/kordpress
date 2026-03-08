<?php
// Disable HTML errors - JSON only
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database connection
require_once 'database.php';

// Get user ID from session
session_start();
$userId = $_SESSION['user_id'] ?? null;

// Handle different favorite operations
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            addToFavorites($pdo, $userId);
            break;
        
        case 'remove':
            removeFromFavorites($pdo, $userId);
            break;
        
        case 'get':
            getFavorites($pdo, $userId);
            break;
        
        case 'check':
            checkFavorite($pdo, $userId);
            break;
        
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action'
            ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

// Add product to favorites
function addToFavorites($pdo, $userId) {
    $productId = intval($_POST['product_id'] ?? 0);
    
    if ($productId <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid product ID'
        ]);
        return;
    }
    
    // If no user session, return success for localStorage
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Added to favorites',
            'product_id' => $productId
        ]);
        return;
    }
    
    // Check if already in favorites
    $checkSql = "SELECT id FROM favorites WHERE user_id = ? AND product_id = ?";
    $stmt = query($checkSql, [$userId, $productId]);
    
    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Already in favorites'
        ]);
        return;
    }
    
    // Add to favorites
    $sql = "INSERT INTO favorites (user_id, product_id, created_at) VALUES (?, ?, NOW())";
    query($sql, [$userId, $productId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Added to favorites'
    ]);
}

// Remove from favorites
function removeFromFavorites($pdo, $userId) {
    $productId = intval($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
    
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Removed from favorites'
        ]);
        return;
    }
    
    $sql = "DELETE FROM favorites WHERE user_id = ? AND product_id = ?";
    query($sql, [$userId, $productId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Removed from favorites'
    ]);
}

// Get all favorites
function getFavorites($pdo, $userId) {
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'favorites' => []
        ]);
        return;
    }
    
    $sql = "SELECT 
                f.id as favorite_id,
                f.product_id,
                f.created_at,
                p.title,
                p.description,
                p.selling_price,
                p.base_price,
                p.status,
                p.views,
                p.sales_count,
                c.store_name,
                CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                pi.image_url
            FROM favorites f
            JOIN products p ON f.product_id = p.id
            LEFT JOIN creators c ON p.creator_id = c.user_id
            LEFT JOIN users u ON c.user_id = u.id
            LEFT JOIN (
                SELECT product_id, image_url 
                FROM product_images 
                WHERE is_primary = 1
                GROUP BY product_id
            ) pi ON p.id = pi.product_id
            WHERE f.user_id = ?
            ORDER BY f.created_at DESC";
    
    $stmt = query($sql, [$userId]);
    $items = $stmt->fetchAll();
    
    $favorites = [];
    foreach ($items as $item) {
        $favorites[] = [
            'favorite_id' => (int)$item['favorite_id'],
            'product_id' => (int)$item['product_id'],
            'title' => $item['title'],
            'description' => $item['description'],
            'selling_price' => (float)$item['selling_price'],
            'base_price' => (float)$item['base_price'],
            'status' => $item['status'],
            'views' => (int)$item['views'],
            'sales_count' => (int)$item['sales_count'],
            'store_name' => $item['store_name'] ?? 'Unknown Store',
            'creator_name' => $item['creator_name'] ?? 'Unknown Creator',
            'image_url' => $item['image_url'] ?? 'uploads/placeholder.jpg',
            'added_at' => $item['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'favorites' => $favorites,
        'count' => count($favorites)
    ]);
}

// Check if product is in favorites
function checkFavorite($pdo, $userId) {
    $productId = intval($_GET['product_id'] ?? 0);
    
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'is_favorite' => false
        ]);
        return;
    }
    
    $sql = "SELECT id FROM favorites WHERE user_id = ? AND product_id = ?";
    $stmt = query($sql, [$userId, $productId]);
    $isFavorite = $stmt->fetch() !== false;
    
    echo json_encode([
        'success' => true,
        'is_favorite' => $isFavorite
    ]);
}
?>