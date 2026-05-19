<?php
/**
 * Configuration de la base de données
 */

// Démarrer la session si elle n'est pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'suivi_scolaire');

// Tentative de connexion
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Vérifier la connexion
    if ($conn->connect_error) {
        throw new Exception("Échec de la connexion à la base de données : " . $conn->connect_error);
    }
    
    // Définir l'encodage
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Définir le fuseau horaire
date_default_timezone_set('Africa/Nouakchott');

// Fonction pour sécuriser les données
function sanitize($data) {
    global $conn;
    return htmlspecialchars(stripslashes(trim($data)));
}
?>