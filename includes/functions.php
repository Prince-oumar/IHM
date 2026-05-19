<?php
/**
 * Fonctions utilitaires
 */
require_once 'config.php';

/**
 * Générer une alerte pour un étudiant - CORRIGÉ (protection injection)
 */
function genererAlerte($etudiant_id, $type, $message) {
    global $conn;
    
    // Validation du type
    $types_valides = ['difficulte', 'absence_repetee', 'baisse_performance', 'excellence'];
    if (!in_array($type, $types_valides)) {
        return false;
    }
    
    $sql = "INSERT INTO alertes (etudiant_id, type_alerte, message, statut) 
            VALUES (?, ?, ?, 'non_lu')";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("iss", $etudiant_id, $type, $message);
    $result = $stmt->execute();
    $stmt->close();
    
    return $result;
}

/**
 * Vérifier les absences répétées d'un étudiant
 */
function verifierAbsencesRepetees($etudiant_id) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as nb_absences 
            FROM evaluations 
            WHERE etudiant_id = ? 
            AND type = 'absence' 
            AND date_evaluation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $etudiant_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if ($row['nb_absences'] >= 3) {
            // Récupérer le nom de l'étudiant
            $etudiant_sql = "SELECT nom_complet FROM etudiants WHERE id = ?";
            $stmt2 = $conn->prepare($etudiant_sql);
            $stmt2->bind_param("i", $etudiant_id);
            $stmt2->execute();
            $etudiant_result = $stmt2->get_result();
            
            if ($etudiant = $etudiant_result->fetch_assoc()) {
                $message = "L'étudiant " . $etudiant['nom_complet'] . 
                          " a " . $row['nb_absences'] . 
                          " absences dans les 30 derniers jours";
                
                genererAlerte($etudiant_id, 'absence_repetee', $message);
            }
        }
    }
}

/**
 * Calculer la moyenne d'un étudiant dans une matière
 */
function calculerMoyenneMatiere($etudiant_id, $matiere_id) {
    global $conn;
    
    $sql = "SELECT AVG(note) as moyenne 
            FROM resultats 
            WHERE etudiant_id = ? AND matiere_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $etudiant_id, $matiere_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['moyenne'] ? round($row['moyenne'], 2) : 0;
    }
    
    return 0;
}

/**
 * Obtenir les statistiques générales
 */
function getStatsGenerales() {
    global $conn;
    
    $stats = array();
    
    // Nombre d'étudiants
    $result = $conn->query("SELECT COUNT(*) as total FROM etudiants");
    $stats['etudiants'] = $result->fetch_assoc()['total'];
    
    // Nombre de professeurs
    $result = $conn->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'professeur'");
    $stats['professeurs'] = $result->fetch_assoc()['total'];
    
    // Nombre de résultats
    $result = $conn->query("SELECT COUNT(*) as total FROM resultats");
    $stats['resultats'] = $result->fetch_assoc()['total'];
    
    // Nombre d'alertes non lues
    $result = $conn->query("SELECT COUNT(*) as total FROM alertes WHERE statut = 'non_lu'");
    $stats['alertes'] = $result->fetch_assoc()['total'];
    
    // Nombre d'évaluations
    $result = $conn->query("SELECT COUNT(*) as total FROM evaluations");
    $stats['evaluations'] = $result->fetch_assoc()['total'];
    
    return $stats;
}

/**
 * Obtenir les classes disponibles
 */
function getClasses() {
    global $conn;
    
    $classes = array();
    $result = $conn->query("SELECT DISTINCT classe FROM etudiants WHERE classe IS NOT NULL ORDER BY classe");
    
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row['classe'];
    }
    
    return $classes;
}

/**
 * Formater une date
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    if ($timestamp === false) return '';
    return date($format, $timestamp);
}

/**
 * Sécuriser l'affichage HTML
 */
function safe($data) {
    if ($data === null) return '';
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Rediriger avec un message
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
    header("Location: $url");
    exit();
}

/**
 * Afficher les messages flash
 */
function displayFlashMessage() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'] ?? 'info';
        $message = $_SESSION['message'];
        
        echo "<div class='alert alert-$type'>" . safe($message) . "</div>";
        
        // Supprimer le message après affichage
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

/**
 * Valider une note
 */
function validerNote($note) {
    $note = floatval($note);
    return ($note >= 0 && $note <= 20);
}

/**
 * Obtenir la mention en fonction de la note
 */
function getMention($note) {
    if ($note < 10) return 'Insuffisant';
    if ($note < 12) return 'Passable';
    if ($note < 14) return 'Assez bien';
    if ($note < 16) return 'Bien';
    if ($note < 18) return 'Très bien';
    return 'Excellent';
}
?>