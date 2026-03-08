<?php
/**
 * ================================================
 * API - GET USER INFO
 * ================================================
 * Récupère les informations de l'utilisateur connecté
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';
require_once '../includes/session.php';

try {
    // Vérifier que l'utilisateur est connecté
    if (!isLoggedIn()) {
        throw new Exception('Utilisateur non connecté');
    }
    
    $userId = getUserId();
    
    // Récupérer les infos de l'utilisateur
    $stmt = $pdo->prepare("SELECT id, name, email, user_type FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('Utilisateur non trouvé');
    }
    
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'type' => $user['user_type']
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>