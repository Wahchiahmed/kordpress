<?php
/**
 * API pour renvoyer un code de vérification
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
require_once '../config/email.php';

try {
    $email = strtolower(trim($_POST['email'] ?? ''));
    
    if (empty($email)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email requis'
        ]);
        exit();
    }
    
    // Vérifier s'il existe une demande de vérification non validée
    $checkSql = "SELECT * FROM email_verifications 
                 WHERE email = ? AND verified = FALSE 
                 ORDER BY created_at DESC LIMIT 1";
    
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->execute([$email]);
    $existingVerification = $checkStmt->fetch();
    
    if (!$existingVerification) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Aucune demande de vérification trouvée pour cet email'
        ]);
        exit();
    }
    
    // Vérifier qu'on ne renvoie pas trop souvent (limite 1 minute)
    $lastSent = strtotime($existingVerification['created_at']);
    if (time() - $lastSent < 60) {
        $remainingSeconds = 60 - (time() - $lastSent);
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => "Veuillez attendre {$remainingSeconds} secondes avant de renvoyer un code"
        ]);
        exit();
    }
    
    // Générer un nouveau code
    $newCode = generateVerificationCode();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    
    // Mettre à jour le code
    $updateSql = "UPDATE email_verifications 
                  SET verification_code = ?, expires_at = ?, attempts = 0, created_at = NOW() 
                  WHERE id = ?";
    
    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->execute([$newCode, $expiresAt, $existingVerification['id']]);
    
    // Envoyer l'email
    $emailResult = sendVerificationEmail(
        $email, 
        $existingVerification['first_name'], 
        $newCode
    );
    
    if (!$emailResult['success']) {
        error_log("Échec renvoi email: " . $emailResult['message']);
        
        // En développement
        echo json_encode([
            'success' => true,
            'message' => 'Code renvoyé',
            'dev_code' => $newCode, // SUPPRIMER EN PRODUCTION
            'warning' => 'Email non envoyé (mode développement)'
        ]);
        exit();
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Un nouveau code a été envoyé à votre email'
    ]);
    
} catch (Exception $e) {
    error_log("Erreur resend_code : " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue'
    ]);
}
?>