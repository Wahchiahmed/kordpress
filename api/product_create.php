<?php
/**
 * API pour créer un nouveau produit
 */

header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../includes/session.php';

// Vérifier l'authentification
requireLogin();
if (getUserType() !== 'creator') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

try {
    // Récupérer les données du formulaire
    $creatorId = (int)$_POST['creator_id'];
    $categoryId = (int)$_POST['category_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $basePrice = (float)$_POST['base_price'];
    $sellingPrice = (float)$_POST['selling_price'];
    $status = $_POST['status'];
    $defaultStock = (int)($_POST['default_stock'] ?? 50);

    // Vérifier que le créateur correspond à l'utilisateur connecté
    $userId = getUserId();
    $sqlCheckCreator = "SELECT id FROM creators WHERE id = ? AND user_id = ?";
    $stmtCheck = $pdo->prepare($sqlCheckCreator);
    $stmtCheck->execute([$creatorId, $userId]);
    
    if (!$stmtCheck->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Créateur non autorisé']);
        exit();
    }

    // Validation des données
    $errors = [];

    if (strlen($title) < 5) {
        $errors[] = 'Le titre doit contenir au moins 5 caractères';
    }

    if (strlen($description) < 50) {
        $errors[] = 'La description doit contenir au moins 50 caractères';
    }

    if ($basePrice <= 0) {
        $errors[] = 'Le prix de base doit être supérieur à 0';
    }

    if ($sellingPrice <= $basePrice) {
        $errors[] = 'Le prix de vente doit être supérieur au prix de base';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
        exit();
    }

    // Gestion de l'upload du fichier
    $designImagePath = '';
    
    if (isset($_FILES['design_image']) && $_FILES['design_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['design_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/svg+xml'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Format de fichier non accepté']);
            exit();
        }

        if ($file['size'] > $maxSize) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Fichier trop volumineux (max 5MB)']);
            exit();
        }

        // Créer le dossier si nécessaire
        $uploadDir = '../uploads/designs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Générer un nom unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = uniqid('design_') . '_' . time() . '.' . $extension;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $designImagePath = 'uploads/designs/' . $fileName;
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload du fichier']);
            exit();
        }
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Aucun fichier uploadé']);
        exit();
    }

    // Commencer la transaction
    beginTransaction();

    try {
        // Insérer le produit
        $sqlProduct = "INSERT INTO products 
                      (creator_id, category_id, title, description, base_price, selling_price, design_image, status, views, sales_count, created_at, updated_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, NOW(), NOW())";
        
        $stmtProduct = $pdo->prepare($sqlProduct);
        $stmtProduct->execute([
            $creatorId,
            $categoryId,
            $title,
            $description,
            $basePrice,
            $sellingPrice,
            $designImagePath,
            $status
        ]);

        $productId = lastInsertId();

        // Récupérer les tailles et couleurs
        $sizes = $_POST['sizes'] ?? [];
        $colors = $_POST['colors'] ?? [];

        // Insérer les variantes
        $sqlVariant = "INSERT INTO product_variants (product_id, size, color, color_hex, stock_quantity, sku, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmtVariant = $pdo->prepare($sqlVariant);

        foreach ($sizes as $size) {
            foreach ($colors as $colorData) {
                list($colorName, $colorHex) = explode('|', $colorData);
                
                // Générer un SKU unique
                $sku = strtoupper(substr($title, 0, 3)) . '-' . 
                       strtoupper(substr($colorName, 0, 3)) . '-' . 
                       strtoupper($size) . '-' . 
                       time();

                $stmtVariant->execute([
                    $productId,
                    $size,
                    $colorName,
                    $colorHex,
                    $defaultStock,
                    $sku
                ]);
            }
        }

        // Insérer l'image principale
        $sqlImage = "INSERT INTO product_images (product_id, image_url, is_primary, order_position, created_at) 
                    VALUES (?, ?, TRUE, 1, NOW())";
        $stmtImage = $pdo->prepare($sqlImage);
        $stmtImage->execute([$productId, $designImagePath]);

        // Valider la transaction
        commit();

        // Succès
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Produit créé avec succès',
            'product_id' => $productId
        ]);

    } catch (PDOException $e) {
        rollback();
        
        // Supprimer le fichier uploadé en cas d'erreur
        if ($designImagePath && file_exists('../' . $designImagePath)) {
            unlink('../' . $designImagePath);
        }

        error_log("Erreur création produit : " . $e->getMessage());
        
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de la création du produit']);
    }

} catch (Exception $e) {
    error_log("Erreur générale : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue']);
}
?>