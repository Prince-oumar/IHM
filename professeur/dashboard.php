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
    <title>Tableau de bord - Espace Enseignant</title>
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
                    <li><a href="dashboard.php" class="active">🏠 Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php">📊 Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">📝 Évaluations & Signalements</a></li>
                    <li><a href="mes_classes.php">🏫 Mes classes</a></li>
                    <li><a href="profil.php">👤 Mon profil</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane -->
            <?php echo renderBreadcrumbs([]); ?>
            
            <header class="page-header">
                <div>
                    <h1>👋 Bienvenue, <?php echo safe($_SESSION['user_name']); ?></h1>
                    <p>Accédez à vos classes et gérez le suivi scolaire de vos élèves | <small style="color:var(--text-muted);">Dernière connexion : <?php echo date('d/m/Y H:i'); ?></small></p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <h3>Étudiants suivis</h3>
                    <div class="stat-value"><?php echo $stats['etudiants_suivis'] ?? 0; ?></div>
                    <a href="mes_classes.php" class="btn btn-primary btn-small" style="margin-top: 1rem; display: inline-block;">Voir mes classes</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3>Résultats ajoutés</h3>
                    <div class="stat-value"><?php echo $stats['resultats_ajoutes'] ?? 0; ?></div>
                    <a href="gestion_resultats.php" class="btn btn-primary btn-small" style="margin-top: 1rem; display: inline-block;">Saisir des notes</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <h3>Moyenne générale</h3>
                    <div class="stat-value" style="color: var(--primary);">
                        <?php echo isset($stats['moyenne_generale']) ? number_format($stats['moyenne_generale'], 2) : '0'; ?>/20
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🏫</div>
                    <h3>Classes suivies</h3>
                    <div class="stat-value"><?php echo $stats['classes_suivies'] ?? 0; ?></div>
                </div>
            </div>
            
            <!-- Actions rapides -->
            <div class="card form-section" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1.25rem;">⚡ Actions rapides</h2>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="gestion_resultats.php" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px;">
                        <span>📊</span> Saisir une note
                    </a>
                    <a href="gestion_evaluations.php" class="btn btn-warning" style="display: inline-flex; align-items: center; gap: 8px;">
                        <span>📝</span> Signaler une absence / retard
                    </a>
                    <a href="mes_classes.php" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 8px;">
                        <span>🏫</span> Consulter mes classes
                    </a>
                    <a href="profil.php" class="btn btn-info" style="display: inline-flex; align-items: center; gap: 8px;">
                        <span>👤</span> Modifier mon profil
                    </a>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 2rem; margin-top: 2rem;">
                <!-- Derniers résultats -->
                <div class="card table-container" style="margin-top: 0;">
                    <h2 style="margin-bottom: 1.25rem;">📋 Dernières notes ajoutées</h2>
                    
                    <?php if ($derniers_resultats_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Matière</th>
                                    <th>Note</th>
                                    <th>Trimestre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($resultat = $derniers_resultats_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo safe($resultat['nom_complet']); ?></strong></td>
                                    <td><?php echo safe($resultat['matiere_nom']); ?></td>
                                    <td class="<?php echo $resultat['note'] < 10 ? 'grade-low' : 
                                                       ($resultat['note'] >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                        <strong><?php echo number_format($resultat['note'], 2); ?>/20</strong>
                                    </td>
                                    <td>T<?php echo $resultat['trimestre']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 1rem; text-align: right;">
                        <a href="gestion_resultats.php" style="color:var(--primary); text-decoration:none; font-weight:bold; font-size:0.9rem;">Consulter l'historique complet →</a>
                    </div>
                    <?php else: ?>
                    <p class="no-data" style="padding: 2rem 0;">Vous n'avez pas encore ajouté de résultats.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Alertes pour mes étudiants -->
                <div class="card table-container" style="margin-top: 0;">
                    <h2 style="margin-bottom: 1.25rem;">⚠️ Alertes récentes sur mes étudiants</h2>
                    
                    <?php if ($alertes_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($alerte = $alertes_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo safe($alerte['nom_complet']); ?></strong> <br><small class="text-muted"><?php echo safe($alerte['classe']); ?></small></td>
                                    <td>
                                        <?php 
                                        $alertType = $alerte['type_alerte'];
                                        $badgeClass = 'badge-info';
                                        if ($alertType === 'difficulte') $badgeClass = 'badge-warning';
                                        elseif ($alertType === 'absence_repetee') $badgeClass = 'badge-danger';
                                        elseif ($alertType === 'excellence') $badgeClass = 'badge-success';
                                        ?>
                                        <span class="badge <?php echo $badgeClass; ?>">
                                            <?php echo translateAlerteType($alertType); ?>
                                        </span>
                                    </td>
                                    <td><?php echo safe($alerte['message']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="no-data" style="padding: 2rem 0;">Aucune alerte récente sur vos étudiants.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Instructions -->
            <div class="card" style="margin-top: 2rem; background: var(--bg-hover);">
                <h2 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 8px;">📖 Guide d'utilisation rapide</h2>
                <div style="line-height: 1.6;">
                    <ul style="margin-left: 1.25rem; display: grid; gap: 10px;">
                        <li><strong>Saisie de note :</strong> Cliquez sur <strong>Saisir une note</strong>, choisissez l'étudiant, la matière et saisissez la note. Le système valide automatiquement la note entre 0 et 20.</li>
                        <li><strong>Suivi comportemental :</strong> Enregistrez des retards, des absences injustifiées ou des félicitations comportementales dans l'onglet <strong>Évaluations</strong>.</li>
                        <li><strong>Génération d'alertes :</strong> Si un étudiant accumule 3 absences en moins de 30 jours, ou si sa moyenne baisse drastiquement, le système génère automatiquement une alerte consultable par l'administration.</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>