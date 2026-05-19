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
                <h2>Administration</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php">Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php" class="active">Gestion des étudiants</a></li>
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
                <h1>Gestion des étudiants</h1>
                <p>Total : <?php echo $total_etudiants; ?> étudiants</p>
            </header>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout -->
            <div class="form-section">
                <h2>Ajouter un nouvel étudiant</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="matricule">Matricule :</label>
                        <input type="text" id="matricule" name="matricule" required 
                               placeholder="ET2025001" pattern="ET\d{7}">
                        <small>Format : ET2025001</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="nom_complet">Nom complet :</label>
                        <input type="text" id="nom_complet" name="nom_complet" required 
                               placeholder="Nom et prénom">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_naissance">Date de naissance :</label>
                        <input type="date" id="date_naissance" name="date_naissance">
                    </div>
                    
                    <div class="form-group">
                        <label for="classe">Classe :</label>
                        <input type="text" id="classe" name="classe" 
                               placeholder="6ème A" list="classes-list">
                        <datalist id="classes-list">
                            <?php foreach($classes as $classe): ?>
                            <option value="<?php echo safe($classe); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone :</label>
                        <input type="tel" id="telephone" name="telephone" 
                               placeholder="+222 12345678">
                    </div>
                    
                    <div class="form-group">
                        <label for="email_parent">Email parent :</label>
                        <input type="email" id="email_parent" name="email_parent" 
                               placeholder="parent@email.com">
                    </div>
                    
                    <button type="submit" name="ajouter_etudiant" class="btn btn-primary">
                        Ajouter l'étudiant
                    </button>
                </form>
            </div>
            
            <!-- Liste des étudiants -->
            <div class="table-container">
                <h2>Liste des étudiants</h2>
                
                <!-- Filtres -->
                <div class="filters">
                    <div class="filter-group">
                        <div class="filter-item">
                            <input type="text" id="filterEtudiant" placeholder="Rechercher un étudiant..." 
                                   class="table-filter" data-table="tableEtudiants">
                        </div>
                        <div class="filter-item">
                            <select id="filterClasse" onchange="filterByClass()">
                                <option value="">Toutes les classes</option>
                                <?php foreach($classes as $classe): ?>
                                <option value="<?php echo safe($classe); ?>">
                                    <?php echo safe($classe); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <?php if ($etudiants_result->num_rows > 0): ?>
                <table id="tableEtudiants">
                    <thead>
                        <tr>
                            <th>Matricule</th>
                            <th>Nom complet</th>
                            <th>Classe</th>
                            <th>Téléphone</th>
                            <th>Date naissance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($etudiant = $etudiants_result->fetch_assoc()): ?>
                        <tr data-classe="<?php echo safe($etudiant['classe']); ?>">
                            <td><?php echo safe($etudiant['matricule']); ?></td>
                            <td><?php echo safe($etudiant['nom_complet']); ?></td>
                            <td><?php echo safe($etudiant['classe']); ?></td>
                            <td><?php echo safe($etudiant['telephone']); ?></td>
                            <td><?php echo formatDate($etudiant['date_naissance']); ?></td>
                            <td>
                                <button onclick="showEditModal(<?php echo $etudiant['id']; ?>, 
                                         '<?php echo safe(addslashes($etudiant['matricule'])); ?>',
                                         '<?php echo safe(addslashes($etudiant['nom_complet'])); ?>',
                                         '<?php echo $etudiant['date_naissance']; ?>',
                                         '<?php echo safe(addslashes($etudiant['classe'])); ?>',
                                         '<?php echo safe($etudiant['telephone']); ?>',
                                         '<?php echo safe($etudiant['email_parent']); ?>')"
                                        class="btn btn-warning btn-small">
                                    Modifier
                                </button>
                                
                                <a href="consulter_resultats.php?etudiant=<?php echo $etudiant['id']; ?>"
                                   class="btn btn-info btn-small">
                                    Résultats
                                </a>
                                
                                <a href="?supprimer=<?php echo $etudiant['id']; ?>"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ? Toutes ses données seront perdues.')"
                                   class="btn btn-danger btn-small">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                    <li><a href="?page=<?php echo $page-1; ?>">Précédent</a></li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                    <li><a href="?page=<?php echo $page+1; ?>">Suivant</a></li>
                    <?php endif; ?>
                </ul>
                <?php endif; ?>
                
                <?php else: ?>
                <p class="no-data">Aucun étudiant enregistré.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification -->
    <div id="editModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
         width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); padding: 20px;">
        <div style="background: white; margin: 5% auto; padding: 20px; border-radius: 8px; 
             max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
            <h2>Modifier l'étudiant</h2>
            <form method="POST" action="">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label>Matricule :</label>
                    <input type="text" id="editMatricule" readonly style="background: #f5f5f5;">
                </div>
                
                <div class="form-group">
                    <label for="editNomComplet">Nom complet :</label>
                    <input type="text" id="editNomComplet" name="nom_complet" required>
                </div>
                
                <div class="form-group">
                    <label for="editDateNaissance">Date de naissance :</label>
                    <input type="date" id="editDateNaissance" name="date_naissance">
                </div>
                
                <div class="form-group">
                    <label for="editClasse">Classe :</label>
                    <input type="text" id="editClasse" name="classe" list="classes-list-edit">
                    <datalist id="classes-list-edit">
                        <?php foreach($classes as $classe): ?>
                        <option value="<?php echo safe($classe); ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                
                <div class="form-group">
                    <label for="editTelephone">Téléphone :</label>
                    <input type="tel" id="editTelephone" name="telephone">
                </div>
                
                <div class="form-group">
                    <label for="editEmailParent">Email parent :</label>
                    <input type="email" id="editEmailParent" name="email_parent">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="modifier_etudiant" class="btn btn-primary">
                        Enregistrer
                    </button>
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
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
        document.getElementById('editModal').style.display = 'block';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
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
    
    // CORRECTION: Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target === modal) {
            hideModal('editModal');
        }
    }
    </script>
</body>
</html>