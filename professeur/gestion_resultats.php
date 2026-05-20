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
    
    // Validation de l'intervalle de note
    if ($note < 0 || $note > 20) {
        $message = "La note doit être obligatoirement comprise entre 0 et 20/20.";
        $message_type = 'error';
    } else {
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
                        
                        $alerte_message = "Note de " . number_format($note, 2) . "/20 en $matiere[nom] (Trimestre $trimestre)";
                        genererAlerte($etudiant_id, 'difficulte', $alerte_message);
                    }
                }
            } else {
                $message = "Erreur lors de l'ajout : " . $conn->error;
                $message_type = 'error';
            }
        }
    }
}

// Traitement de la modification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_resultat'])) {
    $id = intval($_POST['id']);
    $note = floatval($_POST['note']);
    $appreciation = $conn->real_escape_string($_POST['appreciation']);
    
    // Validation de la note
    if ($note < 0 || $note > 20) {
        $message = "La note doit être comprise entre 0 et 20/20.";
        $message_type = 'error';
    } else {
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

// Récupérer la liste de TOUS les étudiants de l'établissement (Résolution du bug d'affichage originel)
$etudiants_sql = "SELECT id, nom_complet, classe FROM etudiants ORDER BY nom_complet";
$etudiants_result = $conn->query($etudiants_sql);

$matieres_sql = "SELECT id, nom FROM matieres ORDER BY nom";
$matieres_result = $conn->query($matieres_sql);

// Récupérer les résultats enregistrés par ce professeur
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
    <title>Gestion des résultats - Espace Enseignant</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <span class="sidebar-logo" aria-hidden="true">🏫</span>
                <h2>Espace Prof</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
                <small><?php echo translateRole($_SESSION['user_role']); ?></small>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">🏠 Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php" class="active">📊 Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">📝 Évaluations & Signalements</a></li>
                    <li><a href="mes_classes.php">🏫 Mes classes</a></li>
                    <li><a href="profil.php">👤 Mon profil</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage -->
            <?php echo renderBreadcrumbs(['Gestion des résultats' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>📊 Saisie et gestion des résultats</h1>
                    <p>Enregistrez et gérez les notes scolaires de vos élèves</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages -->
            <?php 
            if ($message) {
                $_SESSION['message'] = $message;
                $_SESSION['message_type'] = ($message_type === 'error' ? 'danger' : $message_type);
            }
            echo displayFlashMessage(); 
            ?>
            
            <!-- Formulaire d'ajout -->
            <div class="card form-section">
                <h2 style="margin-bottom: 1.5rem;">➕ Saisir une nouvelle note</h2>
                <form method="POST" action="" class="form-validated" needs-validation>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div class="form-group">
                            <label for="etudiant_id">Étudiant <span class="required">*</span> :</label>
                            <select id="etudiant_id" name="etudiant_id" class="form-control" required>
                                <option value="">Choisir un étudiant</option>
                                <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                                <option value="<?php echo $etudiant['id']; ?>"
                                    <?php echo (($_POST['etudiant_id'] ?? '') == $etudiant['id']) ? 'selected' : ''; ?>>
                                    <?php echo safe($etudiant['nom_complet'] . ' (' . $etudiant['classe'] . ')'); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="matiere_id">Matière <span class="required">*</span> :</label>
                            <select id="matiere_id" name="matiere_id" class="form-control" required>
                                <option value="">Choisir la matière</option>
                                <?php while($matiere = $matieres_result->fetch_assoc()): ?>
                                <option value="<?php echo $matiere['id']; ?>"
                                    <?php echo (($_POST['matiere_id'] ?? '') == $matiere['id']) ? 'selected' : ''; ?>>
                                    <?php echo safe($matiere['nom']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="trimestre">Trimestre <span class="required">*</span> :</label>
                            <select id="trimestre" name="trimestre" class="form-control" required>
                                <option value="1" <?php echo (($_POST['trimestre'] ?? '') == '1') ? 'selected' : ''; ?>>Trimestre 1</option>
                                <option value="2" <?php echo (($_POST['trimestre'] ?? '') == '2') ? 'selected' : ''; ?>>Trimestre 2</option>
                                <option value="3" <?php echo (($_POST['trimestre'] ?? '') == '3') ? 'selected' : ''; ?>>Trimestre 3</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="note">Note <span class="required">*</span> :</label>
                            <input type="number" id="note" name="note" class="form-control"
                                   min="0" max="20" step="0.01" required 
                                   placeholder="Saisir note /20"
                                   value="<?php echo safe($_POST['note'] ?? ''); ?>">
                            <small style="color: var(--text-muted);">Saisie entre 0.00 et 20.00</small>
                        </div>
                    </div>
                    
                    <div class="form-group" style="margin-top: 1.25rem;">
                        <label for="appreciation">Appréciation / Observation académique :</label>
                        <textarea id="appreciation" name="appreciation" class="form-control"
                                  rows="3" placeholder="Saisir l'observation du bulletin scolaire (facultatif)..."><?php echo safe($_POST['appreciation'] ?? ''); ?></textarea>
                    </div>
                    
                    <div style="margin-top: 1.5rem; display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="reset" class="btn btn-secondary">Réinitialiser</button>
                        <button type="submit" name="ajouter_resultat" class="btn btn-primary">
                            💾 Enregistrer la note
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Liste des résultats -->
            <div class="card table-container" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">📋 Notes saisies à mon actif</h2>
                
                <?php if ($resultats_result->num_rows > 0): ?>
                <div class="filters" style="margin-bottom: 1.25rem;">
                    <input type="text" id="filterResultat" placeholder="🔍 Rechercher dans mes notes enregistrées..." 
                           class="table-filter" data-table="tableMesResultats" style="width: 100%; max-width: 400px;">
                </div>
                
                <div class="table-responsive">
                    <table id="tableMesResultats" class="table">
                        <thead>
                            <tr>
                                <th class="sortable">Étudiant</th>
                                <th class="sortable">Classe</th>
                                <th class="sortable">Matière</th>
                                <th class="sortable">Trimestre</th>
                                <th class="sortable">Note</th>
                                <th>Appréciation</th>
                                <th class="sortable">Date de saisie</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($resultat = $resultats_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo safe($resultat['nom_complet']); ?></strong></td>
                                <td><span class="badge badge-info"><?php echo safe($resultat['classe']); ?></span></td>
                                <td><?php echo safe($resultat['matiere_nom']); ?></td>
                                <td>Trimestre <?php echo $resultat['trimestre']; ?></td>
                                <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                                   ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                    <strong><?php echo number_format($resultat['note'], 2); ?>/20</strong>
                                </td>
                                <td style="font-style: italic; font-size: 0.9rem;"><?php echo safe($resultat['appreciation']); ?></td>
                                <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                                <td class="no-print">
                                    <div style="display: flex; gap: 5px;">
                                        <button onclick="showEditModal(<?php echo $resultat['id']; ?>, 
                                                 <?php echo $resultat['note']; ?>, 
                                                 '<?php echo safe(addslashes($resultat['appreciation'])); ?>')"
                                                class="btn btn-warning btn-small">
                                            ✏️ Modifier
                                        </button>
                                        
                                        <a href="?supprimer=<?php echo $resultat['id']; ?>"
                                           class="btn btn-danger btn-small confirm-action"
                                           data-confirm-title="Supprimer la note"
                                           data-confirm-text="Voulez-vous vraiment supprimer cette note ? Cela impactera la moyenne de l'élève."
                                           data-confirm-icon="🗑️">
                                            🗑️ Supprimer
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="no-data"><span>📊</span>Vous n'avez pas encore enregistré de résultats scolaires.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification glassmorphique -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Modifier la note de l'étudiant</h2>
                <button type="button" class="modal-close-btn" onclick="hideModal('editModal')" aria-label="Fermer le modal">&times;</button>
            </div>
            <form method="POST" action="" class="form-validated" needs-validation id="editForm">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label for="editNote">Note <span class="required">*</span> :</label>
                    <input type="number" id="editNote" name="note" class="form-control"
                           min="0" max="20" step="0.01" required placeholder="Note sur 20">
                    <small style="color: var(--text-muted);">La note doit être comprise entre 0 et 20/20.</small>
                </div>
                
                <div class="form-group">
                    <label for="editAppreciation">Appréciation bulletin :</label>
                    <textarea id="editAppreciation" name="appreciation" class="form-control" rows="3" placeholder="Saisir la nouvelle appréciation..."></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                    <button type="submit" name="modifier_resultat" class="btn btn-primary">
                        💾 Enregistrer les modifications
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
        document.getElementById('editModal').classList.add('active');
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    // Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target === modal) {
            hideModal('editModal');
        }
    }
    
    // Fermeture avec la touche Echap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('editModal');
            if (modal && modal.classList.contains('active')) {
                hideModal('editModal');
            }
        }
    });
    </script>
</body>
</html>