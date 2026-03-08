<?php
/**
 * API de déconnexion
 * Détruit la session et redirige vers la page d'accueil
 */

// Inclure la gestion des sessions
require_once '../includes/session.php';

// Détruire la session
destroyUserSession();

// Supprimer le cookie "remember me" s'il existe
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/');
}

// Si c'est une requête AJAX
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Déconnexion réussie'
    ]);
    exit();
}

// Sinon, rediriger vers la page d'accueil
header('Location: ../home.html');
exit();
?>