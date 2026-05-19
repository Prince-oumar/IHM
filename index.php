<?php
/**
 * Page d'accueil - Redirection vers login ou dashboard
 */
session_start();

// Vérifier si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    // Rediriger selon le rôle
    if ($_SESSION['user_role'] == 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: professeur/dashboard.php");
    }
    exit();
} else {
    // Rediriger vers la page de connexion
    header("Location: login.php");
    exit();
}
?>