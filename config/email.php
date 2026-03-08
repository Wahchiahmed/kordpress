<?php
/**
 * Configuration pour l'envoi d'emails
 * Utilise PHPMailer pour envoyer des emails via SMTP
 */
require_once __DIR__ . '/../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configuration SMTP - Gmail (exemple)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'ahmedwahchi0@gmail.com'); // Changez avec votre email
define('SMTP_PASSWORD', 'zixr qvsd xksg tzyy'); // Mot de passe d'application Gmail
define('SMTP_FROM_EMAIL', 'noreply@printshop.com');
define('SMTP_FROM_NAME', 'PrintShop');

/**
 * Envoyer un email
 * 
 * @param string $to Email du destinataire
 * @param string $subject Sujet de l'email
 * @param string $body Corps de l'email (HTML)
 * @param string $altBody Version texte (optionnel)
 * @return array ['success' => bool, 'message' => string]
 */
function sendEmail($to, $subject, $body, $altBody = '') {
    
    
    $mail = new PHPMailer(true);
    
    try {
        // Configuration du serveur SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Destinataires
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        $mail->send();
        
        return [
            'success' => true,
            'message' => 'Email envoyé avec succès'
        ];
        
    } catch (Exception $e) {
        error_log("Erreur d'envoi d'email : " . $mail->ErrorInfo);
        
        return [
            'success' => false,
            'message' => "Erreur d'envoi d'email : {$mail->ErrorInfo}"
        ];
    }
}

/**
 * Générer un code de vérification à 6 chiffres
 * 
 * @return string
 */
function generateVerificationCode() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Envoyer un email de vérification avec code OTP
 * 
 * @param string $email Email du destinataire
 * @param string $firstName Prénom de l'utilisateur
 * @param string $code Code de vérification
 * @return array
 */
function sendVerificationEmail($email, $firstName, $code) {
    $subject = "Vérifiez votre compte PrintShop";
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8f9fa; padding: 30px; }
            .code-box { background: white; border: 2px dashed #667eea; border-radius: 10px; padding: 20px; text-align: center; margin: 20px 0; }
            .code { font-size: 32px; font-weight: bold; color: #667eea; letter-spacing: 10px; }
            .footer { background: #2c3e50; color: #bdc3c7; padding: 20px; text-align: center; font-size: 12px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎨 PrintShop</h1>
                <p>Vérification de votre compte</p>
            </div>
            <div class='content'>
                <h2>Bonjour $firstName,</h2>
                <p>Merci de vous être inscrit sur PrintShop ! Pour activer votre compte, veuillez entrer le code de vérification ci-dessous :</p>
                
                <div class='code-box'>
                    <p style='margin: 0; color: #666;'>Votre code de vérification</p>
                    <div class='code'>$code</div>
                    <p style='margin: 10px 0 0 0; color: #999; font-size: 12px;'>Ce code expire dans 15 minutes</p>
                </div>
                
                <p>Si vous n'avez pas créé de compte sur PrintShop, veuillez ignorer cet email.</p>
                
                <p style='margin-top: 30px;'>
                    Cordialement,<br>
                    <strong>L'équipe PrintShop</strong>
                </p>
            </div>
            <div class='footer'>
                <p>&copy; 2026 PrintShop. Tous droits réservés.</p>
                <p>Cet email a été envoyé à $email</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $altBody = "
    Bonjour $firstName,
    
    Merci de vous être inscrit sur PrintShop !
    
    Votre code de vérification est : $code
    
    Ce code expire dans 15 minutes.
    
    Si vous n'avez pas créé de compte, veuillez ignorer cet email.
    
    L'équipe PrintShop
    ";
    
    return sendEmail($email, $subject, $body, $altBody);
}
?>