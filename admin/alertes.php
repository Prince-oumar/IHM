<?php
/**
 * Gestion des alertes du système
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

$message = '';
$message_type = '';

// Traitement des actions avec validation des entrées
if (isset($_GET['marquer_lu'])) {
    $id = intval($_GET['marquer_lu']);
    $sql = "UPDATE alertes SET statut = 'lu' WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Alerte marquée comme lue.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la mise à jour.";
        $message_type = 'error';
    }
}

if (isset($_GET['marquer_traite'])) {
    $id = intval($_GET['marquer_traite']);
    $sql = "UPDATE alertes SET statut = 'traite' WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Alerte marquée comme traitée.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la mise à jour.";
        $message_type = 'error';
    }
}

if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $sql = "DELETE FROM alertes WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Alerte supprimée.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la suppression.";
        $message_type = 'error';
    }
}

if (isset($_POST['tout_marquer_lu'])) {
    // Ajout d'une confirmation côté serveur
    $sql = "UPDATE alertes SET statut = 'lu' WHERE statut = 'non_lu'";
    
    if ($conn->query($sql) === TRUE) {
        $message = "Toutes les alertes marquées comme lues.";
        $message_type = 'success';
    } else {
        $message = "Erreur lors de la mise à jour.";
        $message_type = 'error';
    }
}

// Récupérer les alertes avec filtres - Validation des entrées
$filtre_statut = isset($_GET['statut']) ? $conn->real_escape_string($_GET['statut']) : '';
$filtre_type = isset($_GET['type_alerte']) ? $conn->real_escape_string($_GET['type_alerte']) : '';

// Liste blanche pour les statuts et types
$statuts_valides = ['', 'non_lu', 'lu', 'traite'];
$types_valides = ['', 'difficulte', 'absence_repetee', 'baisse_performance', 'excellence'];

if (!in_array($filtre_statut, $statuts_valides)) {
    $filtre_statut = '';
}
if (!in_array($filtre_type, $types_valides)) {
    $filtre_type = '';
}

$where = array();
if ($filtre_statut) {
    $where[] = "a.statut = '$filtre_statut'";
}
if ($filtre_type) {
    $where[] = "a.type_alerte = '$filtre_type'";
}
$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Requête pour les alertes
$alertes_sql = "SELECT a.*, e.nom_complet as etudiant_nom, e.classe
                FROM alertes a
                LEFT JOIN etudiants e ON a.etudiant_id = e.id
                $where_clause
                ORDER BY a.date_alerte DESC";
$alertes_result = $conn->query($alertes_sql);

// Statistiques des alertes
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = 'non_lu' THEN 1 ELSE 0 END) as non_lu,
                SUM(CASE WHEN statut = 'lu' THEN 1 ELSE 0 END) as lu,
                SUM(CASE WHEN statut = 'traite' THEN 1 ELSE 0 END) as traite
              FROM alertes";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Types d'alertes distincts
$types_sql = "SELECT DISTINCT type_alerte FROM alertes ORDER BY type_alerte";
$types_result = $conn->query($types_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des alertes</title>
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
                    <li><a href="gestion_etudiants.php">👨‍Grad Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">📊 Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">📝 Consulter les évaluations</a></li>
                    <li><a href="alertes.php" class="active">⚠️ Alertes du système</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage (Scapin & Bastien) -->
            <?php echo renderBreadcrumbs(['Alertes du système' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>Gestion des alertes</h1>
                    <p>Système intelligent de détection des difficultés</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages / Toasts -->
            <?php 
            if ($message) {
                $_SESSION['message'] = $message;
                $_SESSION['message_type'] = ($message_type === 'error' ? 'danger' : $message_type);
            }
            echo displayFlashMessage(); 
            ?>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--primary-light); color: var(--primary);">🔔</div>
                    <div class="stat-info">
                        <h3>Total alertes</h3>
                        <div class="stat-value"><?php echo $stats['total']; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(239, 68, 68, 0.15); color: var(--danger);">📩</div>
                    <div class="stat-info">
                        <h3>Non lues</h3>
                        <div class="stat-value" style="color: var(--danger);"><?php echo $stats['non_lu']; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(6, 182, 212, 0.15); color: var(--info);">👀</div>
                    <div class="stat-info">
                        <h3>Lues</h3>
                        <div class="stat-value" style="color: var(--info);"><?php echo $stats['lu']; ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--success);">✅</div>
                    <div class="stat-info">
                        <h3>Traitées</h3>
                        <div class="stat-value" style="color: var(--success);"><?php echo $stats['traite']; ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="card">
                <h2 style="margin-bottom: 1.5rem;">Filtres de recherche</h2>
                <form method="GET" action="">
                    <div class="filter-group">
                        <div class="filter-item">
                            <label for="statut">Statut :</label>
                            <select id="statut" name="statut" class="form-control">
                                <option value="">Tous les statuts</option>
                                <option value="non_lu" <?php echo $filtre_statut == 'non_lu' ? 'selected' : ''; ?>>📩 Non lues</option>
                                <option value="lu" <?php echo $filtre_statut == 'lu' ? 'selected' : ''; ?>>👀 Lues</option>
                                <option value="traite" <?php echo $filtre_statut == 'traite' ? 'selected' : ''; ?>>✅ Traitées</option>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="type_alerte">Type d'alerte :</label>
                            <select id="type_alerte" name="type_alerte" class="form-control">
                                <option value="">Tous les types</option>
                                <?php 
                                $types_result2 = $conn->query($types_sql);
                                while($type = $types_result2->fetch_assoc()): 
                                ?>
                                <option value="<?php echo safe($type['type_alerte']); ?>"
                                    <?php echo $filtre_type == $type['type_alerte'] ? 'selected' : ''; ?>>
                                    <?php echo translateAlerteType($type['type_alerte']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item" style="display: flex; gap: 0.5rem; align-items: flex-end;">
                            <button type="submit" class="btn btn-primary" style="flex: 1;">🔍 Filtrer</button>
                            <a href="alertes.php" class="btn btn-secondary" style="flex: 1;">🔄 Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Actions globales -->
            <div class="card">
                <h2 style="margin-bottom: 1.25rem;">Actions de masse</h2>
                <form method="POST" action="" style="display: inline;">
                    <button type="submit" name="tout_marquer_lu" class="btn btn-warning confirm-action" 
                            data-confirm-title="Tout marquer comme lu"
                            data-confirm-text="Êtes-vous sûr de vouloir marquer toutes les alertes non lues comme lues ?" 
                            data-confirm-icon="📩">
                        📥 Marquer toutes les non lues comme lues
                    </button>
                </form>
            </div>
            
            <!-- Liste des alertes -->
            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <h2>Alertes du système</h2>
                    <input type="text" id="filterAlerte" placeholder="Rechercher instantanément..." 
                           class="form-control table-filter" data-table="tableAlertes" style="max-width: 300px;">
                </div>
                
                <?php if ($alertes_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table id="tableAlertes">
                        <thead>
                            <tr>
                                <th class="sortable">Statut</th>
                                <th class="sortable">Type d'alerte</th>
                                <th class="sortable">Étudiant</th>
                                <th class="sortable">Classe</th>
                                <th>Message descriptif</th>
                                <th class="sortable">Date de signalement</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($alerte = $alertes_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="badge <?php echo $alerte['statut'] == 'non_lu' ? 'badge-danger' : 
                                               ($alerte['statut'] == 'lu' ? 'badge-info' : 'badge-success'); ?>">
                                        <?php echo translateStatut($alerte['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $alerte['type_alerte'] == 'difficulte' ? 'badge-danger' : 
                                               ($alerte['type_alerte'] == 'absence_repetee' ? 'badge-warning' : 
                                               ($alerte['type_alerte'] == 'excellence' ? 'badge-success' : 'badge-info')); ?>">
                                        <?php echo translateAlerteType($alerte['type_alerte']); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo safe($alerte['etudiant_nom']); ?></strong></td>
                                <td><span class="badge badge-info"><?php echo safe($alerte['classe']); ?></span></td>
                                <td><?php echo safe($alerte['message']); ?></td>
                                <td><?php echo formatDate($alerte['date_alerte']); ?></td>
                                <td class="no-print">
                                    <div style="display: flex; gap: 0.35rem;">
                                        <?php if ($alerte['statut'] == 'non_lu'): ?>
                                        <a href="?marquer_lu=<?php echo $alerte['id']; ?>" 
                                           class="btn btn-success btn-small">👁️ Marquer lu</a>
                                        <?php endif; ?>
                                        
                                        <?php if ($alerte['statut'] == 'lu'): ?>
                                        <a href="?marquer_traite=<?php echo $alerte['id']; ?>" 
                                           class="btn btn-primary btn-small">✅ Marquer traité</a>
                                        <?php endif; ?>
                                        
                                        <a href="?supprimer=<?php echo $alerte['id']; ?>"
                                           class="btn btn-danger btn-small confirm-action"
                                           data-confirm-title="Supprimer l'alerte"
                                           data-confirm-text="Voulez-vous vraiment supprimer définitivement cette alerte ?"
                                           data-confirm-icon="🗑️">
                                            🗑️ Supprimer
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="no-data"><span>🎉</span>Aucune alerte trouvée correspondant à vos critères.</p>
                <?php endif; ?>
            </div>
            
            <!-- Règles du système -->
            <div class="card" style="border-left: 5px solid var(--primary);">
                <h2 style="margin-bottom: 1rem;">Règles ergonomiques et pédagogiques du système</h2>
                <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
                    Notre moteur d'intelligence pédagogique analyse quotidiennement les résultats et les absences des étudiants pour alerter les responsables de scolarité :
                </p>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div style="padding: 1rem; background: var(--bg-color); border-radius: var(--radius-md);">
                        <h4>📚 Difficulté académique</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">Déclenchée automatiquement lors d'une note de contrôle &lt; 10/20.</p>
                    </div>
                    <div style="padding: 1rem; background: var(--bg-color); border-radius: var(--radius-md);">
                        <h4>🚫 Absences répétées</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">Déclenchée à partir de 3 absences ou retards cumulés dans les 30 derniers jours.</p>
                    </div>
                    <div style="padding: 1rem; background: var(--bg-color); border-radius: var(--radius-md);">
                        <h4>📉 Baisse de performance</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">Déclenchée si la moyenne trimestrielle générale chute de plus de 2 points.</p>
                    </div>
                    <div style="padding: 1rem; background: var(--bg-color); border-radius: var(--radius-md);">
                        <h4>🏆 Excellence académique</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">Déclenchée pour valoriser les étudiants obtenant une note &gt;= 18/20.</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
</body>
</html>