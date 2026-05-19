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
                <h2>Administration</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">Consulter les évaluations</a></li>
                    <li><a href="alertes.php" class="active">Alertes du système</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Gestion des alertes</h1>
                <p>Système intelligent de détection des difficultés</p>
            </header>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total alertes</h3>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Non lues</h3>
                    <div class="stat-value" style="color: #e74c3c;"><?php echo $stats['non_lu']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Lues</h3>
                    <div class="stat-value" style="color: #3498db;"><?php echo $stats['lu']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Traitées</h3>
                    <div class="stat-value" style="color: #27ae60;"><?php echo $stats['traite']; ?></div>
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="form-section">
                <h2>Filtres</h2>
                <form method="GET" action="">
                    <div class="filter-group">
                        <div class="filter-item">
                            <label for="statut">Statut :</label>
                            <select id="statut" name="statut">
                                <option value="">Tous les statuts</option>
                                <option value="non_lu" <?php echo $filtre_statut == 'non_lu' ? 'selected' : ''; ?>>Non lues</option>
                                <option value="lu" <?php echo $filtre_statut == 'lu' ? 'selected' : ''; ?>>Lues</option>
                                <option value="traite" <?php echo $filtre_statut == 'traite' ? 'selected' : ''; ?>>Traitées</option>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <label for="type_alerte">Type d'alerte :</label>
                            <select id="type_alerte" name="type_alerte">
                                <option value="">Tous les types</option>
                                <?php 
                                $types_result2 = $conn->query($types_sql);
                                while($type = $types_result2->fetch_assoc()): 
                                ?>
                                <option value="<?php echo safe($type['type_alerte']); ?>"
                                    <?php echo $filtre_type == $type['type_alerte'] ? 'selected' : ''; ?>>
                                    <?php 
                                    switch($type['type_alerte']) {
                                        case 'difficulte': echo 'Difficulté scolaire'; break;
                                        case 'absence_repetee': echo 'Absences répétées'; break;
                                        case 'baisse_performance': echo 'Baisse de performance'; break;
                                        case 'excellence': echo 'Excellence'; break;
                                        default: echo safe($type['type_alerte']);
                                    }
                                    ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-item">
                            <button type="submit" class="btn btn-primary">Filtrer</button>
                            <a href="alertes.php" class="btn btn-secondary">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Actions globales -->
            <div class="form-section">
                <h2>Actions globales</h2>
                <form method="POST" action="" style="display: inline;" onsubmit="return confirmGlobalAction('Marquer toutes les alertes comme lues ?')">
                    <button type="submit" name="tout_marquer_lu" class="btn btn-warning">
                        Marquer toutes comme lues
                    </button>
                </form>
            </div>
            
            <!-- Liste des alertes -->
            <div class="table-container">
                <h2>Alertes du système</h2>
                
                <?php if ($alertes_result->num_rows > 0): ?>
                <div class="filters">
                    <input type="text" id="filterAlerte" placeholder="Rechercher dans les alertes..." 
                           class="table-filter" data-table="tableAlertes">
                </div>
                
                <table id="tableAlertes">
                    <thead>
                        <tr>
                            <th>Statut</th>
                            <th>Type</th>
                            <th>Étudiant</th>
                            <th>Classe</th>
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
                                    <?php echo $alerte['statut'] == 'non_lu' ? 'badge-danger' : 
                                           ($alerte['statut'] == 'lu' ? 'badge-info' : 'badge-success'); ?>">
                                    <?php 
                                    switch($alerte['statut']) {
                                        case 'non_lu': echo 'Non lue'; break;
                                        case 'lu': echo 'Lue'; break;
                                        case 'traite': echo 'Traitée'; break;
                                        default: echo $alerte['statut'];
                                    }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    <?php echo $alerte['type_alerte'] == 'difficulte' ? 'badge-warning' : 
                                           ($alerte['type_alerte'] == 'absence_repetee' ? 'badge-danger' : 
                                           ($alerte['type_alerte'] == 'baisse_performance' ? 'badge-info' : 'badge-success')); ?>">
                                    <?php 
                                    switch($alerte['type_alerte']) {
                                        case 'difficulte': echo 'Difficulté'; break;
                                        case 'absence_repetee': echo 'Absences répétées'; break;
                                        case 'baisse_performance': echo 'Baisse de perf.'; break;
                                        case 'excellence': echo 'Excellence'; break;
                                        default: echo $alerte['type_alerte'];
                                    }
                                    ?>
                                </span>
                            </td>
                            <td><?php echo safe($alerte['etudiant_nom']); ?></td>
                            <td><?php echo safe($alerte['classe']); ?></td>
                            <td><?php echo safe($alerte['message']); ?></td>
                            <td><?php echo formatDate($alerte['date_alerte']); ?></td>
                            <td>
                                <?php if ($alerte['statut'] == 'non_lu'): ?>
                                <a href="?marquer_lu=<?php echo $alerte['id']; ?>" 
                                   class="btn btn-success btn-small">Marquer lu</a>
                                <?php endif; ?>
                                
                                <?php if ($alerte['statut'] == 'lu'): ?>
                                <a href="?marquer_traite=<?php echo $alerte['id']; ?>" 
                                   class="btn btn-primary btn-small">Marquer traité</a>
                                <?php endif; ?>
                                
                                <a href="?supprimer=<?php echo $alerte['id']; ?>"
                                   onclick="return confirm('Supprimer cette alerte ?')"
                                   class="btn btn-danger btn-small">Supprimer</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Aucune alerte trouvée avec ces critères.</p>
                <?php endif; ?>
            </div>
            
            <!-- Règles du système -->
            <div class="form-section">
                <h2>Règles du système intelligent</h2>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px;">
                    <ul style="list-style-type: none; padding: 0;">
                        <li>📚 <strong>Difficulté scolaire :</strong> Alerte générée quand un étudiant a une note inférieure à 10/20</li>
                        <li>🚫 <strong>Absences répétées :</strong> Alerte générée quand un étudiant a 3 absences ou plus en 30 jours</li>
                        <li>📉 <strong>Baisse de performance :</strong> Alerte générée quand la moyenne d'un étudiant baisse de plus de 2 points</li>
                        <li>🏆 <strong>Excellence :</strong> Alerte générée quand un étudiant obtient 18/20 ou plus</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    function confirmGlobalAction(message) {
        return confirm(message || 'Êtes-vous sûr de vouloir effectuer cette action ?');
    }
    </script>
</body>
</html>