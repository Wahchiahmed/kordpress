<?php
/**
 * API pour vérifier si un utilisateur est connecté
 * Utilisé par le JavaScript pour vérifier l'état de connexion
 */

// Headers pour les réponses JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Inclure la gestion des sessions
require_once '../includes/session.php';

try {
    // Vérifier si l'utilisateur est connecté
    if (isLoggedIn()) {
        // Vérifier le timeout de session
        if (!checkSessionTimeout()) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'logged_in' => false,
                'message' => 'Session expirée'
            ]);
            exit();
        }
        
        // Récupérer les informations de l'utilisateur
        $user = getCurrentUser();
        
        echo json_encode([
            'success' => true,
            'logged_in' => true,
            'user' => $user,
            'user_type' => $user['user_type']
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'logged_in' => false,
            'message' => 'Non connecté'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur check_session : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'logged_in' => false,
        'message' => 'Erreur lors de la vérification de session'
    ]);
}
?>