<?php
/**
 * Visualisation des classes par le professeur
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];

// Récupérer les classes distinctes des étudiants suivis
$classes_sql = "SELECT DISTINCT e.classe 
                FROM etudiants e 
                JOIN resultats r ON e.id = r.etudiant_id 
                WHERE r.professeur_id = $professeur_id 
                AND e.classe IS NOT NULL 
                ORDER BY e.classe";
$classes_result = $conn->query($classes_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes classes</title>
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
                    <li><a href="gestion_evaluations.php">Évaluations</a></li>
                    <li><a href="mes_classes.php" class="active">Mes classes</a></li>
                    <li><a href="profil.php">Mon profil</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Mes classes</h1>
                <p>Visualisez vos étudiants par classe</p>
            </header>
            
            <?php if ($classes_result->num_rows > 0): ?>
                <?php while($classe_row = $classes_result->fetch_assoc()): 
                    $classe = $classe_row['classe'];
                    
                    // Récupérer les étudiants de cette classe suivis par ce professeur
                    $etudiants_sql = "SELECT e.*, 
                                (SELECT AVG(note) FROM resultats WHERE etudiant_id = e.id AND professeur_id = $professeur_id) as moyenne,
                                (SELECT COUNT(*) FROM evaluations WHERE etudiant_id = e.id AND type = 'absence' AND professeur_id = $professeur_id) as absences
                              FROM etudiants e 
                              JOIN resultats r ON e.id = r.etudiant_id 
                              WHERE r.professeur_id = $professeur_id 
                              AND e.classe = '$classe'
                              GROUP BY e.id 
                              ORDER BY e.nom_complet";
                    $etudiants_result = $conn->query($etudiants_sql);
                ?>
                
                <div class="table-container">
                    <h2>Classe : <?php echo safe($classe); ?></h2>
                    
                    <?php if ($etudiants_result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Matricule</th>
                                <th>Nom complet</th>
                                <th>Moyenne</th>
                                <th>Absences</th>
                                <th>Dernier résultat</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($etudiant = $etudiants_result->fetch_assoc()): 
                                // Récupérer le dernier résultat
                                $dernier_resultat_sql = "SELECT r.note, r.trimestre, m.nom as matiere_nom, r.date_ajout
                                                       FROM resultats r
                                                       JOIN matieres m ON r.matiere_id = m.id
                                                       WHERE r.etudiant_id = {$etudiant['id']} 
                                                       AND r.professeur_id = $professeur_id
                                                       ORDER BY r.date_ajout DESC 
                                                       LIMIT 1";
                                $dernier_resultat_result = $conn->query($dernier_resultat_sql);
                                $dernier_resultat = $dernier_resultat_result->fetch_assoc();
                            ?>
                            <tr>
                                <td><?php echo safe($etudiant['matricule']); ?></td>
                                <td><?php echo safe($etudiant['nom_complet']); ?></td>
                                <td class="<?php echo ($etudiant['moyenne'] ?? 0) < 10 ? 'grade-low' : 
                                                   (($etudiant['moyenne'] ?? 0) >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                    <strong>
                                        <?php echo isset($etudiant['moyenne']) ? round($etudiant['moyenne'], 2) : 'N/A'; ?>/20
                                    </strong>
                                </td>
                                <td><?php echo $etudiant['absences']; ?></td>
                                <td>
                                    <?php if ($dernier_resultat): ?>
                                        <?php echo $dernier_resultat['note']; ?>/20 en <?php echo safe($dernier_resultat['matiere_nom']); ?>
                                        <br><small>Trimestre <?php echo $dernier_resultat['trimestre']; ?></small>
                                    <?php else: ?>
                                        Aucun résultat
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="gestion_resultats.php?etudiant=<?php echo $etudiant['id']; ?>" 
                                       class="btn btn-primary btn-small">Ajouter résultat</a>
                                    <a href="gestion_evaluations.php?etudiant=<?php echo $etudiant['id']; ?>" 
                                       class="btn btn-warning btn-small">Évaluer</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <!-- Statistiques de la classe -->
                    <div class="form-section">
                        <h3>Statistiques de la classe <?php echo safe($classe); ?></h3>
                        <?php
                        // Recalculer les statistiques
                        $etudiants_result->data_seek(0);
                        $total_etudiants = 0;
                        $total_moyenne = 0;
                        $notes_basses = 0;
                        $total_absences = 0;
                        
                        while($etudiant = $etudiants_result->fetch_assoc()) {
                            $total_etudiants++;
                            $total_moyenne += ($etudiant['moyenne'] ?? 0);
                            if (($etudiant['moyenne'] ?? 0) < 10) $notes_basses++;
                            $total_absences += $etudiant['absences'];
                        }
                        
                        $moyenne_classe = $total_etudiants > 0 ? $total_moyenne / $total_etudiants : 0;
                        ?>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <h4>Nombre d'étudiants</h4>
                                <p><?php echo $total_etudiants; ?></p>
                            </div>
                            <div class="stat-card">
                                <h4>Moyenne de classe</h4>
                                <p><?php echo round($moyenne_classe, 2); ?>/20</p>
                            </div>
                            <div class="stat-card">
                                <h4>Étudiants en difficulté</h4>
                                <p><?php echo $notes_basses; ?></p>
                                <small><?php echo $total_etudiants > 0 ? round(($notes_basses / $total_etudiants) * 100, 1) : 0; ?>%</small>
                            </div>
                            <div class="stat-card">
                                <h4>Total absences</h4>
                                <p><?php echo $total_absences; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php else: ?>
                    <p class="no-data">Aucun étudiant trouvé dans cette classe.</p>
                    <?php endif; ?>
                </div>
                
                <?php endwhile; ?>
            <?php else: ?>
            <div class="no-data" style="padding: 3rem; text-align: center;">
                <h3>Vous n'avez pas encore d'étudiants assignés</h3>
                <p>Commencez par ajouter des résultats pour vos étudiants.</p>
                <a href="gestion_resultats.php" class="btn btn-primary">Ajouter mon premier résultat</a>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>