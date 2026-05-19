<?php
/**
 * Gestion des évaluations par le professeur
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Traitement du formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter_evaluation'])) {
    $etudiant_id = intval($_POST['etudiant_id']);
    $matiere_id = !empty($_POST['matiere_id']) ? intval($_POST['matiere_id']) : 'NULL';
    $type = $conn->real_escape_string($_POST['type']);
    $description = $conn->real_escape_string($_POST['description']);
    $date_evaluation = $conn->real_escape_string($_POST['date_evaluation']);
    
    // Validation du type
    $types_valides = ['absence', 'perturbation', 'remarque'];
    if (!in_array($type, $types_valides)) {
        $message = "Type d'évaluation invalide.";
        $message_type = 'error';
    } else {
        // Insérer l'évaluation
        $matiere_sql = ($matiere_id !== 'NULL') ? "$matiere_id" : "NULL";
        $sql = "INSERT INTO evaluations (etudiant_id, professeur_id, matiere_id, type, description, date_evaluation) 
                VALUES ($etudiant_id, $professeur_id, $matiere_sql, '$type', '$description', '$date_evaluation')";
        
        if ($conn->query($sql) === TRUE) {
            $message = "Évaluation enregistrée avec succès.";
            $message_type = 'success';
            
            // Vérifier les absences répétées
            if ($type == 'absence') {
                verifierAbsencesRepetees($etudiant_id);
            }
        } else {
            $message = "Erreur lors de l'ajout : " . $conn->error;
            $message_type = 'error';
        }
    }
}

// Traitement de la suppression
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    $sql = "DELETE FROM evaluations WHERE id = $id AND professeur_id = $professeur_id";
    
    if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
        $message = "Évaluation supprimée avec succès.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la suppression ou évaluation non trouvée.";
        $message_type = 'error';
    }
}

// Récupérer les données pour les formulaires
$etudiants_sql = "SELECT DISTINCT e.id, e.nom_complet, e.classe 
                  FROM etudiants e 
                  JOIN resultats r ON e.id = r.etudiant_id 
                  WHERE r.professeur_id = $professeur_id 
                  ORDER BY e.nom_complet";
$etudiants_result = $conn->query($etudiants_sql);

$matieres_sql = "SELECT id, nom FROM matieres ORDER BY nom";
$matieres_result = $conn->query($matieres_sql);

// Récupérer les évaluations du professeur
$evaluations_sql = "SELECT e.*, et.nom_complet, et.classe, m.nom as matiere_nom
                    FROM evaluations e
                    JOIN etudiants et ON e.etudiant_id = et.id
                    LEFT JOIN matieres m ON e.matiere_id = m.id
                    WHERE e.professeur_id = $professeur_id
                    ORDER BY e.date_evaluation DESC";
$evaluations_result = $conn->query($evaluations_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des évaluations</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Professeur</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php">Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php" class="active">Évaluations</a></li>
                    <li><a href="mes_classes.php">Mes classes</a></li>
                    <li><a href="profil.php">Mon profil</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Gestion des évaluations</h1>
                <p>Absences, perturbations et remarques</p>
            </header>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout -->
            <div class="form-section">
                <h2>Nouvelle évaluation</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="etudiant_id">Étudiant :</label>
                        <select id="etudiant_id" name="etudiant_id" required>
                            <option value="">Sélectionner un étudiant</option>
                            <?php 
                            // Réexécuter la requête
                            $etudiants_result2 = $conn->query($etudiants_sql);
                            while($etudiant = $etudiants_result2->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $etudiant['id']; ?>">
                                <?php echo safe($etudiant['nom_complet'] . ' (' . $etudiant['classe'] . ')'); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="matiere_id">Matière :</label>
                        <select id="matiere_id" name="matiere_id">
                            <option value="">Sélectionner une matière (facultatif)</option>
                            <?php 
                            $matieres_result2 = $conn->query($matieres_sql);
                            while($matiere = $matieres_result2->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $matiere['id']; ?>">
                                <?php echo safe($matiere['nom']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Type d'évaluation :</label>
                        <select id="type" name="type" required>
                            <option value="absence">Absence</option>
                            <option value="perturbation">Perturbation en classe</option>
                            <option value="remarque">Remarque positive</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_evaluation">Date :</label>
                        <input type="date" id="date_evaluation" name="date_evaluation" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description :</label>
                        <textarea id="description" name="description" 
                                  rows="3" placeholder="Description détaillée (facultatif)"></textarea>
                    </div>
                    
                    <button type="submit" name="ajouter_evaluation" class="btn btn-primary">
                        Enregistrer l'évaluation
                    </button>
                </form>
            </div>
            
            <!-- Liste des évaluations -->
            <div class="table-container">
                <h2>Mes évaluations enregistrées</h2>
                
                <div class="filters">
                    <div class="filter-group">
                        <div class="filter-item">
                            <select id="filterType" onchange="filterEvaluations()">
                                <option value="">Tous les types</option>
                                <option value="absence">Absences</option>
                                <option value="perturbation">Perturbations</option>
                                <option value="remarque">Remarques</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <?php if ($evaluations_result->num_rows > 0): ?>
                <table id="evaluationsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Étudiant</th>
                            <th>Classe</th>
                            <th>Type</th>
                            <th>Matière</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($evaluation = $evaluations_result->fetch_assoc()): ?>
                        <tr data-type="<?php echo $evaluation['type']; ?>">
                            <td><?php echo formatDate($evaluation['date_evaluation']); ?></td>
                            <td><?php echo safe($evaluation['nom_complet']); ?></td>
                            <td><?php echo safe($evaluation['classe']); ?></td>
                            <td>
                                <span class="badge 
                                    <?php echo $evaluation['type'] == 'absence' ? 'badge-warning' : 
                                           ($evaluation['type'] == 'perturbation' ? 'badge-danger' : 'badge-success'); ?>">
                                    <?php 
                                    switch($evaluation['type']) {
                                        case 'absence': echo 'Absence'; break;
                                        case 'perturbation': echo 'Perturbation'; break;
                                        case 'remarque': echo 'Remarque'; break;
                                        default: echo $evaluation['type'];
                                    }
                                    ?>
                                </span>
                            </td>
                            <td><?php echo safe($evaluation['matiere_nom']); ?></td>
                            <td><?php echo safe($evaluation['description']); ?></td>
                            <td>
                                <a href="?supprimer=<?php echo $evaluation['id']; ?>"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette évaluation ?')"
                                   class="btn btn-danger btn-small">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Vous n'avez pas encore enregistré d'évaluations.</p>
                <?php endif; ?>
            </div>
            
            <!-- Guide des évaluations -->
            <div class="form-section">
                <h2>Guide des évaluations</h2>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px;">
                    <ul style="list-style-type: none; padding: 0;">
                        <li>📝 <strong>Absence :</strong> Signaler quand un étudiant est absent. Le système alerte automatiquement après 3 absences.</li>
                        <li>⚠️ <strong>Perturbation :</strong> Comportement perturbateur en classe (bavardages, non-respect des règles).</li>
                        <li>✅ <strong>Remarque positive :</strong> Valoriser les bons comportements, la participation et les progrès.</li>
                    </ul>
                    <p class="mt-2 text-muted">Les évaluations permettent de suivre le comportement et l'assiduité des étudiants.</p>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>