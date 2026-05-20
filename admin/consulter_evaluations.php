<?php
/**
 * Consultation des évaluations (absences, perturbations, remarques)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

$message = '';
$message_type = '';

// Supprimer une évaluation
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $sql = "DELETE FROM evaluations WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Évaluation supprimée avec succès.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la suppression : " . $conn->error;
        $message_type = 'error';
    }
}

// Récupérer les filtres
$filtre_etudiant = isset($_GET['etudiant']) ? intval($_GET['etudiant']) : 0;
$filtre_type = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : '';
$filtre_matiere = isset($_GET['matiere']) ? intval($_GET['matiere']) : 0;
$filtre_date_debut = isset($_GET['date_debut']) ? $conn->real_escape_string($_GET['date_debut']) : '';
$filtre_date_fin = isset($_GET['date_fin']) ? $conn->real_escape_string($_GET['date_fin']) : '';

// Construire la requête avec filtres
$where = array();
$params = array();

if ($filtre_etudiant > 0) {
    $where[] = "e.etudiant_id = ?";
    $params[] = $filtre_etudiant;
}

if (!empty($filtre_type)) {
    $where[] = "e.type = ?";
    $params[] = $filtre_type;
}

if ($filtre_matiere > 0) {
    $where[] = "e.matiere_id = ?";
    $params[] = $filtre_matiere;
}

if (!empty($filtre_date_debut)) {
    $where[] = "e.date_evaluation >= ?";
    $params[] = $filtre_date_debut;
}

if (!empty($filtre_date_fin)) {
    $where[] = "e.date_evaluation <= ?";
    $params[] = $filtre_date_fin;
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Requête pour les évaluations
$evaluations_sql = "SELECT e.*, et.nom_complet as etudiant_nom, et.classe,
                           m.nom as matiere_nom, u.nom as professeur_nom
                    FROM evaluations e
                    JOIN etudiants et ON e.etudiant_id = et.id
                    LEFT JOIN matieres m ON e.matiere_id = m.id
                    JOIN utilisateurs u ON e.professeur_id = u.id
                    $where_clause
                    ORDER BY e.date_evaluation DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($evaluations_sql);
    $types = '';
    foreach ($params as $param) {
        if (is_int($param)) {
            $types .= 'i';
        } else {
            $types .= 's';
        }
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $evaluations_result = $stmt->get_result();
} else {
    $evaluations_result = $conn->query($evaluations_sql);
}

// Récupérer les données pour les filtres
$etudiants_sql = "SELECT id, nom_complet FROM etudiants ORDER BY nom_complet";
$etudiants_result = $conn->query($etudiants_sql);

$matieres_sql = "SELECT id, nom FROM matieres ORDER BY nom";
$matieres_result = $conn->query($matieres_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation des évaluations</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <span class="sidebar-logo" aria-hidden="true">🏫</span>
                <h2>Scolarité Pro</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
                <small><?php echo translateRole($_SESSION['user_role']); ?></small>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">🏠 Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">👨‍🏫 Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">👨‍🎓 Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">📊 Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php" class="active">📝 Consulter les évaluations</a></li>
                    <li><a href="alertes.php">⚠️ Alertes du système</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage -->
            <?php echo renderBreadcrumbs(['Consulter les évaluations' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>📝 Consultation des évaluations</h1>
                    <p>Visualisez les absences, les remarques comportementales et académiques</p>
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
            
            <!-- Filtres -->
            <div class="card form-section">
                <h2 style="margin-bottom: 1.25rem;">🔍 Filtres de recherche</h2>
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.25rem; align-items: flex-end;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="etudiant">Étudiant :</label>
                            <select id="etudiant" name="etudiant" class="form-control">
                                <option value="">Tous les étudiants</option>
                                <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                                <option value="<?php echo $etudiant['id']; ?>"
                                    <?php echo $filtre_etudiant == $etudiant['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($etudiant['nom_complet']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="type">Type :</label>
                            <select id="type" name="type" class="form-control">
                                <option value="">Tous les types</option>
                                <option value="absence" <?php echo $filtre_type == 'absence' ? 'selected' : ''; ?>>Absence / Retard</option>
                                <option value="perturbation" <?php echo $filtre_type == 'perturbation' ? 'selected' : ''; ?>>Perturbation</option>
                                <option value="remarque" <?php echo $filtre_type == 'remarque' ? 'selected' : ''; ?>>Remarque</option>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="matiere">Matière :</label>
                            <select id="matiere" name="matiere" class="form-control">
                                <option value="">Toutes les matières</option>
                                <?php while($matiere = $matieres_result->fetch_assoc()): ?>
                                <option value="<?php echo $matiere['id']; ?>"
                                    <?php echo $filtre_matiere == $matiere['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($matiere['nom']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="date_debut">Date début :</label>
                            <input type="date" id="date_debut" name="date_debut" class="form-control"
                                   value="<?php echo $filtre_date_debut; ?>">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="date_fin">Date fin :</label>
                            <input type="date" id="date_fin" name="date_fin" class="form-control"
                                   value="<?php echo $filtre_date_fin; ?>">
                        </div>
                        
                        <div style="display: flex; gap: 10px; min-width: 180px;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">Filtrer</button>
                            <a href="consulter_evaluations.php" class="btn btn-secondary" style="flex: 1; text-align: center; line-height: 2.2rem;">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Évaluations -->
            <div class="card table-container" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">📋 Évaluations comportementales et signalements</h2>
                
                <?php if ($evaluations_result->num_rows > 0): ?>
                <div class="filters" style="margin-bottom: 1.25rem;">
                    <input type="text" id="filterEvaluation" placeholder="🔍 Rechercher dans les évaluations..." 
                           class="table-filter" data-table="tableEvaluations" style="width: 100%; max-width: 400px;">
                </div>
                
                <div class="table-responsive">
                    <table id="tableEvaluations" class="table">
                        <thead>
                            <tr>
                                <th class="sortable">Date</th>
                                <th class="sortable">Étudiant</th>
                                <th class="sortable">Classe</th>
                                <th class="sortable">Type</th>
                                <th class="sortable">Matière</th>
                                <th>Description / Observations</th>
                                <th class="sortable">Professeur</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($evaluation = $evaluations_result->fetch_assoc()): ?>
                            <tr class="evaluation-<?php echo $evaluation['type']; ?>">
                                <td><?php echo formatDate($evaluation['date_evaluation']); ?></td>
                                <td><strong><?php echo safe($evaluation['etudiant_nom']); ?></strong></td>
                                <td><span class="badge badge-info"><?php echo safe($evaluation['classe']); ?></span></td>
                                <td>
                                    <?php 
                                    $type = $evaluation['type'];
                                    $badgeClass = 'badge-success';
                                    if ($type === 'absence') $badgeClass = 'badge-warning';
                                    elseif ($type === 'perturbation') $badgeClass = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $badgeClass; ?>">
                                        <?php echo translateEvaluationType($type); ?>
                                    </span>
                                </td>
                                <td><?php echo $evaluation['matiere_nom'] ? safe($evaluation['matiere_nom']) : '<span style="color:var(--text-muted); font-style:italic;">Générale</span>'; ?></td>
                                <td><?php echo safe($evaluation['description']); ?></td>
                                <td><?php echo safe($evaluation['professeur_nom']); ?></td>
                                <td class="no-print">
                                    <a href="?supprimer=<?php echo $evaluation['id']; ?>"
                                       class="btn btn-danger btn-small confirm-action"
                                       data-confirm-title="Supprimer l'évaluation"
                                       data-confirm-text="Voulez-vous vraiment supprimer ce signalement ?"
                                       data-confirm-icon="🗑️">
                                        🗑️ Supprimer
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Statistiques -->
                <div class="card" style="margin-top: 2.5rem; background: var(--bg-hover);">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 8px;">📊 Statistiques des évaluations affichées</h3>
                    <?php
                    // Recalculer les statistiques
                    $evaluations_result->data_seek(0);
                    $total = 0;
                    $absences = 0;
                    $perturbations = 0;
                    $remarques = 0;
                    
                    while($row = $evaluations_result->fetch_assoc()) {
                        $total++;
                        switch($row['type']) {
                            case 'absence': $absences++; break;
                            case 'perturbation': $perturbations++; break;
                            case 'remarque': $remarques++; break;
                        }
                    }
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3>Total signalements</h3>
                            <div class="stat-value"><?php echo $total; ?></div>
                        </div>
                        <div class="stat-card">
                            <h3>Absences & Retards</h3>
                            <div class="stat-value" style="color: var(--warning);"><?php echo $absences; ?></div>
                            <small style="font-weight: bold;"><?php echo $total > 0 ? round(($absences / $total) * 100, 1) : 0; ?>% de la sélection</small>
                        </div>
                        <div class="stat-card">
                            <h3>Perturbations comportement</h3>
                            <div class="stat-value" style="color: var(--danger);"><?php echo $perturbations; ?></div>
                            <small style="font-weight: bold; color: var(--danger);"><?php echo $total > 0 ? round(($perturbations / $total) * 100, 1) : 0; ?>% de la sélection</small>
                        </div>
                        <div class="stat-card">
                            <h3>Remarques positives</h3>
                            <div class="stat-value" style="color: var(--success);"><?php echo $remarques; ?></div>
                            <small style="font-weight: bold; color: var(--success);"><?php echo $total > 0 ? round(($remarques / $total) * 100, 1) : 0; ?>% de la sélection</small>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="no-print" style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: flex-end;">
                    <button onclick="exportToCSV('tableEvaluations', 'evaluations.csv')" 
                            class="btn btn-success">
                        📥 Exporter en CSV
                    </button>
                    <button onclick="exportToPDF('tableEvaluations', 'Registre des évaluations')" 
                            class="btn btn-warning">
                        🖨️ Exporter en PDF d'impression
                    </button>
                </div>
                
                <?php else: ?>
                <p class="no-data"><span>📝</span>Aucune évaluation trouvée avec ces critères.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>