<?php
// Disable HTML errors - JSON only
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Database connection
require_once '../config/database.php';

// Get user ID from session (or use guest session)
session_start();
$userId = $_SESSION['user_id'] ?? null;

// Handle different cart operations
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            addToCart($pdo, $userId);
            break;
        
        case 'update':
            updateCartItem($pdo, $userId);
            break;
        
        case 'remove':
            removeFromCart($pdo, $userId);
            break;
        
        case 'get':
            getCart($pdo, $userId);
            break;
        
        case 'clear':
            clearCart($pdo, $userId);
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

// Add product to cart
function addToCart($pdo, $userId) {
    $productId = intval($_POST['product_id'] ?? 0);
    $variantId = intval($_POST['variant_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if ($productId <= 0 || $quantity <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid product or quantity'
        ]);
        return;
    }
    
    // If no user session, return cart data for localStorage
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Item added to cart',
            'cart_item' => [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity
            ]
        ]);
        return;
    }
    
    // Check if item already in cart
    $checkSql = "SELECT id, quantity FROM cart 
                 WHERE user_id = ? AND product_id = ? AND variant_id = ?";
    $stmt = query($checkSql, [$userId, $productId, $variantId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update quantity
        $newQuantity = $existing['quantity'] + $quantity;
        $updateSql = "UPDATE cart SET quantity = ? WHERE id = ?";
        query($updateSql, [$newQuantity, $existing['id']]);
    } else {
        // Insert new item
        $insertSql = "INSERT INTO cart (user_id, product_id, variant_id, quantity, added_at) 
                      VALUES (?, ?, ?, ?, NOW())";
        query($insertSql, [$userId, $productId, $variantId, $quantity]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Item added to cart'
    ]);
}

// Update cart item quantity
function updateCartItem($pdo, $userId) {
    $cartItemId = intval($_POST['cart_item_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Cart updated'
        ]);
        return;
    }
    
    if ($quantity <= 0) {
        removeFromCart($pdo, $userId);
        return;
    }
    
    $sql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
    query($sql, [$quantity, $cartItemId, $userId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cart updated'
    ]);
}

// Remove item from cart
function removeFromCart($pdo, $userId) {
    $cartItemId = intval($_POST['cart_item_id'] ?? $_GET['cart_item_id'] ?? 0);
    
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Item removed'
        ]);
        return;
    }
    
    $sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    query($sql, [$cartItemId, $userId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Item removed from cart'
    ]);
}

// Get cart items
function getCart($pdo, $userId) {
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'cart_items' => [],
            'total' => 0
        ]);
        return;
    }
    
    $sql = "SELECT 
                c.id as cart_item_id,
                c.product_id,
                c.variant_id,
                c.quantity,
                c.added_at,
                p.title,
                p.description,
                p.selling_price,
                p.design_image,
                pv.size,
                pv.color,
                pv.color_hex,
                pv.stock_quantity,
                pi.image_url
            FROM cart c
            JOIN products p ON c.product_id = p.id
            LEFT JOIN product_variants pv ON c.variant_id = pv.id
            LEFT JOIN (
                SELECT product_id, image_url 
                FROM product_images 
                WHERE is_primary = 1
                GROUP BY product_id
            ) pi ON p.id = pi.product_id
            WHERE c.user_id = ?
            ORDER BY c.added_at DESC";
    
    $stmt = query($sql, [$userId]);
    $items = $stmt->fetchAll();
    
    $cartItems = [];
    $total = 0;
    
    foreach ($items as $item) {
        $itemTotal = $item['selling_price'] * $item['quantity'];
        $total += $itemTotal;
        
        $cartItems[] = [
            'cart_item_id' => (int)$item['cart_item_id'],
            'product_id' => (int)$item['product_id'],
            'variant_id' => (int)$item['variant_id'],
            'quantity' => (int)$item['quantity'],
            'title' => $item['title'],
            'description' => $item['description'],
            'price' => (float)$item['selling_price'],
            'subtotal' => $itemTotal,
            'image_url' => $item['image_url'] ?? $item['design_image'] ?? 'uploads/placeholder.jpg',
            'size' => $item['size'] ?? 'N/A',
            'color' => $item['color'] ?? 'N/A',
            'color_hex' => $item['color_hex'] ?? '#000000',
            'stock_quantity' => (int)$item['stock_quantity'],
            'added_at' => $item['added_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'cart_items' => $cartItems,
        'total' => $total,
        'count' => count($cartItems)
    ]);
}

// Clear entire cart
function clearCart($pdo, $userId) {
    if (!$userId) {
        echo json_encode([
            'success' => true,
            'message' => 'Cart cleared'
        ]);
        return;
    }
    
    $sql = "DELETE FROM cart WHERE user_id = ?";
    query($sql, [$userId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Cart cleared'
    ]);
}
?>