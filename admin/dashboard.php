<?php
/**
 * Tableau de bord administrateur
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

// Obtenir les statistiques
$stats = getStatsGenerales();

// Obtenir les alertes récentes
$alertes_sql = "SELECT a.*, e.nom_complet as etudiant_nom 
                FROM alertes a 
                LEFT JOIN etudiants e ON a.etudiant_id = e.id 
                WHERE a.statut = 'non_lu'
                ORDER BY a.date_alerte DESC 
                LIMIT 10";
$alertes_result = $conn->query($alertes_sql);

// Obtenir les derniers résultats
$resultats_sql = "SELECT r.*, e.nom_complet, m.nom as matiere_nom, u.nom as professeur_nom
                  FROM resultats r
                  JOIN etudiants e ON r.etudiant_id = e.id
                  JOIN matieres m ON r.matiere_id = m.id
                  JOIN utilisateurs u ON r.professeur_id = u.id
                  ORDER BY r.date_ajout DESC
                  LIMIT 5";
$resultats_result = $conn->query($resultats_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Administrateur</title>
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
                    <li><a href="gestion_professeurs.php">Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">Consulter les évaluations</a></li>
                    <li><a href="alertes.php">Alertes du système</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Tableau de bord administrateur</h1>
                <p>Bienvenue, <?php echo safe($_SESSION['user_name']); ?> | 
                   <small>Dernière connexion : <?php echo date('d/m/Y H:i'); ?></small></p>
            </header>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <h3>Étudiants</h3>
                    <div class="stat-value"><?php echo $stats['etudiants']; ?></div>
                    <a href="gestion_etudiants.php" class="btn btn-primary btn-small">Gérer</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👨‍🏫</div>
                    <h3>Professeurs</h3>
                    <div class="stat-value"><?php echo $stats['professeurs']; ?></div>
                    <a href="gestion_professeurs.php" class="btn btn-primary btn-small">Gérer</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3>Résultats</h3>
                    <div class="stat-value"><?php echo $stats['resultats']; ?></div>
                    <a href="consulter_resultats.php" class="btn btn-primary btn-small">Consulter</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <h3>Alertes</h3>
                    <div class="stat-value"><?php echo $stats['alertes']; ?></div>
                    <a href="alertes.php" class="btn btn-warning btn-small">Voir</a>
                </div>
            </div>
            
            <!-- Alertes récentes -->
            <div class="table-container">
                <h2>Alertes récentes</h2>
                <?php if ($alertes_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Étudiant concerné</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($alerte = $alertes_result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <span class="badge 
                                    <?php echo $alerte['type_alerte'] == 'difficulte' ? 'badge-danger' : 
                                           ($alerte['type_alerte'] == 'absence_repetee' ? 'badge-warning' : 'badge-info'); ?>">
                                    <?php echo safe($alerte['type_alerte']); ?>
                                </span>
                            </td>
                            <td><?php echo safe($alerte['etudiant_nom']); ?></td>
                            <td><?php echo safe($alerte['message']); ?></td>
                            <td><?php echo formatDate($alerte['date_alerte']); ?></td>
                            <td>
                                <a href="alertes.php?marquer_lu=<?php echo $alerte['id']; ?>" 
                                   class="btn btn-success btn-small">Marquer lu</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Aucune alerte pour le moment.</p>
                <?php endif; ?>
            </div>
            
            <!-- Derniers résultats -->
            <div class="table-container">
                <h2>Derniers résultats enregistrés</h2>
                <?php if ($resultats_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Matière</th>
                            <th>Note</th>
                            <th>Trimestre</th>
                            <th>Professeur</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($resultat = $resultats_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo safe($resultat['nom_complet']); ?></td>
                            <td><?php echo safe($resultat['matiere_nom']); ?></td>
                            <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                               ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                <?php echo $resultat['note']; ?>/20
                            </td>
                            <td><?php echo $resultat['trimestre']; ?></td>
                            <td><?php echo safe($resultat['professeur_nom']); ?></td>
                            <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Aucun résultat enregistré.</p>
                <?php endif; ?>
            </div>
            
            <!-- Actions rapides -->
            <div class="form-section">
                <h2>Actions rapides</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="gestion_etudiants.php" class="btn btn-primary">
                        Ajouter un étudiant
                    </a>
                    <a href="gestion_professeurs.php" class="btn btn-primary">
                        Ajouter un professeur
                    </a>
                    <a href="consulter_resultats.php" class="btn btn-secondary">
                        Exporter les résultats
                    </a>
                    <a href="alertes.php" class="btn btn-warning">
                        Gérer les alertes
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>