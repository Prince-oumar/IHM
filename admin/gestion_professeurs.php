<?php
/**
 * Gestion des professeurs (CRUD)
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
    // Ajouter un professeur
    if (isset($_POST['ajouter_professeur'])) {
        $nom = $conn->real_escape_string($_POST['nom']);
        $email = $conn->real_escape_string($_POST['email']);
        $password = hash('sha256', $_POST['password']);
        
        // Vérifier si l'email existe déjà
        $check_sql = "SELECT id FROM utilisateurs WHERE email = '$email'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $message = "Cet email est déjà utilisé.";
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe, role) 
                    VALUES ('$nom', '$email', '$password', 'professeur')";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Professeur ajouté avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur lors de l'ajout : " . $conn->error;
                $message_type = 'error';
            }
        }
    }
    
    // Modifier un professeur
    if (isset($_POST['modifier_professeur'])) {
        $id = intval($_POST['id']);
        $nom = $conn->real_escape_string($_POST['nom']);
        $email = $conn->real_escape_string($_POST['email']);
        
        // Vérifier si le nouvel email est déjà utilisé par un autre professeur
        $check_sql = "SELECT id FROM utilisateurs WHERE email = '$email' AND id != $id";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $message = "Cet email est déjà utilisé par un autre utilisateur.";
            $message_type = 'error';
        } else {
            $sql = "UPDATE utilisateurs SET nom = '$nom', email = '$email' WHERE id = $id";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Professeur modifié avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur lors de la modification : " . $conn->error;
                $message_type = 'error';
            }
        }
    }
    
    // Changer le mot de passe
    if (isset($_POST['changer_motdepasse'])) {
        $id = intval($_POST['id']);
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validation côté serveur
        if ($new_password !== $confirm_password) {
            $message = "Les mots de passe ne correspondent pas.";
            $message_type = 'error';
        } elseif (strlen($new_password) < 6) {
            $message = "Le mot de passe doit contenir au moins 6 caractères.";
            $message_type = 'error';
        } else {
            $password = hash('sha256', $new_password);
            $sql = "UPDATE utilisateurs SET mot_de_passe = '$password' WHERE id = $id";
            
            if ($conn->query($sql) === TRUE) {
                $message = "Mot de passe modifié avec succès.";
                $message_type = 'success';
            } else {
                $message = "Erreur lors de la modification du mot de passe.";
                $message_type = 'error';
            }
        }
    }
}

// Supprimer un professeur
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    // Vérifier si le professeur a des résultats associés
    $check_sql = "SELECT COUNT(*) as total FROM resultats WHERE professeur_id = $id";
    $check_result = $conn->query($check_sql);
    $row = $check_result->fetch_assoc();
    
    if ($row['total'] > 0) {
        $message = "Impossible de supprimer : ce professeur a des résultats associés.";
        $message_type = 'error';
    } else {
        $sql = "DELETE FROM utilisateurs WHERE id = $id AND role = 'professeur'";
        
        if ($conn->query($sql) === TRUE && $conn->affected_rows > 0) {
            $message = "Professeur supprimé avec succès.";
            $message_type = 'success';
        } else {
            $message = "Erreur lors de la suppression.";
            $message_type = 'error';
        }
    }
}

// Récupérer la liste des professeurs
$professeurs_sql = "SELECT id, nom, email, date_creation 
                    FROM utilisateurs 
                    WHERE role = 'professeur' 
                    ORDER BY nom";
$professeurs_result = $conn->query($professeurs_sql);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des professeurs</title>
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
                    <li><a href="gestion_professeurs.php" class="active">👨‍🏫 Gestion des professeurs</a></li>
                    <li><a href="gestion_etudiants.php">👨‍🎓 Gestion des étudiants</a></li>
                    <li><a href="consulter_resultats.php">📊 Consulter les résultats</a></li>
                    <li><a href="consulter_evaluations.php">📝 Consulter les évaluations</a></li>
                    <li><a href="alertes.php">⚠️ Alertes du système</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane pour le Guidage -->
            <?php echo renderBreadcrumbs(['Gestion des professeurs' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>Gestion des professeurs</h1>
                    <p>Ajouter, modifier ou supprimer les comptes des professeurs</p>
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
                <h2 style="margin-bottom: 1.5rem;">➕ Ajouter un nouveau professeur</h2>
                <form method="POST" action="" class="form-validated" needs-validation>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div class="form-group">
                            <label for="nom">Nom complet <span class="required">*</span> :</label>
                            <input type="text" id="nom" name="nom" class="form-control" required 
                                   placeholder="Nom et prénom du professeur"
                                   value="<?php echo safe($_POST['nom'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span> :</label>
                            <input type="email" id="email" name="email" class="form-control" required 
                                   placeholder="professeur@ecole.mr"
                                   value="<?php echo safe($_POST['email'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Mot de passe <span class="required">*</span> :</label>
                            <input type="password" id="password" name="password" class="form-control" required 
                                   placeholder="Mot de passe provisoire" minlength="6">
                            <small style="color: var(--text-muted);">Minimum 6 caractères</small>
                        </div>
                    </div>
                    
                    <div style="margin-top: 1.5rem; display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="reset" class="btn btn-secondary">Réinitialiser</button>
                        <button type="submit" name="ajouter_professeur" class="btn btn-primary">
                            💾 Enregistrer le professeur
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Liste des professeurs -->
            <div class="card table-container" style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1.5rem;">📋 Liste des professeurs</h2>
                
                <?php if ($professeurs_result->num_rows > 0): ?>
                <div class="filters" style="margin-bottom: 1.25rem;">
                    <input type="text" id="filterProfesseur" placeholder="🔍 Rechercher un professeur par son nom ou email..." 
                           class="table-filter" data-table="tableProfesseurs" style="width: 100%; max-width: 400px;">
                </div>
                
                <div class="table-responsive">
                    <table id="tableProfesseurs" class="table">
                        <thead>
                            <tr>
                                <th class="sortable">ID</th>
                                <th class="sortable">Nom</th>
                                <th class="sortable">Email</th>
                                <th class="sortable">Date d'inscription</th>
                                <th class="no-print">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($professeur = $professeurs_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $professeur['id']; ?></td>
                                <td><strong><?php echo safe($professeur['nom']); ?></strong></td>
                                <td><?php echo safe($professeur['email']); ?></td>
                                <td><?php echo formatDate($professeur['date_creation']); ?></td>
                                <td class="no-print">
                                    <div style="display: flex; gap: 5px;">
                                        <button onclick="showEditModal(<?php echo $professeur['id']; ?>, 
                                                 '<?php echo safe(addslashes($professeur['nom'])); ?>', 
                                                 '<?php echo safe($professeur['email']); ?>')"
                                                class="btn btn-warning btn-small">
                                            ✏️ Modifier
                                        </button>
                                        
                                        <button onclick="showPasswordModal(<?php echo $professeur['id']; ?>)"
                                                class="btn btn-secondary btn-small">
                                            🔑 Mot de passe
                                        </button>
                                        
                                        <a href="?supprimer=<?php echo $professeur['id']; ?>"
                                           class="btn btn-danger btn-small confirm-action"
                                           data-confirm-title="Supprimer le professeur"
                                           data-confirm-text="Voulez-vous vraiment supprimer le professeur <?php echo safe($professeur['nom']); ?> ? Cette action est irréversible."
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
                <p class="no-data"><span>👨‍🏫</span>Aucun professeur enregistré.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification glassmorphique -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Modifier les informations du professeur</h2>
                <button type="button" class="modal-close-btn" onclick="hideModal('editModal')" aria-label="Fermer le modal">&times;</button>
            </div>
            <form method="POST" action="" class="form-validated" needs-validation id="editForm">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label for="editNom">Nom complet <span class="required">*</span> :</label>
                    <input type="text" id="editNom" name="nom" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="editEmail">Email <span class="required">*</span> :</label>
                    <input type="email" id="editEmail" name="email" class="form-control" required>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                    <button type="submit" name="modifier_professeur" class="btn btn-primary">
                        💾 Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal changement de mot de passe -->
    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>🔑 Modifier le mot de passe</h2>
                <button type="button" class="modal-close-btn" onclick="hideModal('passwordModal')" aria-label="Fermer le modal">&times;</button>
            </div>
            <form method="POST" action="" class="form-validated" needs-validation id="passwordForm">
                <input type="hidden" id="passwordId" name="id">
                
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe <span class="required">*</span> :</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6" placeholder="Saisir le nouveau mot de passe">
                    <small style="color: var(--text-muted);">Minimum 6 caractères</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe <span class="required">*</span> :</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="6" placeholder="Confirmer le nouveau mot de passe">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px; justify-content: flex-end;">
                    <button type="button" onclick="hideModal('passwordModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                    <button type="submit" name="changer_motdepasse" class="btn btn-primary">
                        💾 Mettre à jour le mot de passe
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Fonctions pour les modals
    function showEditModal(id, nom, email) {
        document.getElementById('editId').value = id;
        document.getElementById('editNom').value = nom;
        document.getElementById('editEmail').value = email;
        document.getElementById('editModal').classList.add('active');
    }
    
    function showPasswordModal(id) {
        document.getElementById('passwordId').value = id;
        document.getElementById('passwordModal').classList.add('active');
        // Réinitialiser les champs
        document.getElementById('new_password').value = '';
        document.getElementById('confirm_password').value = '';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }
    
    // Fermer les modals en cliquant à l'extérieur
    window.onclick = function(event) {
        const editModal = document.getElementById('editModal');
        const passwordModal = document.getElementById('passwordModal');
        
        if (event.target === editModal) {
            hideModal('editModal');
        }
        if (event.target === passwordModal) {
            hideModal('passwordModal');
        }
    }
    
    // Fermeture avec la touche Echap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const editModal = document.getElementById('editModal');
            const passwordModal = document.getElementById('passwordModal');
            if (editModal && editModal.classList.contains('active')) hideModal('editModal');
            if (passwordModal && passwordModal.classList.contains('active')) hideModal('passwordModal');
        }
    });
    
    // Validation du formulaire de changement de mot de passe côté client
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const password = document.getElementById('new_password').value;
        const confirm = document.getElementById('confirm_password').value;
        
        if (password !== confirm) {
            e.preventDefault();
            showNotification('Les nouveaux mots de passe ne correspondent pas.', 'danger');
            return false;
        }
        return true;
    });
    </script>
</body>
</html>