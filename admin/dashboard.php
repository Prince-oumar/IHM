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
                <span class="sidebar-logo" aria-hidden="true">🏫</span>
                <h2>Scolarité Pro</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
                <small><?php echo translateRole($_SESSION['user_role']); ?></small>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php" class="active">🏠 Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">👨‍🏫 Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">👨‍Grad Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">📊 Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">📝 Consulter les évaluations</a></li>
                    <li><a href="alertes.php">⚠️ Alertes du système</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage (Scapin & Bastien) -->
            <?php echo renderBreadcrumbs([]); ?>
            
            <header class="page-header">
                <div>
                    <h1>Tableau de bord administrateur</h1>
                    <p>Bienvenue, <?php echo safe($_SESSION['user_name']); ?> | 
                       <small>Dernière connexion : <?php echo date('d/m/Y H:i'); ?></small></p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <?php echo displayFlashMessage(); ?>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <div class="stat-info">
                        <h3>Étudiants</h3>
                        <div class="stat-value"><?php echo $stats['etudiants']; ?></div>
                    </div>
                    <a href="gestion_etudiants.php" class="btn btn-primary btn-small" style="margin-left: auto;">Gérer</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👨‍🏫</div>
                    <div class="stat-info">
                        <h3>Professeurs</h3>
                        <div class="stat-value"><?php echo $stats['professeurs']; ?></div>
                    </div>
                    <a href="gestion_professeurs.php" class="btn btn-primary btn-small" style="margin-left: auto;">Gérer</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-info">
                        <h3>Résultats</h3>
                        <div class="stat-value"><?php echo $stats['resultats']; ?></div>
                    </div>
                    <a href="consulter_resultats.php" class="btn btn-primary btn-small" style="margin-left: auto;">Consulter</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-info">
                        <h3>Alertes</h3>
                        <div class="stat-value"><?php echo $stats['alertes']; ?></div>
                    </div>
                    <a href="alertes.php" class="btn btn-warning btn-small" style="margin-left: auto;">Voir</a>
                </div>
            </div>
            
            <!-- Alertes récentes -->
            <div class="card">
                <h2 style="margin-bottom: 1.5rem;">Alertes récentes du système</h2>
                <?php if ($alertes_result->num_rows > 0): ?>
                <div class="table-responsive">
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
                                    <span class="badge <?php echo $alerte['type_alerte'] == 'difficulte' ? 'badge-danger' : 
                                               ($alerte['type_alerte'] == 'absence_repetee' ? 'badge-warning' : 
                                               ($alerte['type_alerte'] == 'excellence' ? 'badge-success' : 'badge-info')); ?>">
                                        <?php echo translateAlerteType($alerte['type_alerte']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo safe($alerte['etudiant_nom']); ?></strong></td>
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
                </div>
                <?php else: ?>
                <p class="no-data"><span>🎉</span>Aucune alerte pour le moment.</p>
                <?php endif; ?>
            </div>
            
            <!-- Derniers résultats -->
            <div class="card">
                <h2 style="margin-bottom: 1.5rem;">Derniers résultats enregistrés</h2>
                <?php if ($resultats_result->num_rows > 0): ?>
                <div class="table-responsive">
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
                                <td><strong><?php echo safe($resultat['nom_complet']); ?></strong></td>
                                <td><?php echo safe($resultat['matiere_nom']); ?></td>
                                <td>
                                    <span class="badge <?php echo $resultat['note'] < 10 ? 'badge-danger' : 
                                                   ($resultat['note'] >= 16 ? 'badge-success' : 'badge-info'); ?>">
                                        <?php echo $resultat['note']; ?> / 20
                                    </span>
                                </td>
                                <td>Trimestre <?php echo $resultat['trimestre']; ?></td>
                                <td><?php echo safe($resultat['professeur_nom']); ?></td>
                                <td><?php echo formatDate($resultat['date_ajout']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="no-data"><span>📝</span>Aucun résultat enregistré.</p>
                <?php endif; ?>
            </div>
            
            <!-- Actions rapides -->
            <div class="form-section">
                <h2 style="margin-bottom: 1.5rem;">Actions rapides</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="gestion_etudiants.php" class="btn btn-primary">
                        ➕ Ajouter un étudiant
                    </a>
                    <a href="gestion_professeurs.php" class="btn btn-primary">
                        ➕ Ajouter un professeur
                    </a>
                    <a href="consulter_resultats.php" class="btn btn-secondary">
                        📊 Exporter les résultats
                    </a>
                    <a href="alertes.php" class="btn btn-warning">
                        🔔 Gérer les alertes
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>