<?php
/**
 * ================================================
 * API - SAVE DESIGN (CORRIGÉ)
 * ================================================
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Inclure la configuration de la base de données
require_once '../config/database.php';
require_once '../includes/session.php';

requireLogin();

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

if (getUserType() !== 'creator') {
    echo json_encode([
        'success' => false,
        'message' => 'Accès réservé aux créateurs'
    ]);
    exit();
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

// Vérifier que l'utilisateur est connecté
$userId = getUserId();
$sql = "SELECT id FROM creators WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$creator = $stmt->fetch();

// ⚠️ IMPORTANT: Récupérer l'ID du créateur dans la bonne variable
$creatorId = $creator['id'];  // ✅ Utilisez $creatorId

// Valider les données reçues
if (empty($input['image']) || empty($input['canvas_data'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Données incomplètes'
    ]);
    exit;
}

try {
    // Récupérer les données
    $imageData = $input['image'];
    $canvasData = $input['canvas_data'];
    $productType = $input['product_type'] ?? 'tshirt';
    $view = $input['view'] ?? 'front';
    
    // Créer le dossier de designs s'il n'existe pas
    $uploadDir = '../creators/uploads/designs/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Traiter l'image base64
    $imageData = str_replace('data:image/png;base64,', '', $imageData);
    $imageData = str_replace(' ', '+', $imageData);
    $decodedImage = base64_decode($imageData);
    
    // Générer un nom de fichier unique
    $filename = uniqid('design_') . '_' . time() . '.png';
    $filepath = $uploadDir . $filename;
    
    // Sauvegarder l'image
    if (!file_put_contents($filepath, $decodedImage)) {
        throw new Exception('Erreur lors de la sauvegarde de l\'image');
    }
    
    // Chemin relatif pour la base de données
    $dbFilepath = 'uploads/designs/' . $filename;
    
    // Insérer dans la table designs
    $stmt = $pdo->prepare("
        INSERT INTO designs (creator_id, title, file_path, thumbnail_path, canvas_data, product_type, view_type, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $title = 'Design ' . $productType . ' - ' . date('Y-m-d H:i:s');
    
    // ✅ Utilisez $creatorId (et non $creator_id)
    $stmt->execute([
        $creatorId,      // ✅ CORRIGÉ ICI
        $title,
        $dbFilepath,
        $dbFilepath,
        $canvasData,
        $productType,
        $view
    ]);
    
    $designId = $pdo->lastInsertId();
    
    // Retourner le succès
    echo json_encode([
        'success' => true,
        'message' => 'Design sauvegardé avec succès',
        'design_id' => $designId,
        'file_path' => $dbFilepath
    ]);
    
} catch (Exception $e) {
    // En cas d'erreur
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}
?>