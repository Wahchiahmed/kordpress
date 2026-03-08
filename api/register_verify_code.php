<?php
/**
 * API pour vérifier le code et créer le compte
 * Étape 2 de l'inscription
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

require_once '../config/database.php';
require_once '../includes/session.php';

try {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $code = trim($_POST['code'] ?? '');
    
    // Validation de base
    if (empty($email) || empty($code)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email et code requis'
        ]);
        exit();
    }
    
    // Vérifier le code dans la base de données
    $sql = "SELECT * FROM email_verifications 
            WHERE email = ? AND verification_code = ? AND verified = FALSE";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email, $code]);
    $verification = $stmt->fetch();
    
    if (!$verification) {
        // Incrémenter les tentatives
        $updateAttemptsSql = "UPDATE email_verifications 
                             SET attempts = attempts + 1 
                             WHERE email = ? AND verified = FALSE";
        $updateStmt = $pdo->prepare($updateAttemptsSql);
        $updateStmt->execute([$email]);
        
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Code de vérification incorrect'
        ]);
        exit();
    }
    
    // Vérifier si le code a expiré
    if (strtotime($verification['expires_at']) < time()) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Le code de vérification a expiré',
            'expired' => true
        ]);
        exit();
    }
    
    // Vérifier le nombre de tentatives (max 5)
    if ($verification['attempts'] >= 5) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Trop de tentatives. Demandez un nouveau code.'
        ]);
        exit();
    }
    
    // Code valide, créer l'utilisateur
    beginTransaction();
    
    try {
        // Insérer dans la table users
        $insertUserSql = "INSERT INTO users (email, password, first_name, last_name, phone, user_type, status, created_at, updated_at) 
                         VALUES (?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())";
        
        $insertUserStmt = $pdo->prepare($insertUserSql);
        $insertUserStmt->execute([
            $verification['email'],
            $verification['password'],
            $verification['first_name'],
            $verification['last_name'],
            $verification['phone'],
            $verification['user_type']
        ]);
        
        $userId = lastInsertId();
        
        // Si c'est un créateur, créer l'entrée dans creators
        if ($verification['user_type'] === 'creator') {
            $storeName = $verification['first_name'] . ' ' . $verification['last_name'] . ' Store';
            
            $insertCreatorSql = "INSERT INTO creators (user_id, store_name, commission_rate, verified, created_at) 
                                VALUES (?, ?, 70.00, FALSE, NOW())";
            
            $insertCreatorStmt = $pdo->prepare($insertCreatorSql);
            $insertCreatorStmt->execute([$userId, $storeName]);
        }
        
        // Marquer la vérification comme validée
        $updateVerificationSql = "UPDATE email_verifications SET verified = TRUE WHERE id = ?";
        $updateVerificationStmt = $pdo->prepare($updateVerificationSql);
        $updateVerificationStmt->execute([$verification['id']]);
        
        commit();
        
        // Récupérer l'utilisateur créé
        $getUserSql = "SELECT id, email, first_name, last_name, user_type FROM users WHERE id = ?";
        $getUserStmt = $pdo->prepare($getUserSql);
        $getUserStmt->execute([$userId]);
        $user = $getUserStmt->fetch();
        
        // Créer la session
        createUserSession($user);
        
        // Nettoyer les anciennes vérifications pour cet email
        $cleanupSql = "DELETE FROM email_verifications WHERE email = ? AND verified = TRUE AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)";
        $cleanupStmt = $pdo->prepare($cleanupSql);
        $cleanupStmt->execute([$email]);
        
        // Succès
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
        rollback();
        
        error_log("Erreur création utilisateur : " . $e->getMessage());
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la création du compte'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Erreur verify_code : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue'
    ]);
}
?>