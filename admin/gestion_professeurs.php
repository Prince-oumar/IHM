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
                <h2>Administration</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_professeurs.php" class="active">Gestion des professeurs</a></li>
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
                <h1>Gestion des professeurs</h1>
                <p>Ajouter, modifier ou supprimer des professeurs</p>
            </header>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout -->
            <div class="form-section">
                <h2>Ajouter un nouveau professeur</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="nom">Nom complet :</label>
                        <input type="text" id="nom" name="nom" required 
                               placeholder="Nom et prénom du professeur">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email :</label>
                        <input type="email" id="email" name="email" required 
                               placeholder="professeur@ecole.mr">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe :</label>
                        <input type="password" id="password" name="password" required 
                               placeholder="Mot de passe provisoire" minlength="6">
                        <small>Minimum 6 caractères</small>
                    </div>
                    
                    <button type="submit" name="ajouter_professeur" class="btn btn-primary">
                        Ajouter le professeur
                    </button>
                </form>
            </div>
            
            <!-- Liste des professeurs -->
            <div class="table-container">
                <h2>Liste des professeurs</h2>
                
                <?php if ($professeurs_result->num_rows > 0): ?>
                <div class="filters">
                    <input type="text" id="filterProfesseur" placeholder="Rechercher un professeur..." 
                           class="table-filter" data-table="tableProfesseurs">
                </div>
                
                <table id="tableProfesseurs">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Date d'inscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($professeur = $professeurs_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $professeur['id']; ?></td>
                            <td><?php echo safe($professeur['nom']); ?></td>
                            <td><?php echo safe($professeur['email']); ?></td>
                            <td><?php echo formatDate($professeur['date_creation']); ?></td>
                            <td>
                                <button onclick="showEditModal(<?php echo $professeur['id']; ?>, 
                                         '<?php echo safe(addslashes($professeur['nom'])); ?>', 
                                         '<?php echo safe($professeur['email']); ?>')"
                                        class="btn btn-warning btn-small">
                                    Modifier
                                </button>
                                
                                <button onclick="showPasswordModal(<?php echo $professeur['id']; ?>)"
                                        class="btn btn-secondary btn-small">
                                    Changer mot de passe
                                </button>
                                
                                <a href="?supprimer=<?php echo $professeur['id']; ?>"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce professeur ?')"
                                   class="btn btn-danger btn-small">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="no-data">Aucun professeur enregistré.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal de modification -->
    <div id="editModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
         width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); padding: 20px;">
        <div style="background: white; margin: 5% auto; padding: 20px; border-radius: 8px; 
             max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
            <h2>Modifier le professeur</h2>
            <form method="POST" action="" id="editForm">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label for="editNom">Nom :</label>
                    <input type="text" id="editNom" name="nom" required>
                </div>
                
                <div class="form-group">
                    <label for="editEmail">Email :</label>
                    <input type="email" id="editEmail" name="email" required>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="modifier_professeur" class="btn btn-primary">
                        Enregistrer
                    </button>
                    <button type="button" onclick="hideModal('editModal')" class="btn btn-secondary">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal changement de mot de passe - CORRIGÉ -->
    <div id="passwordModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
         width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); padding: 20px;">
        <div style="background: white; margin: 5% auto; padding: 20px; border-radius: 8px; 
             max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
            <h2>Changer le mot de passe</h2>
            <form method="POST" action="" id="passwordForm">
                <input type="hidden" id="passwordId" name="id">
                
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe :</label>
                    <input type="password" id="new_password" name="new_password" required minlength="6">
                    <small>Minimum 6 caractères</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe :</label>
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="changer_motdepasse" class="btn btn-primary">
                        Changer
                    </button>
                    <button type="button" onclick="hideModal('passwordModal')" class="btn btn-secondary">
                        Annuler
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
        document.getElementById('editModal').style.display = 'block';
    }
    
    function showPasswordModal(id) {
        document.getElementById('passwordId').value = id;
        document.getElementById('passwordModal').style.display = 'block';
        // Réinitialiser les champs
        document.getElementById('new_password').value = '';
        document.getElementById('confirm_password').value = '';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Fermer les modals en cliquant à l'extérieur - CORRIGÉ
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
    
    // Validation du formulaire de changement de mot de passe - CORRIGÉ
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const password = document.getElementById('new_password').value;
        const confirm = document.getElementById('confirm_password').value;
        
        if (password !== confirm) {
            e.preventDefault();
            alert('Les mots de passe ne correspondent pas.');
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('Le mot de passe doit contenir au moins 6 caractères.');
            return false;
        }
        
        return true;
    });
    
    // Validation du formulaire d'ajout
    document.querySelector('form[action=""]').addEventListener('submit', function(e) {
        const password = document.getElementById('password');
        if (password && password.value.length < 6) {
            e.preventDefault();
            alert('Le mot de passe doit contenir au moins 6 caractères.');
            return false;
        }
        return true;
    });
    </script>
</body>
</html>