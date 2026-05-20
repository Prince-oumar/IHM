<?php
/**
 * Gestion des évaluations par le professeur - OPTIMISÉ ERGONOMIE (Scapin & Bastien)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];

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
        redirectWithMessage('gestion_evaluations.php', 'danger', "Type d'évaluation invalide.");
    } else {
        // Insérer l'évaluation
        $matiere_sql = ($matiere_id !== 'NULL') ? "$matiere_id" : "NULL";
        $sql = "INSERT INTO evaluations (etudiant_id, professeur_id, matiere_id, type, description, date_evaluation) 
                VALUES ($etudiant_id, $professeur_id, $matiere_sql, '$type', '$description', '$date_evaluation')";
        
        if ($conn->query($sql) === TRUE) {
            // Vérifier les absences répétées
            if ($type == 'absence') {
                verifierAbsencesRepetees($etudiant_id);
            }
            redirectWithMessage('gestion_evaluations.php', 'success', "Évaluation enregistrée avec succès.");
        } else {
            redirectWithMessage('gestion_evaluations.php', 'danger', "Erreur lors de l'ajout : " . $conn->error);
        }
    }
}

// Traitement de la suppression
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    $sql = "DELETE FROM evaluations WHERE id = $id AND professeur_id = $professeur_id";
    
    if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
        redirectWithMessage('gestion_evaluations.php', 'success', "Évaluation supprimée avec succès.");
    } else {
        redirectWithMessage('gestion_evaluations.php', 'danger', "Erreur lors de la suppression ou évaluation non trouvée.");
    }
}

// Récupérer les données pour les formulaires (Tous les étudiants pour plus de flexibilité)
$etudiants_sql = "SELECT id, nom_complet, classe FROM etudiants ORDER BY nom_complet";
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

// Pré-remplissage via GET pour fluidifier l'expérience
$selected_etudiant_id = isset($_GET['etudiant']) ? intval($_GET['etudiant']) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des évaluations - Espace Enseignant</title>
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
                    <li><a href="gestion_resultats.php">📊 Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php" class="active">📝 Évaluations & Signalements</a></li>
                    <li><a href="mes_classes.php">🏫 Mes classes</a></li>
                    <li><a href="profil.php">👤 Mon profil</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane -->
            <?php echo renderBreadcrumbs(['Évaluations & Signalements' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>📝 Évaluations & Signalements</h1>
                    <p>Enregistrez les absences, retards, perturbations ou remarques positives des étudiants</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages Flash -->
            <?php displayFlashMessage(); ?>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start;">
                <!-- Formulaire d'ajout -->
                <div class="card form-section">
                    <h2>✨ Nouvelle évaluation</h2>
                    <p class="form-helper-text" style="margin-bottom: 1.5rem;">* Champs obligatoires</p>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="etudiant_id">Étudiant : <span class="required" aria-hidden="true">*</span></label>
                            <select id="etudiant_id" name="etudiant_id" required>
                                <option value="">Sélectionner un étudiant</option>
                                <?php 
                                while($etudiant = $etudiants_result->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $etudiant['id']; ?>" <?php echo $selected_etudiant_id == $etudiant['id'] ? 'selected' : ''; ?>>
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
                                while($matiere = $matieres_result->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $matiere['id']; ?>">
                                    <?php echo safe($matiere['nom']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="type">Type d'évaluation : <span class="required" aria-hidden="true">*</span></label>
                            <select id="type" name="type" required>
                                <option value="absence">Absence ou Retard</option>
                                <option value="perturbation">Perturbation en classe</option>
                                <option value="remarque">Remarque positive</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_evaluation">Date : <span class="required" aria-hidden="true">*</span></label>
                            <input type="date" id="date_evaluation" name="date_evaluation" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description / Appréciation :</label>
                            <textarea id="description" name="description" 
                                      rows="3" placeholder="Saisissez des précisions concernant le comportement, l'absence ou le travail..."></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                            <button type="submit" name="ajouter_evaluation" class="btn btn-primary" style="flex: 1;">
                                💾 Enregistrer l'évaluation
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
                
                <!-- Guide des évaluations -->
                <div class="card form-section" style="background: var(--card-bg);">
                    <h2>📘 Guide & Conseils d'évaluation</h2>
                    <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Les évaluations permettent de suivre le comportement et l'assiduité des étudiants de façon qualitative.</p>
                    
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <div style="border-left: 4px solid var(--warning); padding: 0.5rem 1rem; background: rgba(245, 158, 11, 0.05); border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                            <h3 style="font-size: 1rem; color: var(--warning-hover); display: flex; align-items: center; gap: 8px;">
                                <span>❌</span> Absence ou Retard
                            </h3>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
                                Signalez immédiatement l'absence. Le système comptabilise automatiquement les absences sur 30 jours et déclenche une **alerte d'absences répétées** après 3 occurrences.
                            </p>
                        </div>
                        
                        <div style="border-left: 4px solid var(--danger); padding: 0.5rem 1rem; background: rgba(239, 68, 68, 0.05); border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                            <h3 style="font-size: 1rem; color: var(--danger-hover); display: flex; align-items: center; gap: 8px;">
                                <span>⚠️</span> Perturbation en classe
                            </h3>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
                                Pour tout comportement perturbateur répété ou grave (bavardages intempestifs, refus d'obéissance, matériel oublié systématiquement).
                            </p>
                        </div>
                        
                        <div style="border-left: 4px solid var(--success); padding: 0.5rem 1rem; background: rgba(16, 185, 129, 0.05); border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                            <h3 style="font-size: 1rem; color: var(--success-hover); display: flex; align-items: center; gap: 8px;">
                                <span>📝</span> Remarque positive
                            </h3>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 0.25rem;">
                                Valorisez l'étudiant ! Encouragez la participation active, les progrès notables ou une excellente attitude d'entraide en classe.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des évaluations -->
            <div class="card table-container">
                <div class="table-header-container" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <h2>📋 Historique de mes évaluations enregistrées</h2>
                    
                    <div class="filters" style="margin-top: 0;">
                        <div class="filter-group">
                            <div class="filter-item">
                                <label for="filterType" style="margin-right: 0.5rem; font-size: 0.85rem; font-weight: 500;">Filtrer par type :</label>
                                <select id="filterType" onchange="filterEvaluations()" style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">
                                    <option value="">Tous les types</option>
                                    <option value="absence">Absences</option>
                                    <option value="perturbation">Perturbations</option>
                                    <option value="remarque">Remarques</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($evaluations_result->num_rows > 0): ?>
                <table id="evaluationsTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0, 'evaluationsTable')" style="cursor: pointer;">📅 Date ↕️</th>
                            <th onclick="sortTable(1, 'evaluationsTable')" style="cursor: pointer;">👨‍🎓 Étudiant ↕️</th>
                            <th onclick="sortTable(2, 'evaluationsTable')" style="cursor: pointer;">🏫 Classe ↕️</th>
                            <th onclick="sortTable(3, 'evaluationsTable')" style="cursor: pointer;">🏷️ Type ↕️</th>
                            <th onclick="sortTable(4, 'evaluationsTable')" style="cursor: pointer;">📚 Matière ↕️</th>
                            <th>📝 Description / Notes</th>
                            <th>⚙️ Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($evaluation = $evaluations_result->fetch_assoc()): ?>
                        <tr data-type="<?php echo $evaluation['type']; ?>">
                            <td style="white-space: nowrap; font-weight: 500; color: var(--text-color);">
                                <?php echo formatDate($evaluation['date_evaluation']); ?>
                            </td>
                            <td><strong><?php echo safe($evaluation['nom_complet']); ?></strong></td>
                            <td><span class="badge" style="background: var(--primary-light); color: var(--primary);"><?php echo safe($evaluation['classe']); ?></span></td>
                            <td>
                                <span class="badge 
                                    <?php echo $evaluation['type'] == 'absence' ? 'badge-warning' : 
                                           ($evaluation['type'] == 'perturbation' ? 'badge-danger' : 'badge-success'); ?>">
                                    <?php echo translateEvaluationType($evaluation['type']); ?>
                                </span>
                            </td>
                            <td><?php echo $evaluation['matiere_nom'] ? safe($evaluation['matiere_nom']) : '<em class="text-muted">Aucune</em>'; ?></td>
                            <td>
                                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;" title="<?php echo safe($evaluation['description']); ?>">
                                    <?php echo !empty($evaluation['description']) ? safe($evaluation['description']) : '<em class="text-muted">Sans description</em>'; ?>
                                </div>
                            </td>
                            <td>
                                <a href="?supprimer=<?php echo $evaluation['id']; ?>"
                                   class="btn btn-danger btn-small confirm-action"
                                   data-confirm-title="Supprimer l'évaluation"
                                   data-confirm-text="Êtes-vous sûr de vouloir supprimer cette évaluation ? Cette action est irréversible."
                                   data-confirm-icon="warning">
                                    🗑️ Supprimer
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data" style="padding: 3rem 1rem; text-align: center;">
                    <p style="font-size: 3rem; margin-bottom: 1rem;">📭</p>
                    <h3>Aucune évaluation enregistrée</h3>
                    <p style="color: var(--text-muted); max-width: 400px; margin: 0.5rem auto 0 auto;">Vous n'avez pas encore d'évaluations enregistrées pour vos élèves.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Filtre des évaluations en temps réel
    function filterEvaluations() {
        const typeFilter = document.getElementById('filterType').value;
        const rows = document.querySelectorAll('#evaluationsTable tbody tr');
        
        rows.forEach(row => {
            const rowType = row.getAttribute('data-type');
            if (!typeFilter || rowType === typeFilter) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>