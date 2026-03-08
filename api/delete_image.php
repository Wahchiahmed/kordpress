<?php
/**
 * Supprimer une image de produit
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

$imageId = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;

if (!$imageId) {
    echo json_encode(['success' => false, 'message' => 'ID image manquant']);
    exit();
}

// Vérifier propriété
$userId = getUserId();
$sqlCheck = "SELECT pi.id, pi.image_url FROM product_images pi
             JOIN products p ON pi.product_id = p.id
             JOIN creators c ON p.creator_id = c.id
             WHERE pi.id = ? AND c.user_id = ?";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([$imageId, $userId]);
$image = $stmtCheck->fetch();

if (!$image) {
    echo json_encode(['success' => false, 'message' => 'Image non trouvée']);
    exit();
}

try {
    // Supprimer le fichier
    if (file_exists('../' . $image['image_url'])) {
        @unlink('../' . $image['image_url']);
    }
    
    // Supprimer de la BD
    $sqlDelete = "DELETE FROM product_images WHERE id = ?";
    $stmtDelete = $pdo->prepare($sqlDelete);
    $stmtDelete->execute([$imageId]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Erreur suppression image : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>