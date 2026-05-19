<?php
/**
 * Gestion des résultats par le professeur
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
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter_resultat'])) {
    $etudiant_id = intval($_POST['etudiant_id']);
    $matiere_id = intval($_POST['matiere_id']);
    $trimestre = intval($_POST['trimestre']);
    $note = floatval($_POST['note']);
    $appreciation = $conn->real_escape_string($_POST['appreciation']);
    
    // Vérifier si un résultat existe déjà pour cet étudiant, matière et trimestre
    $check_sql = "SELECT id FROM resultats 
                  WHERE etudiant_id = $etudiant_id 
                  AND matiere_id = $matiere_id 
                  AND trimestre = $trimestre 
                  AND professeur_id = $professeur_id";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $message = "Un résultat existe déjà pour cet étudiant, matière et trimestre.";
        $message_type = 'error';
    } else {
        // Insérer le résultat
        $sql = "INSERT INTO resultats (etudiant_id, matiere_id, professeur_id, trimestre, note, appreciation) 
                VALUES ($etudiant_id, $matiere_id, $professeur_id, $trimestre, $note, '$appreciation')";
        
        if ($conn->query($sql) === TRUE) {
            $message = "Résultat ajouté avec succès.";
            $message_type = 'success';
            
            // Générer une alerte si la note est inférieure à 10
            if ($note < 10) {
                $etudiant_sql = "SELECT nom_complet FROM etudiants WHERE id = $etudiant_id";
                $matiere_sql = "SELECT nom FROM matieres WHERE id = $matiere_id";
                
                $etudiant_result = $conn->query($etudiant_sql);
                $matiere_result = $conn->query($matiere_sql);
                
                if ($etudiant_result->num_rows > 0 && $matiere_result->num_rows > 0) {
                    $etudiant = $etudiant_result->fetch_assoc();
                    $matiere = $matiere_result->fetch_assoc();
                    
                    $alerte_message = "Note de $note/20 en $matiere[nom] (Trimestre $trimestre)";
                    genererAlerte($etudiant_id, 'difficulte', $alerte_message);
                }
            }
        } else {
            $message = "Erreur lors de l'ajout : " . $conn->error;
            $message_type = 'error';
        }
    }
}

// Traitement de la modification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_resultat'])) {
    $id = intval($_POST['id']);
    $note = floatval($_POST['note']);
    $appreciation = $conn->real_escape_string($_POST['appreciation']);
    
    $sql = "UPDATE resultats SET note = $note, appreciation = '$appreciation' 
            WHERE id = $id AND professeur_id = $professeur_id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Résultat modifié avec succès.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la modification : " . $conn->error;
        $message_type = 'error';
    }
}

// Traitement de la suppression
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    $sql = "DELETE FROM resultats WHERE id = $id AND professeur_id = $professeur_id";
    
    if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
        $message = "Résultat supprimé avec succès.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la suppression ou résultat non trouvé.";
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

// Récupérer les résultats du professeur
$resultats_sql = "SELECT r.*, e.nom_complet, e.classe, m.nom as matiere_nom
                  FROM resultats r
                  JOIN etudiants e ON r.etudiant_id = e.id
                  JOIN matieres m ON r.matiere_id = m.id
                  WHERE r.professeur_id = $professeur_id
                  ORDER BY r.date_ajout DESC";
$resultats_result = $conn->query($resultats_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des résultats</title>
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
                    <li><a href="gestion_resultats.php" class="active">Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">Évaluations</a></li>
                    <li><a href="mes_classes.php">Mes classes</a></li>
                    <li><a href="profil.php">Mon profil</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Gestion des résultats</h1>
                <p>Ajouter, modifier ou supprimer des résultats</p>
            </header>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout -->
            <div class="form-section">
                <h2>Ajouter un nouveau résultat</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="etudiant_id">Étudiant :</label>
                        <select id="etudiant_id" name="etudiant_id" required>
                            <option value="">Sélectionner un étudiant</option>
                            <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                            <option value="<?php echo $etudiant['id']; ?>">
                                <?php echo safe($etudiant['nom_complet'] . ' (' . $etudiant['classe'] . ')'); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="matiere_id">Matière :</label>
                        <select id="matiere_id" name="matiere_id" required>
                            <option value="">Sélectionner une matière</option>
                            <?php while($matiere = $matieres_result->fetch_assoc()): ?>
                            <option value="<?php echo $matiere['id']; ?>">
                                <?php echo safe($matiere['nom']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="trimestre">Trimestre :</label>
                        <select id="trimestre" name="trimestre" required>
                            <option value="1">Trimestre 1</option>
                            <option value="2">Trimestre 2</option>
                            <option value="3">Trimestre 3</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="note">Note :</label>
                        <input type="number" id="note" name="note" 
                               min="0" max="20" step="0.01" required 
                               placeholder="Note sur 20">
                    </div>
                    
                    <div class="form-group">
                        <label for="appreciation">Appréciation :</label>
                        <textarea id="appreciation" name="appreciation" 
                                  rows="3" placeholder="Commentaire facultatif"></textarea>
                    </div>
                    
                    <button type="submit" name="ajouter_resultat" class="btn btn-primary">
                        Ajouter le résultat
                    </button>
                </form>
            </div>
            
            <!-- Liste des résultats -->
            <div class="table-container">
                <h2>Mes résultats enregistrés</h2>
                
                <?php if ($resultats_result->num_rows > 0): ?>
                <div class="filters">
                    <input type="text" id="filterResultat" placeholder="Rechercher un résultat..." 
                           class="table-filter" data-table="tableMesResultats">
                </div>
                
                <table id="tableMesResultats">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Classe</th>
                            <th>Matière</th>
                            <th>Trimestre</th>
                            <th>Note</th>
                            <th>Appréciation</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($resultat = $resultats_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo safe($resultat['nom_complet']); ?></td>
                            <td><?php echo safe($resultat['classe']); ?></td>
                            <td><?php echo safe($resultat['matiere_nom']); ?></td>
                            <td><?php echo $resultat['trimestre']; ?></td>
                            <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                               ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                <strong><?php echo $resultat['note']; ?>/20</strong>
                            </td>
                            <td><?php echo safe($resultat['appreciation']); ?></td>
                            <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                            <td>
                                <button onclick="showEditModal(<?php echo $resultat['id']; ?>, 
                                         <?php echo $resultat['note']; ?>, 
                                         '<?php echo safe($resultat['appreciation']); ?>')"
                                        class="btn btn-warning btn-small">
                                    Modifier
                                </button>
                                
                                <a href="?supprimer=<?php echo $resultat['id']; ?>"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce résultat ?')"
                                   class="btn btn-danger btn-small">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Vous n'avez pas encore ajouté de résultats.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification -->
    <div id="editModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
         width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); padding: 20px;">
        <div style="background: white; margin: 5% auto; padding: 20px; border-radius: 8px; 
             max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
            <h2>Modifier le résultat</h2>
            <form method="POST" action="">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label for="editNote">Note :</label>
                    <input type="number" id="editNote" name="note" 
                           min="0" max="20" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="editAppreciation">Appréciation :</label>
                    <textarea id="editAppreciation" name="appreciation" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="modifier_resultat" class="btn btn-primary">
                        Enregistrer
                    </button>
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Fonctions pour les modals
    function showEditModal(id, note, appreciation) {
        document.getElementById('editId').value = id;
        document.getElementById('editNote').value = note;
        document.getElementById('editAppreciation').value = appreciation;
        document.getElementById('editModal').style.display = 'block';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        if (event.target.id === 'editModal') {
            hideModal('editModal');
        }
    }
    
    // Validation de la note
    document.getElementById('note').addEventListener('change', function() {
        const note = parseFloat(this.value);
        if (note < 0 || note > 20) {
            alert('La note doit être comprise entre 0 et 20.');
            this.value = Math.min(20, Math.max(0, note));
        }
    });
    </script>
</body>
</html>