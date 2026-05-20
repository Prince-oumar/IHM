<?php
/**
 * Consultation des résultats
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

// Récupérer les filtres
$filtre_etudiant = isset($_GET['etudiant']) ? intval($_GET['etudiant']) : 0;
$filtre_classe = isset($_GET['classe']) ? $conn->real_escape_string($_GET['classe']) : '';
$filtre_matiere = isset($_GET['matiere']) ? intval($_GET['matiere']) : 0;
$filtre_trimestre = isset($_GET['trimestre']) ? intval($_GET['trimestre']) : 0;

// Construire la requête avec filtres
$where = array();
$params = array();
$types = '';

if ($filtre_etudiant > 0) {
    $where[] = "r.etudiant_id = ?";
    $params[] = $filtre_etudiant;
    $types .= 'i';
}

if (!empty($filtre_classe)) {
    $where[] = "e.classe = ?";
    $params[] = $filtre_classe;
    $types .= 's';
}

if ($filtre_matiere > 0) {
    $where[] = "r.matiere_id = ?";
    $params[] = $filtre_matiere;
    $types .= 'i';
}

if ($filtre_trimestre > 0) {
    $where[] = "r.trimestre = ?";
    $params[] = $filtre_trimestre;
    $types .= 'i';
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Requête pour les résultats
$resultats_sql = "SELECT r.*, e.nom_complet, e.classe, e.matricule, 
                         m.nom as matiere_nom, u.nom as professeur_nom
                  FROM resultats r
                  JOIN etudiants e ON r.etudiant_id = e.id
                  JOIN matieres m ON r.matiere_id = m.id
                  JOIN utilisateurs u ON r.professeur_id = u.id
                  $where_clause
                  ORDER BY r.date_ajout DESC";

// Utilisation correcte des types pour bind_param
if (!empty($params)) {
    $stmt = $conn->prepare($resultats_sql);
    if ($stmt) {
        // Construction dynamique des types
        $bind_params = array($types);
        foreach ($params as $key => $value) {
            $bind_params[] = $value;
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind_params);
        $stmt->execute();
        $resultats_result = $stmt->get_result();
    } else {
        $resultats_result = $conn->query($resultats_sql);
    }
} else {
    $resultats_result = $conn->query($resultats_sql);
}

// Récupérer les données pour les filtres
$etudiants_sql = "SELECT id, nom_complet, matricule FROM etudiants ORDER BY nom_complet";
$etudiants_result = $conn->query($etudiants_sql);

$matieres_sql = "SELECT id, nom FROM matieres ORDER BY nom";
$matieres_result = $conn->query($matieres_sql);

$classes_sql = "SELECT DISTINCT classe FROM etudiants WHERE classe IS NOT NULL ORDER BY classe";
$classes_result = $conn->query($classes_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation des résultats</title>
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
                    <li><a href="consulter_resultats.php" class="active">📊 Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">📝 Consulter les évaluations</a></li>
                    <li><a href="alertes.php">⚠️ Alertes du système</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage -->
            <?php echo renderBreadcrumbs(['Consulter les résultats' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>📊 Consultation des résultats</h1>
                    <p>Visualisez, filtrez et analysez les résultats de l'établissement</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Filtres -->
            <div class="card form-section">
                <h2 style="margin-bottom: 1.25rem;">🔍 Filtres de recherche</h2>
                <form method="GET" action="">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; align-items: flex-end;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="etudiant">Étudiant :</label>
                            <select id="etudiant" name="etudiant" class="form-control">
                                <option value="">Tous les étudiants</option>
                                <?php 
                                $etudiants_result2 = $conn->query($etudiants_sql);
                                while($etudiant = $etudiants_result2->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $etudiant['id']; ?>"
                                    <?php echo $filtre_etudiant == $etudiant['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($etudiant['nom_complet'] . ' (' . $etudiant['matricule'] . ')'); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="classe">Classe :</label>
                            <select id="classe" name="classe" class="form-control">
                                <option value="">Toutes les classes</option>
                                <?php 
                                $classes_result2 = $conn->query($classes_sql);
                                while($classe = $classes_result2->fetch_assoc()): 
                                ?>
                                <option value="<?php echo safe($classe['classe']); ?>"
                                    <?php echo $filtre_classe == $classe['classe'] ? 'selected' : ''; ?>>
                                    <?php echo safe($classe['classe']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="matiere">Matière :</label>
                            <select id="matiere" name="matiere" class="form-control">
                                <option value="">Toutes les matières</option>
                                <?php 
                                $matieres_result2 = $conn->query($matieres_sql);
                                while($matiere = $matieres_result2->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $matiere['id']; ?>"
                                    <?php echo $filtre_matiere == $matiere['id'] ? 'selected' : ''; ?>>
                                    <?php echo safe($matiere['nom']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="trimestre">Trimestre :</label>
                            <select id="trimestre" name="trimestre" class="form-control">
                                <option value="">Tous les trimestres</option>
                                <option value="1" <?php echo $filtre_trimestre == 1 ? 'selected' : ''; ?>>Trimestre 1</option>
                                <option value="2" <?php echo $filtre_trimestre == 2 ? 'selected' : ''; ?>>Trimestre 2</option>
                                <option value="3" <?php echo $filtre_trimestre == 3 ? 'selected' : ''; ?>>Trimestre 3</option>
                            </select>
                        </div>
                        
                        <div style="display: flex; gap: 10px; min-width: 180px;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">Filtrer</button>
                            <a href="consulter_resultats.php" class="btn btn-secondary" style="flex: 1; text-align: center; line-height: 2.2rem;">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Résultats -->
            <div class="card table-container" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">📋 Notes enregistrées</h2>
                
                <?php if (isset($resultats_result) && $resultats_result->num_rows > 0): ?>
                <div class="filters" style="margin-bottom: 1.25rem;">
                    <input type="text" id="filterResultat" placeholder="🔍 Filtrer rapidement par nom, matricule ou matière..." 
                           class="table-filter" data-table="tableResultats" style="width: 100%; max-width: 400px;">
                </div>
                
                <div class="table-responsive">
                    <table id="tableResultats" class="table">
                        <thead>
                            <tr>
                                <th class="sortable">Étudiant</th>
                                <th class="sortable">Matricule</th>
                                <th class="sortable">Classe</th>
                                <th class="sortable">Matière</th>
                                <th class="sortable">Note</th>
                                <th class="sortable">Trimestre</th>
                                <th class="sortable">Professeur</th>
                                <th class="sortable">Date</th>
                                <th>Appréciation</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($resultat = $resultats_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo safe($resultat['nom_complet']); ?></strong></td>
                                <td><code class="code"><?php echo safe($resultat['matricule']); ?></code></td>
                                <td><span class="badge badge-info"><?php echo safe($resultat['classe']); ?></span></td>
                                <td><?php echo safe($resultat['matiere_nom']); ?></td>
                                <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                                   ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                    <strong><?php echo number_format($resultat['note'], 2); ?>/20</strong>
                                </td>
                                <td>Trimestre <?php echo $resultat['trimestre']; ?></td>
                                <td><?php echo safe($resultat['professeur_nom']); ?></td>
                                <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                                <td style="font-style: italic; font-size: 0.9rem; color: var(--text-color);"><?php echo safe($resultat['appreciation']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Statistiques -->
                <div class="card" style="margin-top: 2.5rem; background: var(--bg-hover);">
                    <h3 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 8px;">📊 Statistiques des résultats affichés</h3>
                    <?php
                    // Recalculer les statistiques
                    $resultats_result->data_seek(0);
                    $total = 0;
                    $count = 0;
                    $moyenne = 0;
                    $min = 20;
                    $max = 0;
                    $notes_basses = 0;
                    
                    while($row = $resultats_result->fetch_assoc()) {
                        $note = floatval($row['note']);
                        $total += $note;
                        $count++;
                        if ($note < $min) $min = $note;
                        if ($note > $max) $max = $note;
                        if ($note < 10) $notes_basses++;
                    }
                    
                    if ($count > 0) {
                        $moyenne = $total / $count;
                    } else {
                        $min = 0;
                    }
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3>Nombre de notes</h3>
                            <div class="stat-value"><?php echo $count; ?></div>
                        </div>
                        <div class="stat-card">
                            <h3>Moyenne générale</h3>
                            <div class="stat-value" style="color: var(--primary);"><?php echo number_format($moyenne, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Note minimale</h3>
                            <div class="stat-value" style="color: var(--danger);"><?php echo number_format($min, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Note maximale</h3>
                            <div class="stat-value" style="color: var(--success);"><?php echo number_format($max, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Échecs (Note < 10)</h3>
                            <div class="stat-value"><?php echo $notes_basses; ?></div>
                            <small style="font-weight: bold; color: var(--danger);"><?php echo $count > 0 ? round(($notes_basses / $count) * 100, 1) : 0; ?>% de la sélection</small>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="no-print" style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; justify-content: flex-end;">
                    <button onclick="exportToCSV('tableResultats', 'resultats_scolaires.csv')" 
                            class="btn btn-success">
                        📥 Exporter en CSV
                    </button>
                    <button onclick="exportToPDF('tableResultats', 'Résultats scolaires')" 
                            class="btn btn-warning">
                        🖨️ Exporter en PDF d'impression
                    </button>
                    <button onclick="window.print()" class="btn btn-secondary">
                        🖨️ Imprimer la page
                    </button>
                </div>
                
                <?php else: ?>
                <p class="no-data"><span>📊</span>Aucun résultat trouvé avec ces critères de recherche.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>