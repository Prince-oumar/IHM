<?php
/**
 * Gestion des étudiants (CRUD)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('admin');

$message = '';
$message_type = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ajouter un étudiant
    if (isset($_POST['ajouter_etudiant'])) {
        $matricule = $conn->real_escape_string($_POST['matricule']);
        $nom_complet = $conn->real_escape_string($_POST['nom_complet']);
        $date_naissance = $conn->real_escape_string($_POST['date_naissance']);
        $classe = $conn->real_escape_string($_POST['classe']);
        $telephone = $conn->real_escape_string($_POST['telephone']);
        $email_parent = $conn->real_escape_string($_POST['email_parent']);
        
        // Vérifier si le matricule existe déjà
        $check_sql = "SELECT id FROM etudiants WHERE matricule = '$matricule'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $message = "Ce matricule est déjà utilisé.";
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO etudiants (matricule, nom_complet, date_naissance, classe, telephone, email_parent) 
                    VALUES ('$matricule', '$nom_complet', '$date_naissance', '$classe', '$telephone', '$email_parent')";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Étudiant ajouté avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur lors de l'ajout : " . $conn->error;
                $message_type = 'error';
            }
        }
    }
    
    // Modifier un étudiant
    if (isset($_POST['modifier_etudiant'])) {
        $id = intval($_POST['id']);
        $nom_complet = $conn->real_escape_string($_POST['nom_complet']);
        $date_naissance = $conn->real_escape_string($_POST['date_naissance']);
        $classe = $conn->real_escape_string($_POST['classe']);
        $telephone = $conn->real_escape_string($_POST['telephone']);
        $email_parent = $conn->real_escape_string($_POST['email_parent']);
        
        $sql = "UPDATE etudiants SET 
                nom_complet = '$nom_complet',
                date_naissance = '$date_naissance',
                classe = '$classe',
                telephone = '$telephone',
                email_parent = '$email_parent'
                WHERE id = $id";
        
        if ($conn->query($sql) === TRUE) {
            $message = "Étudiant modifié avec succès.";
            $message_type = 'success';
        } else {
            $message = "Erreur lors de la modification : " . $conn->error;
            $message_type = 'error';
        }
    }
}

// Supprimer un étudiant
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    // Vérifier si l'étudiant a des résultats associés
    $check_sql = "SELECT COUNT(*) as total FROM resultats WHERE etudiant_id = $id";
    $check_result = $conn->query($check_sql);
    $row = $check_result->fetch_assoc();
    
    if ($row['total'] > 0) {
        $message = "Impossible de supprimer : cet étudiant a des résultats associés.";
        $message_type = 'error';
    } else {
        $sql = "DELETE FROM etudiants WHERE id = $id";
        
        if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
            $message = "Étudiant supprimé avec succès.";
            $message_type = 'success';
        } else {
            $message = "Erreur lors de la suppression.";
            $message_type = 'error';
        }
    }
}

// Récupérer la liste des étudiants avec pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Compter le total d'étudiants
$count_sql = "SELECT COUNT(*) as total FROM etudiants";
$count_result = $conn->query($count_sql);
$total_etudiants = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_etudiants / $limit);

// Récupérer les étudiants
$etudiants_sql = "SELECT * FROM etudiants 
                  ORDER BY nom_complet 
                  LIMIT $limit OFFSET $offset";
$etudiants_result = $conn->query($etudiants_sql);

// Obtenir les classes distinctes
$classes_sql = "SELECT DISTINCT classe FROM etudiants WHERE classe IS NOT NULL ORDER BY classe";
$classes_result = $conn->query($classes_sql);
$classes = [];
while ($row = $classes_result->fetch_assoc()) {
    $classes[] = $row['classe'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des étudiants</title>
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
                    <li><a href="gestion_etudiants.php" class="active">👨‍Grad Gestion des étudiants</a></li>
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
            <?php echo renderBreadcrumbs(['Gestion des étudiants' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>Gestion des étudiants</h1>
                    <p>Total : <strong><?php echo $total_etudiants; ?></strong> étudiants inscrits</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages -->
            <?php 
            if ($message) {
                $_SESSION['message'] = $message;
                $_SESSION['message_type'] = ($message_type === 'error' ? 'danger' : $message_type);
            }
            echo displayFlashMessage(); 
            ?>
            
            <!-- Formulaire d'ajout -->
            <div class="card form-section">
                <h2 style="margin-bottom: 1.5rem;">➕ Ajouter un nouvel étudiant</h2>
                <form method="POST" action="" class="form-validated" needs-validation>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div class="form-group">
                            <label for="matricule">Matricule <span class="required">*</span> :</label>
                            <input type="text" id="matricule" name="matricule" class="form-control" required 
                                   placeholder="ET2025001" pattern="ET\d{7}" 
                                   value="<?php echo safe($_POST['matricule'] ?? ''); ?>">
                            <small style="color: var(--text-muted);">Format attendu : ET suivi de 7 chiffres</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="nom_complet">Nom complet <span class="required">*</span> :</label>
                            <input type="text" id="nom_complet" name="nom_complet" class="form-control" required 
                                   placeholder="Nom et prénom de l'élève"
                                   value="<?php echo safe($_POST['nom_complet'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="date_naissance">Date de naissance :</label>
                            <input type="date" id="date_naissance" name="date_naissance" class="form-control"
                                   value="<?php echo safe($_POST['date_naissance'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="classe">Classe :</label>
                            <input type="text" id="classe" name="classe" class="form-control"
                                   placeholder="Ex: 6ème A" list="classes-list"
                                   value="<?php echo safe($_POST['classe'] ?? ''); ?>">
                            <datalist id="classes-list">
                                <?php foreach($classes as $c): ?>
                                <option value="<?php echo safe($c); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        
                        <div class="form-group">
                            <label for="telephone">Téléphone du parent :</label>
                            <input type="tel" id="telephone" name="telephone" class="form-control"
                                   placeholder="+222 12345678"
                                   value="<?php echo safe($_POST['telephone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email_parent">Email du parent :</label>
                            <input type="email" id="email_parent" name="email_parent" class="form-control"
                                   placeholder="parent@email.com"
                                   value="<?php echo safe($_POST['email_parent'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1.5rem;">
                        <button type="reset" class="btn btn-secondary">🧹 Effacer</button>
                        <button type="submit" name="ajouter_etudiant" class="btn btn-primary">➕ Enregistrer l'étudiant</button>
                    </div>
                </form>
            </div>
            
            <!-- Liste des étudiants -->
            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                    <h2>Liste des étudiants</h2>
                    <div class="filter-group" style="margin: 0; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <input type="text" id="filterEtudiant" placeholder="Rechercher par nom / matricule..." 
                               class="form-control table-filter" data-table="tableEtudiants" style="max-width: 250px; min-width: 180px;">
                        
                        <select id="filterClasse" onchange="filterByClass()" class="form-control" style="max-width: 200px;">
                            <option value="">Toutes les classes</option>
                            <?php foreach($classes as $c): ?>
                            <option value="<?php echo safe($c); ?>"><?php echo safe($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <?php if ($etudiants_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table id="tableEtudiants">
                        <thead>
                            <tr>
                                <th class="sortable">Matricule</th>
                                <th class="sortable">Nom complet</th>
                                <th class="sortable">Classe</th>
                                <th>Téléphone parent</th>
                                <th class="sortable">Date naissance</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                            <tr data-classe="<?php echo safe($etudiant['classe']); ?>">
                                <td><code style="font-weight: 600; color: var(--primary);"><?php echo safe($etudiant['matricule']); ?></code></td>
                                <td><strong><?php echo safe($etudiant['nom_complet']); ?></strong></td>
                                <td><span class="badge badge-info"><?php echo safe($etudiant['classe']); ?></span></td>
                                <td><?php echo safe($etudiant['telephone']) ? safe($etudiant['telephone']) : '<em style="color: var(--text-muted);">Non renseigné</em>'; ?></td>
                                <td><?php echo formatDate($etudiant['date_naissance']); ?></td>
                                <td class="no-print">
                                    <div style="display: flex; gap: 0.35rem;">
                                        <button onclick="showEditModal(<?php echo $etudiant['id']; ?>, 
                                                 '<?php echo safe(addslashes($etudiant['matricule'])); ?>',
                                                 '<?php echo safe(addslashes($etudiant['nom_complet'])); ?>',
                                                 '<?php echo $etudiant['date_naissance']; ?>',
                                                 '<?php echo safe(addslashes($etudiant['classe'])); ?>',
                                                 '<?php echo safe($etudiant['telephone']); ?>',
                                                 '<?php echo safe($etudiant['email_parent']); ?>')"
                                                class="btn btn-warning btn-small">
                                            ✏️ Modifier
                                        </button>
                                        
                                        <a href="consulter_resultats.php?etudiant=<?php echo $etudiant['id']; ?>"
                                           class="btn btn-info btn-small">
                                            📊 Résultats
                                        </a>
                                        
                                        <a href="?supprimer=<?php echo $etudiant['id']; ?>"
                                           class="btn btn-danger btn-small confirm-action"
                                           data-confirm-title="Supprimer l'étudiant"
                                           data-confirm-text="Êtes-vous sûr de vouloir supprimer cet étudiant ? Toutes ses données académiques et alertes associées seront définitivement perdues."
                                           data-confirm-icon="👤">
                                            🗑️ Supprimer
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; margin-top: 1.5rem;">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                        <li><a href="?page=<?php echo $page-1; ?>">« Précédent</a></li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="<?php echo $i == $page ? 'active' : ''; ?>">
                            <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li><a href="?page=<?php echo $page+1; ?>">Suivant »</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <p class="no-data"><span>👨‍🎓</span>Aucun étudiant enregistré.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification glassmorphique -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Modifier les informations de l'étudiant</h2>
                <button type="button" class="modal-close-btn" onclick="hideModal('editModal')" aria-label="Fermer le modal">&times;</button>
            </div>
            <form method="POST" action="" class="form-validated" needs-validation>
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label>Matricule (non modifiable) :</label>
                    <input type="text" id="editMatricule" class="form-control" readonly style="background: var(--primary-light); cursor: not-allowed; font-weight: 600;">
                </div>
                
                <div class="form-group">
                    <label for="editNomComplet">Nom complet <span class="required">*</span> :</label>
                    <input type="text" id="editNomComplet" name="nom_complet" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="editDateNaissance">Date de naissance :</label>
                    <input type="date" id="editDateNaissance" name="date_naissance" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="editClasse">Classe :</label>
                    <input type="text" id="editClasse" name="classe" class="form-control" list="classes-list-edit">
                    <datalist id="classes-list-edit">
                        <?php foreach($classes as $c): ?>
                        <option value="<?php echo safe($c); ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                
                <div class="form-group">
                    <label for="editTelephone">Téléphone parent :</label>
                    <input type="tel" id="editTelephone" name="telephone" class="form-control">
                </div>
                
                <div class="form-group">
                    <label for="editEmailParent">Email parent :</label>
                    <input type="email" id="editEmailParent" name="email_parent" class="form-control">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                    <button type="submit" name="modifier_etudiant" class="btn btn-primary">
                        💾 Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Fonctions pour les modals
    function showEditModal(id, matricule, nom_complet, date_naissance, classe, telephone, email_parent) {
        document.getElementById('editId').value = id;
        document.getElementById('editMatricule').value = matricule;
        document.getElementById('editNomComplet').value = nom_complet;
        document.getElementById('editDateNaissance').value = date_naissance;
        document.getElementById('editClasse').value = classe;
        document.getElementById('editTelephone').value = telephone;
        document.getElementById('editEmailParent').value = email_parent;
        document.getElementById('editModal').classList.add('active');
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    // Filtrer par classe
    function filterByClass() {
        const classe = document.getElementById('filterClasse').value;
        const rows = document.querySelectorAll('#tableEtudiants tbody tr');
        
        rows.forEach(row => {
            if (!classe || row.getAttribute('data-classe') === classe) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target === modal) {
            hideModal('editModal');
        }
    }
    
    // Fermeture avec la touche Echap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('editModal');
            if (modal && modal.classList.contains('active')) {
                hideModal('editModal');
            }
        }
    });
    </script>
</body>
</html>