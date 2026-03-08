<?php
/**
 * API pour envoyer le code de vérification par email
 * Étape 1 de l'inscription
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}



try {
    require_once '../config/database.php';
    require_once '../includes/validation.php';
    require_once '../config/email.php';
    // Récupérer les données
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
    
    // Vérifier si l'email existe déjà dans users
    if (emailExists($pdo, $data['email'])) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Cet email est déjà utilisé'
        ]);
        exit();
    }
    
    // Générer le code de vérification
    $verificationCode = generateVerificationCode();
    
    // Hasher le mot de passe
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    
    // Calculer l'expiration (15 minutes)
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    
    // Supprimer les anciennes demandes non vérifiées pour cet email
    $deleteSql = "DELETE FROM email_verifications WHERE email = ? AND verified = FALSE";
    $deleteStmt = $pdo->prepare($deleteSql);
    $deleteStmt->execute([$data['email']]);
    
    // Insérer dans la table email_verifications
    $insertSql = "INSERT INTO email_verifications 
                  (email, verification_code, first_name, last_name, phone, password, user_type, expires_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $insertStmt = $pdo->prepare($insertSql);
    $insertStmt->execute([
        $data['email'],
        $verificationCode,
        $data['first_name'],
        $data['last_name'],
        $data['phone'],
        $hashedPassword,
        $data['user_type'],
        $expiresAt
    ]);
    
    // Envoyer l'email
    $emailResult = sendVerificationEmail($data['email'], $data['first_name'], $verificationCode);
    
    if (!$emailResult['success']) {
        // Si l'envoi échoue, log l'erreur mais ne pas bloquer (en dev)
        error_log("Échec envoi email: " . $emailResult['message']);
        
        // En développement, retourner le code dans la réponse
        // EN PRODUCTION, SUPPRIMER CETTE LIGNE !
        echo json_encode([
            'success' => true,
            'message' => 'Code de vérification envoyé',
            'email' => $data['email'],
            'dev_code' => $verificationCode, // SUPPRIMER EN PRODUCTION !
            'warning' => 'Email non envoyé (mode développement)'
        ]);
        exit();
    }
    
    // Succès
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Un code de vérification a été envoyé à votre email',
        'email' => $data['email']
    ]);
    
} catch (Throwable $e) {
    error_log("Erreur register_send_code : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue'
    ]);
}
?>