<?php
/**
 * Ajouter de nouvelles variantes à un produit
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

$productId = (int)$_POST['product_id'];
$sizes = json_decode($_POST['sizes'], true);
$colors = json_decode($_POST['colors'], true);
$defaultStock = (int)$_POST['default_stock'];

// Vérifier propriété du produit
$userId = getUserId();
$sqlCheck = "SELECT p.id, p.title FROM products p 
             JOIN creators c ON p.creator_id = c.id 
             WHERE p.id = ? AND c.user_id = ?";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([$productId, $userId]);
$product = $stmtCheck->fetch();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Produit non trouvé']);
    exit();
}

beginTransaction();

try {
    $sqlInsert = "INSERT INTO product_variants (product_id, size, color, color_hex, stock_quantity, sku, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmtInsert = $pdo->prepare($sqlInsert);
    
    $added = 0;
    
    foreach ($sizes as $size) {
        foreach ($colors as $colorData) {
            list($colorName, $colorHex) = explode('|', $colorData);
            
            // Vérifier si la variante existe déjà
            $sqlCheckVariant = "SELECT id FROM product_variants 
                               WHERE product_id = ? AND size = ? AND color = ?";
            $stmtCheckVariant = $pdo->prepare($sqlCheckVariant);
            $stmtCheckVariant->execute([$productId, $size, $colorName]);
            
            if (!$stmtCheckVariant->fetch()) {
                $sku = strtoupper(substr($product['title'], 0, 3)) . '-' . 
                       strtoupper(substr($colorName, 0, 3)) . '-' . 
                       strtoupper($size) . '-' . time();
                
                $stmtInsert->execute([
                    $productId,
                    $size,
                    $colorName,
                    $colorHex,
                    $defaultStock,
                    $sku
                ]);
                
                $added++;
            }
        }
    }
    
    commit();
    
    echo json_encode([
        'success' => true,
        'message' => "$added variante(s) ajoutée(s)"
    ]);
    
} catch (Exception $e) {
    rollback();
    error_log("Erreur ajout variantes : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout']);
}
?>