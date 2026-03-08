<?php
/**
 * Supprimer une variante
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

$variantId = (int)$_POST['variant_id'];

// Vérifier propriété
$userId = getUserId();
$sqlCheck = "SELECT pv.id FROM product_variants pv
             JOIN products p ON pv.product_id = p.id
             JOIN creators c ON p.creator_id = c.id
             WHERE pv.id = ? AND c.user_id = ?";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute([$variantId, $userId]);

if (!$stmtCheck->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Variante non trouvée']);
    exit();
}

try {
    $sqlDelete = "DELETE FROM product_variants WHERE id = ?";
    $stmtDelete = $pdo->prepare($sqlDelete);
    $stmtDelete->execute([$variantId]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Erreur suppression variante : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>