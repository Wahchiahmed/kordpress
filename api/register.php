<?php
/**
 * API d'inscription des utilisateurs
 * Gère la création de nouveaux comptes (clients et créateurs)
 */

// Headers pour les réponses JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Vérifier que la méthode est POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit();
}

// Inclure les fichiers nécessaires
require_once '../config/database.php';
require_once '../includes/validation.php';
require_once '../includes/session.php';

try {
    // Récupérer les données du formulaire
    $data = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'user_type' => $_POST['user_type'] ?? 'client',
        'accept_terms' => isset($_POST['accept_terms']) ? true : false
    ];
    
    // Nettoyer les données
    $data['first_name'] = sanitizeString($data['first_name']);
    $data['last_name'] = sanitizeString($data['last_name']);
    $data['email'] = strtolower(trim($data['email']));
    $data['phone'] = sanitizeString($data['phone']);
    
    // Valider les données
    $validation = validateRegistrationData($data);
    
    if (!$validation['valid']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Données invalides',
            'errors' => $validation['errors']
        ]);
        exit();
    }
    
    // Vérifier si l'email existe déjà
    if (emailExists($pdo, $data['email'])) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Cet email est déjà utilisé'
        ]);
        exit();
    }
    
    // Hasher le mot de passe
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Commencer une transaction
    beginTransaction();
    
    try {
        // Insérer l'utilisateur dans la table users
        $sql = "INSERT INTO users (email, password, first_name, last_name, phone, user_type, status, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['email'],
            $hashedPassword,
            $data['first_name'],
            $data['last_name'],
            $data['phone'],
            $data['user_type']
        ]);
        
        // Récupérer l'ID du nouvel utilisateur
        $userId = lastInsertId();
        
        // Si c'est un créateur, créer aussi une entrée dans la table creators
        if ($data['user_type'] === 'creator') {
            $storeName = $data['first_name'] . ' ' . $data['last_name'] . ' Store';
            
            $sqlCreator = "INSERT INTO creators (user_id, store_name, commission_rate, verified, created_at) 
                          VALUES (?, ?, 70.00, FALSE, NOW())";
            
            $stmtCreator = $pdo->prepare($sqlCreator);
            $stmtCreator->execute([
                $userId,
                $storeName
            ]);
        }
        
        // Valider la transaction
        commit();
        
        // Récupérer les informations de l'utilisateur créé
        $sqlUser = "SELECT id, email, first_name, last_name, user_type FROM users WHERE id = ?";
        $stmtUser = $pdo->prepare($sqlUser);
        $stmtUser->execute([$userId]);
        $user = $stmtUser->fetch();
        
        // Créer la session
        createUserSession($user);
        
        // Réponse de succès
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Compte créé avec succès',
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'user_type' => $user['user_type']
            ],
            'user_type' => $user['user_type']
        ]);
        
    } catch (PDOException $e) {
        // Annuler la transaction en cas d'erreur
        rollback();
        
        error_log("Erreur lors de l'insertion : " . $e->getMessage());
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la création du compte'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur générale : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue'
    ]);
}
?>