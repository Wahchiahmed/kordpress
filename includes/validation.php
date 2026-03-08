<?php
/**
 * Fonctions de validation des données
 */

/**
 * Valider un email
 * 
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    $email = trim($email);
    
    if (empty($email)) {
        return false;
    }
    
    // Vérifier le format de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    
    return true;
}

/**
 * Valider un mot de passe
 * 
 * @param string $password
 * @param int $minLength Longueur minimale
 * @return array ['valid' => bool, 'message' => string]
 */
function validatePassword($password, $minLength = 8) {
    if (empty($password)) {
        return [
            'valid' => false,
            'message' => 'Le mot de passe est requis'
        ];
    }
    
    if (strlen($password) < $minLength) {
        return [
            'valid' => false,
            'message' => "Le mot de passe doit contenir au moins {$minLength} caractères"
        ];
    }
    
    return [
        'valid' => true,
        'message' => ''
    ];
}

/**
 * Valider un nom (prénom ou nom de famille)
 * 
 * @param string $name
 * @param string $fieldName Nom du champ pour le message d'erreur
 * @return array ['valid' => bool, 'message' => string]
 */
function validateName($name, $fieldName = 'Nom') {
    $name = trim($name);
    
    if (empty($name)) {
        return [
            'valid' => false,
            'message' => "{$fieldName} est requis"
        ];
    }
    
    if (strlen($name) < 2) {
        return [
            'valid' => false,
            'message' => "{$fieldName} doit contenir au moins 2 caractères"
        ];
    }
    
    if (strlen($name) > 100) {
        return [
            'valid' => false,
            'message' => "{$fieldName} est trop long"
        ];
    }
    
    return [
        'valid' => true,
        'message' => ''
    ];
}

/**
 * Valider un numéro de téléphone
 * 
 * @param string $phone
 * @return bool
 */
function validatePhone($phone) {
    if (empty($phone)) {
        return true; // Le téléphone est optionnel
    }
    
    // Supprimer tous les caractères non numériques
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Vérifier la longueur (minimum 8 chiffres)
    if (strlen($phone) < 8) {
        return false;
    }
    
    return true;
}

/**
 * Nettoyer une chaîne de caractères
 * 
 * @param string $string
 * @return string
 */
function sanitizeString($string) {
    $string = trim($string);
    $string = stripslashes($string);
    $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    return $string;
}

/**
 * Vérifier si un email existe déjà dans la base de données
 * 
 * @param PDO $pdo Connexion à la base de données
 * @param string $email
 * @param int $excludeUserId ID à exclure (pour les mises à jour)
 * @return bool
 */
function emailExists($pdo, $email, $excludeUserId = null) {
    $sql = "SELECT id FROM users WHERE email = ?";
    $params = [$email];
    
    if ($excludeUserId) {
        $sql .= " AND id != ?";
        $params[] = $excludeUserId;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetch() !== false;
}

/**
 * Valider les données d'inscription
 * 
 * @param array $data Données du formulaire
 * @return array ['valid' => bool, 'errors' => array]
 */
function validateRegistrationData($data) {
    $errors = [];
    
    // Valider le prénom
    $firstNameValidation = validateName($data['first_name'] ?? '', 'Prénom');
    if (!$firstNameValidation['valid']) {
        $errors['first_name'] = $firstNameValidation['message'];
    }
    
    // Valider le nom
    $lastNameValidation = validateName($data['last_name'] ?? '', 'Nom');
    if (!$lastNameValidation['valid']) {
        $errors['last_name'] = $lastNameValidation['message'];
    }
    
    // Valider l'email
    if (!validateEmail($data['email'] ?? '')) {
        $errors['email'] = 'Email invalide';
    }
    
    // Valider le téléphone (optionnel)
    if (!empty($data['phone']) && !validatePhone($data['phone'])) {
        $errors['phone'] = 'Numéro de téléphone invalide';
    }
    
    // Valider le mot de passe
    $passwordValidation = validatePassword($data['password'] ?? '');
    if (!$passwordValidation['valid']) {
        $errors['password'] = $passwordValidation['message'];
    }
    
    // Vérifier la confirmation du mot de passe
    if (empty($data['confirm_password'])) {
        $errors['confirm_password'] = 'La confirmation du mot de passe est requise';
    } elseif ($data['password'] !== $data['confirm_password']) {
        $errors['confirm_password'] = 'Les mots de passe ne correspondent pas';
    }
    
    // Valider le type d'utilisateur
    if (!in_array($data['user_type'] ?? '', ['client', 'creator'])) {
        $errors['user_type'] = 'Type de compte invalide';
    }
    
    // Vérifier l'acceptation des conditions
    if (empty($data['accept_terms'])) {
        $errors['accept_terms'] = 'Vous devez accepter les conditions d\'utilisation';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}
?>