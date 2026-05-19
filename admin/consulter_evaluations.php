<?php
/**
 * Consultation des évaluations (absences, perturbations)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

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
                <h2>Administration</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php" class="active">Consulter les évaluations</a></li>
                    <li><a href="alertes.php">Alertes du système</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Consultation des évaluations</h1>
                <p>Absences, perturbations et remarques</p>
            </header>
            
            <!-- Filtres -->
            <div class="form-section">
                <h2>Filtres de recherche</h2>
                <form method="GET" action="">
                    <div class="filter-group">
                        <div class="filter-item">
                            <label for="etudiant">Étudiant :</label>
                            <select id="etudiant" name="etudiant">
                                <option value="">Tous les étudiants</option>
                                <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                                <option value="<?php echo $etudiant['id']; ?>"
                                    <?php echo $filtre_etudiant == $etudiant['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($etudiant['nom_complet']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="type">Type :</label>
                            <select id="type" name="type">
                                <option value="">Tous les types</option>
                                <option value="absence" <?php echo $filtre_type == 'absence' ? 'selected' : ''; ?>>Absence</option>
                                <option value="perturbation" <?php echo $filtre_type == 'perturbation' ? 'selected' : ''; ?>>Perturbation</option>
                                <option value="remarque" <?php echo $filtre_type == 'remarque' ? 'selected' : ''; ?>>Remarque</option>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="matiere">Matière :</label>
                            <select id="matiere" name="matiere">
                                <option value="">Toutes les matières</option>
                                <?php while($matiere = $matieres_result->fetch_assoc()): ?>
                                <option value="<?php echo $matiere['id']; ?>"
                                    <?php echo $filtre_matiere == $matiere['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($matiere['nom']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="date_debut">Date début :</label>
                            <input type="date" id="date_debut" name="date_debut" 
                                   value="<?php echo $filtre_date_debut; ?>">
                        </div>
                        
                        <div class="filter-item">
                            <label for="date_fin">Date fin :</label>
                            <input type="date" id="date_fin" name="date_fin" 
                                   value="<?php echo $filtre_date_fin; ?>">
                        </div>
                        
                        <div class="filter-item">
                            <button type="submit" class="btn btn-primary">Filtrer</button>
                            <a href="consulter_evaluations.php" class="btn btn-secondary">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Évaluations -->
            <div class="table-container">
                <h2>Évaluations des étudiants</h2>
                
                <?php if ($evaluations_result->num_rows > 0): ?>
                <div class="filters">
                    <input type="text" id="filterEvaluation" placeholder="Rechercher dans les évaluations..." 
                           class="table-filter" data-table="tableEvaluations">
                </div>
                
                <table id="tableEvaluations">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Étudiant</th>
                            <th>Type</th>
                            <th>Matière</th>
                            <th>Description</th>
                            <th>Professeur</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($evaluation = $evaluations_result->fetch_assoc()): ?>
                        <tr class="evaluation-<?php echo $evaluation['type']; ?>">
                            <td><?php echo formatDate($evaluation['date_evaluation']); ?></td>
                            <td><?php echo safe($evaluation['etudiant_nom']); ?></td>
                            <td>
                                <span class="badge 
                                    <?php echo $evaluation['type'] == 'absence' ? 'badge-warning' : 
                                           ($evaluation['type'] == 'perturbation' ? 'badge-danger' : 'badge-success'); ?>">
                                    <?php echo $evaluation['type']; ?>
                                </span>
                            </td>
                            <td><?php echo safe($evaluation['matiere_nom']); ?></td>
                            <td><?php echo safe($evaluation['description']); ?></td>
                            <td><?php echo safe($evaluation['professeur_nom']); ?></td>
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
                
                <!-- Statistiques -->
                <div class="form-section">
                    <h3>Statistiques des évaluations</h3>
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
                            <h3>Total évaluations</h3>
                            <div class="stat-value"><?php echo $total; ?></div>
                        </div>
                        <div class="stat-card">
                            <h3>Absences</h3>
                            <div class="stat-value"><?php echo $absences; ?></div>
                            <small><?php echo $total > 0 ? round(($absences / $total) * 100, 1) : 0; ?>%</small>
                        </div>
                        <div class="stat-card">
                            <h3>Perturbations</h3>
                            <div class="stat-value"><?php echo $perturbations; ?></div>
                            <small><?php echo $total > 0 ? round(($perturbations / $total) * 100, 1) : 0; ?>%</small>
                        </div>
                        <div class="stat-card">
                            <h3>Remarques</h3>
                            <div class="stat-value"><?php echo $remarques; ?></div>
                            <small><?php echo $total > 0 ? round(($remarques / $total) * 100, 1) : 0; ?>%</small>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                    <button onclick="exportToCSV('tableEvaluations', 'evaluations.csv')" 
                            class="btn btn-success">
                        Exporter en CSV
                    </button>
                    <button onclick="exportToPDF('tableEvaluations', 'Évaluations')" 
                            class="btn btn-warning">
                        Exporter en PDF
                    </button>
                </div>
                
                <?php else: ?>
                <p class="no-data">Aucune évaluation trouvée avec ces critères.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>