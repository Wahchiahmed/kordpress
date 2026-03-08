<?php
/**
 * API de connexion des utilisateurs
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
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? true : false;
    
    // Valider l'email
    if (!validateEmail($email)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email invalide'
        ]);
        exit();
    }
    
    // Valider le mot de passe
    if (empty($password)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Le mot de passe est requis'
        ]);
        exit();
    }
    
    // Chercher l'utilisateur dans la base de données
    $sql = "SELECT id, email, password, first_name, last_name, user_type, status 
            FROM users 
            WHERE email = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    // Vérifier si l'utilisateur existe
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit();
    }
    
    // Vérifier si le compte est actif
    if ($user['status'] !== 'active') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Votre compte est désactivé. Veuillez contacter le support.'
        ]);
        exit();
    }
    
    // Vérifier le mot de passe
    if (!password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Email ou mot de passe incorrect'
        ]);
        exit();
    }
    
    // Créer la session
    createUserSession($user);
    
    // Si "Se souvenir de moi" est coché, créer un cookie (optionnel)
    if ($remember) {
        // Créer un token de souvenir sécurisé
        $token = bin2hex(random_bytes(32));
        
        // Stocker le token dans la base de données (vous devrez créer une table pour ça)
        // Pour l'instant, on crée juste un cookie simple
        setcookie('remember_user', $user['id'], time() + (86400 * 30), '/'); // 30 jours
    }
    
    // Mettre à jour la dernière connexion (optionnel)
    $updateSql = "UPDATE users SET updated_at = NOW() WHERE id = ?";
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$user['id']]);
    
    // Réponse de succès
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Connexion réussie',
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'user_type' => $user['user_type']
        ],
        'user_type' => $user['user_type']
    ]);
    
} catch (Exception $e) {
    error_log("Erreur lors de la connexion : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de la connexion'
    ]);
}
?>