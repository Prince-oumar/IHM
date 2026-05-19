<?php
/**
 * Tableau de bord professeur
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];

// Récupérer les statistiques du professeur
$stats_sql = "SELECT 
                COUNT(DISTINCT r.etudiant_id) as etudiants_suivis,
                COUNT(r.id) as resultats_ajoutes,
                AVG(r.note) as moyenne_generale,
                COUNT(DISTINCT e.classe) as classes_suivies
              FROM resultats r
              JOIN etudiants e ON r.etudiant_id = e.id
              WHERE r.professeur_id = $professeur_id";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Derniers résultats ajoutés
$derniers_resultats_sql = "SELECT r.*, e.nom_complet, m.nom as matiere_nom
                          FROM resultats r
                          JOIN etudiants e ON r.etudiant_id = e.id
                          JOIN matieres m ON r.matiere_id = m.id
                          WHERE r.professeur_id = $professeur_id
                          ORDER BY r.date_ajout DESC
                          LIMIT 5";
$derniers_resultats_result = $conn->query($derniers_resultats_sql);

// Alertes pour mes étudiants
$alertes_sql = "SELECT a.*, e.nom_complet, e.classe
                FROM alertes a
                JOIN etudiants e ON a.etudiant_id = e.id
                WHERE a.etudiant_id IN (
                    SELECT DISTINCT etudiant_id 
                    FROM resultats 
                    WHERE professeur_id = $professeur_id
                )
                AND a.statut = 'non_lu'
                ORDER BY a.date_alerte DESC
                LIMIT 5";
$alertes_result = $conn->query($alertes_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Professeur</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Professeur</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
                <small><?php echo safe($_SESSION['user_email']); ?></small>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php" class="active">Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php">Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">Évaluations (absences/perturbations)</a></li>
                    <li><a href="mes_classes.php">Mes classes</a></li>
                    <li><a href="profil.php">Mon profil</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Tableau de bord professeur</h1>
                <p>Bienvenue, <?php echo safe($_SESSION['user_name']); ?> | 
                   <small>Dernière connexion : <?php echo date('d/m/Y H:i'); ?></small></p>
            </header>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <h3>Étudiants suivis</h3>
                    <div class="stat-value"><?php echo $stats['etudiants_suivis'] ?? 0; ?></div>
                    <a href="mes_classes.php" class="btn btn-primary btn-small">Voir mes classes</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3>Résultats ajoutés</h3>
                    <div class="stat-value"><?php echo $stats['resultats_ajoutes'] ?? 0; ?></div>
                    <a href="gestion_resultats.php" class="btn btn-primary btn-small">Ajouter des résultats</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <h3>Moyenne générale</h3>
                    <div class="stat-value">
                        <?php echo isset($stats['moyenne_generale']) ? round($stats['moyenne_generale'], 2) : '0'; ?>/20
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏫</div>
                    <h3>Classes suivies</h3>
                    <div class="stat-value"><?php echo $stats['classes_suivies'] ?? 0; ?></div>
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="form-section">
                <h2>Actions rapides</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="gestion_resultats.php" class="btn btn-primary">
                        Ajouter un résultat
                    </a>
                    <a href="gestion_evaluations.php" class="btn btn-warning">
                        Enregistrer une absence/perturbation
                    </a>
                    <a href="mes_classes.php" class="btn btn-secondary">
                        Consulter mes classes
                    </a>
                    <a href="profil.php" class="btn btn-info">
                        Modifier mon profil
                    </a>
                </div>
            </div>
            
            <!-- Derniers résultats -->
            <div class="table-container">
                <h2>Derniers résultats ajoutés</h2>
                
                <?php if ($derniers_resultats_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Matière</th>
                            <th>Note</th>
                            <th>Trimestre</th>
                            <th>Date</th>
                            <th>Appréciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($resultat = $derniers_resultats_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo safe($resultat['nom_complet']); ?></td>
                            <td><?php echo safe($resultat['matiere_nom']); ?></td>
                            <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                               ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                <strong><?php echo $resultat['note']; ?>/20</strong>
                            </td>
                            <td><?php echo $resultat['trimestre']; ?></td>
                            <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                            <td><?php echo safe(substr($resultat['appreciation'] ?? '', 0, 50)) . '...'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Vous n'avez pas encore ajouté de résultats.</p>
                <?php endif; ?>
            </div>
            
            <!-- Alertes pour mes étudiants -->
            <div class="table-container">
                <h2>Alertes concernant mes étudiants</h2>
                
                <?php if ($alertes_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Type d'alerte</th>
                            <th>Message</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($alerte = $alertes_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo safe($alerte['nom_complet']); ?></td>
                            <td>
                                <span class="badge 
                                    <?php echo $alerte['type_alerte'] == 'difficulte' ? 'badge-warning' : 
                                           ($alerte['type_alerte'] == 'absence_repetee' ? 'badge-danger' : 'badge-info'); ?>">
                                    <?php echo safe($alerte['type_alerte']); ?>
                                </span>
                            </td>
                            <td><?php echo safe($alerte['message']); ?></td>
                            <td><?php echo formatDate($alerte['date_alerte']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Aucune alerte pour le moment.</p>
                <?php endif; ?>
            </div>
            
            <!-- Instructions -->
            <div class="form-section">
                <h2>Guide d'utilisation</h2>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px;">
                    <ol>
                        <li><strong>Ajouter des résultats :</strong> Utilisez la section "Gestion des résultats" pour saisir les notes de vos étudiants.</li>
                        <li><strong>Gérer les évaluations :</strong> Enregistrez les absences, perturbations et remarques dans la section dédiée.</li>
                        <li><strong>Consulter vos classes :</strong> Visualisez tous vos étudiants par classe dans "Mes classes".</li>
                        <li><strong>Alertes automatiques :</strong> Le système génère automatiquement des alertes pour les difficultés détectées.</li>
                    </ol>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>