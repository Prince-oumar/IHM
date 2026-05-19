<?php 
/**
 * Fonctions d'authentification et autorisation
 */

/**
 * Vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Rediriger vers la connexion si non connecté
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

/**
 * Vérifier le rôle de l'utilisateur
 * @param string $role Le rôle requis
 */
function checkRole($role) {
    requireLogin();
    
    if ($_SESSION['user_role'] != $role) {
        // Journaliser la tentative d'accès non autorisé
        error_log("Tentative d'accès non autorisé. User ID: " . $_SESSION['user_id'] . ", Role: " . $_SESSION['user_role'] . ", Required: " . $role);
        
        // Afficher un message d'erreur
        die("<div style='padding: 20px; text-align: center;'>
                <h2>Accès refusé</h2>
                <p>Vous n'avez pas les permissions nécessaires pour accéder à cette page.</p>
                <a href='../index.php'>Retour à l'accueil</a>
             </div>");
    }
}

/**
 * Vérifier si l'utilisateur est administrateur
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] == 'admin';
}

/**
 * Vérifier si l'utilisateur est professeur
 */
function isProfessor() {
    return isLoggedIn() && $_SESSION['user_role'] == 'professeur';
}

/**
 * Obtenir le nom de l'utilisateur connecté
 */
function getUserName() {
    return isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Utilisateur';
}

/**
 * Obtenir l'ID de l'utilisateur connecté
 */
function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
}

/**
 * Obtenir le rôle de l'utilisateur connecté
 */
function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : '';
}
?>