<?php
/**
 * Mettre à jour le stock d'une variante
 */
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    echo json_encode(['success' => false]);
    exit();
}

$variantId = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
$stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;

if (!$variantId) {
    echo json_encode(['success' => false, 'message' => 'ID variante manquant']);
    exit();
}

try {
    $sqlUpdate = "UPDATE product_variants SET stock_quantity = ? WHERE id = ?";
    $stmtUpdate = $pdo->prepare($sqlUpdate);
    $stmtUpdate->execute([$stock, $variantId]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("Erreur mise à jour stock : " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur']);
}
?>