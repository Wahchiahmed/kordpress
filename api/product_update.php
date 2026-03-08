<?php
/**
 * API pour mettre à jour un produit
 */

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();
if (getUserType() !== 'creator') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

try {
    $productId = (int)$_POST['product_id'];
    $creatorId = (int)$_POST['creator_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $categoryId = (int)$_POST['category_id'];
    $basePrice = (float)$_POST['base_price'];
    $sellingPrice = (float)$_POST['selling_price'];
    $status = $_POST['status'];

    // Vérifier propriété
    $userId = getUserId();
    $sqlCheck = "SELECT p.id FROM products p 
                 JOIN creators c ON p.creator_id = c.id 
                 WHERE p.id = ? AND c.id = ? AND c.user_id = ?";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([$productId, $creatorId, $userId]);
    
    if (!$stmtCheck->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Produit non trouvé ou accès non autorisé']);
        exit();
    }

    // Validation
    if (strlen($title) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Le titre doit contenir au moins 5 caractères']);
        exit();
    }

    if ($sellingPrice <= $basePrice) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Le prix de vente doit être supérieur au prix de base']);
        exit();
    }

    beginTransaction();

    try {
        // Mettre à jour le produit
        $sqlUpdate = "UPDATE products SET 
                     title = ?, 
                     description = ?, 
                     category_id = ?, 
                     base_price = ?, 
                     selling_price = ?, 
                     status = ?, 
                     updated_at = NOW() 
                     WHERE id = ?";
        
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            $title,
            $description,
            $categoryId,
            $basePrice,
            $sellingPrice,
            $status,
            $productId
        ]);

        // Gérer le nouveau fichier de design si uploadé
        if (isset($_FILES['new_design_image']) && $_FILES['new_design_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['new_design_image'];
            $allowedTypes = ['image/jpeg', 'image/png', 'image/svg+xml'];
            
            if (in_array($file['type'], $allowedTypes)) {
                $uploadDir = '../uploads/designs/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = uniqid('design_') . '_' . time() . '.' . $extension;
                $uploadPath = $uploadDir . $fileName;

                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $designImagePath = 'uploads/designs/' . $fileName;
                    
                    // Supprimer l'ancienne image (optionnel)
                    $sqlOldImage = "SELECT design_image FROM products WHERE id = ?";
                    $stmtOldImage = $pdo->prepare($sqlOldImage);
                    $stmtOldImage->execute([$productId]);
                    $oldImage = $stmtOldImage->fetch();
                    
                    if ($oldImage && file_exists('../' . $oldImage['design_image'])) {
                        @unlink('../' . $oldImage['design_image']);
                    }

                    // Mettre à jour le chemin
                    $sqlUpdateImage = "UPDATE products SET design_image = ? WHERE id = ?";
                    $stmtUpdateImage = $pdo->prepare($sqlUpdateImage);
                    $stmtUpdateImage->execute([$designImagePath, $productId]);
                }
            }
        }

        // Mettre à jour les stocks des variantes
        if (isset($_POST['stock_updates'])) {
            $stockUpdates = json_decode($_POST['stock_updates'], true);
            
            $sqlUpdateStock = "UPDATE product_variants SET stock_quantity = ? WHERE id = ?";
            $stmtUpdateStock = $pdo->prepare($sqlUpdateStock);
            
            foreach ($stockUpdates as $variantId => $stock) {
                $stmtUpdateStock->execute([(int)$stock, (int)$variantId]);
            }
        }

        commit();

        echo json_encode([
            'success' => true,
            'message' => 'Produit mis à jour avec succès'
        ]);

    } catch (PDOException $e) {
        rollback();
        error_log("Erreur mise à jour produit : " . $e->getMessage());
        
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
    }

} catch (Exception $e) {
    error_log("Erreur générale : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue']);
}
?>