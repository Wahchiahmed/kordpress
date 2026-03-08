<?php
/**
 * Gestion des sessions utilisateur
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Créer une session pour un utilisateur
 * 
 * @param array $user Les données de l'utilisateur
 */
function createUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Régénérer l'ID de session pour éviter les attaques de fixation
    session_regenerate_id(true);
}

/**
 * Vérifier si un utilisateur est connecté
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Obtenir les informations de l'utilisateur connecté
 * 
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'first_name' => $_SESSION['first_name'] ?? null,
        'last_name' => $_SESSION['last_name'] ?? null,
        'user_type' => $_SESSION['user_type'] ?? null,
    ];
}

/**
 * Obtenir l'ID de l'utilisateur connecté
 * 
 * @return int|null
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Obtenir le type d'utilisateur connecté
 * 
 * @return string|null
 */
function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Vérifier si l'utilisateur est un créateur
 * 
 * @return bool
 */
function isCreator() {
    return getUserType() === 'creator';
}

/**
 * Vérifier si l'utilisateur est un admin
 * 
 * @return bool
 */
function isAdmin() {
    return getUserType() === 'admin';
}

/**
 * Détruire la session (déconnexion)
 */
function destroyUserSession() {
    // Supprimer toutes les variables de session
    $_SESSION = [];
    
    // Détruire le cookie de session
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Détruire la session
    session_destroy();
}

/**
 * Rediriger vers la page de login si non connecté
 * 
 * @param string $redirect_to URL de redirection après login
 */
function requireLogin($redirect_to = '') {
    if (!isLoggedIn()) {
        $redirect_url = 'login.html';
        
        if ($redirect_to) {
            $redirect_url .= '?redirect=' . urlencode($redirect_to);
        }
        
        header('Location: ' . $redirect_url);
        exit();
    }
}

/**
 * Rediriger vers la page appropriée selon le type d'utilisateur
 */
function redirectToUserDashboard() {
    if (!isLoggedIn()) {
        header('Location: login.html');
        exit();
    }
    
    $userType = getUserType();
    
    switch ($userType) {
        case 'admin':
            // header('Location: admin/dashboard.php');
            echo "admin";
            break;
        case 'creator':
            // header('Location: dashboard_creator.php');
            echo "creator";
            break;
        default:
            header('Location: index.html');
            echo "admin";
            break;
    }
    exit();
}

/**
 * Vérifier le timeout de session (optionnel)
 * Déconnecter après 2 heures d'inactivité
 */
function checkSessionTimeout() {
    $timeout = 7200; // 2 heures en secondes
    
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
        destroyUserSession();
        return false;
    }
    
    // Mettre à jour le temps de dernière activité
    $_SESSION['login_time'] = time();
    return true;
}
?>