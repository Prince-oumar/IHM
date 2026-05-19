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

// CORRECTION: Utilisation correcte des types pour bind_param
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
                <h2>Administration</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php" class="active">Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">Consulter les évaluations</a></li>
                    <li><a href="alertes.php">Alertes du système</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Consultation des résultats</h1>
                <p>Visualisez et analysez les résultats des étudiants</p>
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
                                <?php 
                                // Réexécuter la requête des étudiants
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
                        
                        <div class="filter-item">
                            <label for="classe">Classe :</label>
                            <select id="classe" name="classe">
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
                        
                        <div class="filter-item">
                            <label for="matiere">Matière :</label>
                            <select id="matiere" name="matiere">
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
                        
                        <div class="filter-item">
                            <label for="trimestre">Trimestre :</label>
                            <select id="trimestre" name="trimestre">
                                <option value="">Tous les trimestres</option>
                                <option value="1" <?php echo $filtre_trimestre == 1 ? 'selected' : ''; ?>>Trimestre 1</option>
                                <option value="2" <?php echo $filtre_trimestre == 2 ? 'selected' : ''; ?>>Trimestre 2</option>
                                <option value="3" <?php echo $filtre_trimestre == 3 ? 'selected' : ''; ?>>Trimestre 3</option>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <button type="submit" class="btn btn-primary">Filtrer</button>
                            <a href="consulter_resultats.php" class="btn btn-secondary">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Résultats -->
            <div class="table-container">
                <h2>Résultats des étudiants</h2>
                
                <?php if (isset($resultats_result) && $resultats_result->num_rows > 0): ?>
                <div class="filters">
                    <input type="text" id="filterResultat" placeholder="Rechercher dans les résultats..." 
                           class="table-filter" data-table="tableResultats">
                </div>
                
                <table id="tableResultats">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Matricule</th>
                            <th>Classe</th>
                            <th>Matière</th>
                            <th>Note</th>
                            <th>Trimestre</th>
                            <th>Professeur</th>
                            <th>Date</th>
                            <th>Appréciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($resultat = $resultats_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo safe($resultat['nom_complet']); ?></td>
                            <td><?php echo safe($resultat['matricule']); ?></td>
                            <td><?php echo safe($resultat['classe']); ?></td>
                            <td><?php echo safe($resultat['matiere_nom']); ?></td>
                            <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                               ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                <strong><?php echo number_format($resultat['note'], 2); ?>/20</strong>
                            </td>
                            <td><?php echo $resultat['trimestre']; ?></td>
                            <td><?php echo safe($resultat['professeur_nom']); ?></td>
                            <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                            <td><?php echo safe($resultat['appreciation']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <!-- Statistiques -->
                <div class="form-section">
                    <h3>Statistiques des résultats</h3>
                    <?php
                    // Recalculer les statistiques
                    if (isset($resultats_result)) {
                        $resultats_result->data_seek(0);
                    }
                    $total = 0;
                    $count = 0;
                    $moyenne = 0;
                    $min = 20;
                    $max = 0;
                    $notes_basses = 0;
                    
                    if (isset($resultats_result)) {
                        while($row = $resultats_result->fetch_assoc()) {
                            $note = floatval($row['note']);
                            $total += $note;
                            $count++;
                            if ($note < $min) $min = $note;
                            if ($note > $max) $max = $note;
                            if ($note < 10) $notes_basses++;
                        }
                    }
                    
                    if ($count > 0) {
                        $moyenne = $total / $count;
                    }
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3>Nombre de notes</h3>
                            <div class="stat-value"><?php echo $count; ?></div>
                        </div>
                        <div class="stat-card">
                            <h3>Moyenne générale</h3>
                            <div class="stat-value"><?php echo round($moyenne, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Note minimale</h3>
                            <div class="stat-value"><?php echo round($min, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Note maximale</h3>
                            <div class="stat-value"><?php echo round($max, 2); ?>/20</div>
                        </div>
                        <div class="stat-card">
                            <h3>Notes < 10</h3>
                            <div class="stat-value"><?php echo $notes_basses; ?></div>
                            <small><?php echo $count > 0 ? round(($notes_basses / $count) * 100, 1) : 0; ?>%</small>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <button onclick="exportToCSV('tableResultats', 'resultats.csv')" 
                            class="btn btn-success">
                        Exporter en CSV
                    </button>
                    <button onclick="exportToPDF('tableResultats', 'Résultats scolaires')" 
                            class="btn btn-warning">
                        Exporter en PDF
                    </button>
                    <button onclick="window.print()" class="btn btn-secondary">
                        Imprimer
                    </button>
                </div>
                
                <?php else: ?>
                <p class="no-data">Aucun résultat trouvé avec ces critères.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>