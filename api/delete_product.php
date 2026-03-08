<?php
/**
 * Supprimer un produit
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if (!$productId) {
    echo json_encode(['success' => false, 'message' => 'ID produit manquant']);
    exit();
}

$userId = getUserId();

// Vérifier propriété
$sqlCheck = "SELECT p.id, p.design_image FROM products p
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
    // Récupérer toutes les images
    $sqlImages = "SELECT image_url FROM product_images WHERE product_id = ?";
    $stmtImages = $pdo->prepare($sqlImages);
    $stmtImages->execute([$productId]);
    $images = $stmtImages->fetchAll();
    
    // Supprimer le produit (cascade supprimera variantes et images de la BD)
    $sqlDelete = "DELETE FROM products WHERE id = ?";
    $stmtDelete = $pdo->prepare($sqlDelete);
    $stmtDelete->execute([$productId]);
    
    // Supprimer les fichiers
    if (file_exists('../' . $product['design_image'])) {
        @unlink('../' . $product['design_image']);
    }
    
    foreach ($images as $image) {
        if (file_exists('../' . $image['image_url'])) {
            @unlink('../' . $image['image_url']);
        }
    }
    
    commit();
    
    echo json_encode(['success' => true, 'message' => 'Produit supprimé']);
    
} catch (Exception $e) {
    rollback();
    error_log("Erreur suppression produit : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>