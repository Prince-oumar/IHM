<?php
/**
 * Visualisation des classes par le professeur - OPTIMISÉ ERGONOMIE (Scapin & Bastien)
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
    <title>Mes classes - Espace Enseignant</title>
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
                    <li><a href="dashboard.php">🏠 Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php">📊 Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">📝 Évaluations & Signalements</a></li>
                    <li><a href="mes_classes.php" class="active">🏫 Mes classes</a></li>
                    <li><a href="profil.php">👤 Mon profil</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane -->
            <?php echo renderBreadcrumbs(['Mes classes' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>🏫 Mes classes</h1>
                    <p>Visualisez vos étudiants par classe, consultez leurs statistiques et moyennes générales</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages Flash -->
            <?php displayFlashMessage(); ?>
            
            <?php if ($classes_result->num_rows > 0): ?>
                <!-- Barre de recherche en direct pour la brièveté de la charge de travail -->
                <div class="card form-section">
                    <h2 style="font-size: 1.15rem; margin-bottom: 0.75rem;">🔍 Recherche rapide d'élève</h2>
                    <div class="form-group" style="margin-bottom: 0;">
                        <input type="text" id="studentSearchInput" placeholder="Saisissez un nom ou un matricule pour filtrer instantanément dans toutes les classes..." onkeyup="searchStudents()" style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); font-size: 0.95rem;">
                    </div>
                </div>
                
                <?php while($classe_row = $classes_result->fetch_assoc()): 
                    $classe = $classe_row['classe'];
                    $safe_classe_id = 'table-' . preg_replace('/[^a-zA-Z0-9\-]/', '-', $classe);
                    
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
                
                <div class="card class-table-container" style="margin-bottom: 2rem; padding: 2rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--primary-light); padding-bottom: 0.75rem; margin-bottom: 1.5rem;">
                        <h2 style="color: var(--primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <span>🏫</span> Classe : <?php echo safe($classe); ?>
                        </h2>
                        <span class="badge" style="background: var(--primary); color: white; padding: 0.35rem 0.75rem; font-size: 0.85rem;">
                            <?php echo $etudiants_result->num_rows; ?> Étudiants
                        </span>
                    </div>
                    
                    <?php if ($etudiants_result->num_rows > 0): ?>
                    <div class="table-container" style="box-shadow: none; border: 1px solid var(--card-border); margin-top: 0; padding: 0;">
                        <table id="<?php echo $safe_classe_id; ?>">
                            <thead>
                                <tr>
                                    <th onclick="sortTable(0, '<?php echo $safe_classe_id; ?>')" style="cursor: pointer; white-space: nowrap;">Matricule ↕️</th>
                                    <th onclick="sortTable(1, '<?php echo $safe_classe_id; ?>')" style="cursor: pointer; white-space: nowrap;">Nom complet ↕️</th>
                                    <th onclick="sortTable(2, '<?php echo $safe_classe_id; ?>')" style="cursor: pointer; white-space: nowrap;">Moyenne personnelle ↕️</th>
                                    <th onclick="sortTable(3, '<?php echo $safe_classe_id; ?>')" style="cursor: pointer; white-space: nowrap;">Absences (Prof) ↕️</th>
                                    <th>Dernière note enregistrée</th>
                                    <th style="text-align: center;">Actions</th>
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
                                    <td style="font-weight: 500; font-family: monospace;"><?php echo safe($etudiant['matricule']); ?></td>
                                    <td><strong><?php echo safe($etudiant['nom_complet']); ?></strong></td>
                                    <td class="<?php echo ($etudiant['moyenne'] ?? 0) < 10 ? 'grade-low' : 
                                                       (($etudiant['moyenne'] ?? 0) >= 16 ? 'grade-high' : 'grade-medium'); ?>">
                                        <strong>
                                            <?php echo isset($etudiant['moyenne']) ? number_format($etudiant['moyenne'], 2) : 'N/A'; ?>
                                        </strong>
                                        <?php if (isset($etudiant['moyenne'])): ?>/20<?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $etudiant['absences'] > 0 ? 'badge-warning' : 'badge-success'; ?>" style="font-weight: 600;">
                                            <?php echo $etudiant['absences']; ?> absence<?php echo $etudiant['absences'] > 1 ? 's' : ''; ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.9rem;">
                                        <?php if ($dernier_resultat): ?>
                                            <span style="font-weight: 600; color: var(--primary);"><?php echo $dernier_resultat['note']; ?>/20</span> en <?php echo safe($dernier_resultat['matiere_nom']); ?>
                                            <br><small style="color: var(--text-muted);">Trimestre <?php echo $dernier_resultat['trimestre']; ?> | <?php echo formatDate($dernier_resultat['date_ajout']); ?></small>
                                        <?php else: ?>
                                            <em class="text-muted">Aucune note saisie</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                            <a href="gestion_resultats.php?etudiant=<?php echo $etudiant['id']; ?>" 
                                               class="btn btn-primary btn-small" title="Ajouter une note">📊 Noter</a>
                                            <a href="gestion_evaluations.php?etudiant=<?php echo $etudiant['id']; ?>" 
                                               class="btn btn-warning btn-small" title="Signaler une absence ou remarque">📝 Évaluer</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Statistiques de la classe -->
                    <div style="background: rgba(79, 70, 229, 0.03); border: 1px dashed var(--primary-light); padding: 1.5rem; border-radius: var(--radius-md); margin-top: 1.5rem;">
                        <h3 style="font-size: 1rem; color: var(--primary); margin-bottom: 1rem; display: flex; align-items: center; gap: 6px;">
                            <span>📊</span> Statistiques de classe - <?php echo safe($classe); ?>
                        </h3>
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
                        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 0;">
                            <div class="stat-card" style="padding: 1rem; margin: 0; box-shadow: none; border: 1px solid var(--card-border);">
                                <h4 style="font-size: 0.8rem; color: var(--text-muted);">Moyenne Générale Classe</h4>
                                <p style="font-size: 1.5rem; font-weight: 700; color: var(--primary); margin: 0.25rem 0;"><?php echo number_format($moyenne_classe, 2); ?>/20</p>
                            </div>
                            <div class="stat-card" style="padding: 1rem; margin: 0; box-shadow: none; border: 1px solid var(--card-border);">
                                <h4 style="font-size: 0.8rem; color: var(--text-muted);">Élèves en Difficulté (&lt;10)</h4>
                                <p style="font-size: 1.5rem; font-weight: 700; color: var(--danger); margin: 0.25rem 0;"><?php echo $notes_basses; ?></p>
                                <small style="color: var(--text-muted); font-weight: 600;"><?php echo $total_etudiants > 0 ? round(($notes_basses / $total_etudiants) * 100, 1) : 0; ?>% de la classe</small>
                            </div>
                            <div class="stat-card" style="padding: 1rem; margin: 0; box-shadow: none; border: 1px solid var(--card-border);">
                                <h4 style="font-size: 0.8rem; color: var(--text-muted);">Total Absences Signalées</h4>
                                <p style="font-size: 1.5rem; font-weight: 700; color: var(--warning-hover); margin: 0.25rem 0;"><?php echo $total_absences; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php else: ?>
                    <p class="no-data" style="margin: 0; padding: 1rem; text-align: center; color: var(--text-muted);">Aucun étudiant trouvé dans cette classe.</p>
                    <?php endif; ?>
                </div>
                
                <?php endwhile; ?>
            <?php else: ?>
            <div class="card no-data" style="padding: 4rem 2rem; text-align: center; background: var(--card-bg);">
                <p style="font-size: 4rem; margin-bottom: 1rem;">📭</p>
                <h3>Vous n'avez pas encore d'étudiants assignés</h3>
                <p style="color: var(--text-muted); max-width: 500px; margin: 0.5rem auto 1.5rem auto;">Les classes s'affichent automatiquement dès que vous commencez à saisir des notes ou évaluations pour vos élèves.</p>
                <a href="gestion_resultats.php" class="btn btn-primary">➕ Ajouter un premier résultat</a>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Recherche dynamique en direct (Scapin & Bastien : charge de travail minimale)
    function searchStudents() {
        const query = document.getElementById('studentSearchInput').value.toLowerCase().trim();
        const classes = document.querySelectorAll('.class-table-container');
        
        classes.forEach(container => {
            const rows = container.querySelectorAll('table tbody tr');
            let visibleRowsCount = 0;
            
            rows.forEach(row => {
                const matricule = row.cells[0].textContent.toLowerCase();
                const nom = row.cells[1].textContent.toLowerCase();
                
                if (matricule.includes(query) || nom.includes(query)) {
                    row.style.display = '';
                    visibleRowsCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Masquer ou afficher toute la section de classe selon les résultats
            if (visibleRowsCount > 0 || query === '') {
                container.style.display = '';
            } else {
                container.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>