<?php
/**
 * Profil du professeur
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Récupérer les informations du professeur
$professeur_sql = "SELECT nom, email, date_creation FROM utilisateurs WHERE id = $professeur_id";
$professeur_result = $conn->query($professeur_sql);
$professeur = $professeur_result->fetch_assoc();

// Traitement de la modification du profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier_profil'])) {
    $nom = $conn->real_escape_string($_POST['nom']);
    $email = $conn->real_escape_string($_POST['email']);
    $ancien_password = $_POST['ancien_password'];
    $nouveau_password = $_POST['nouveau_password'];
    $confirmer_password = $_POST['confirmer_password'];
    
    $has_errors = false;
    
    // Vérifier si l'email est déjà utilisé par un autre utilisateur
    $check_sql = "SELECT id FROM utilisateurs WHERE email = '$email' AND id != $professeur_id";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows > 0) {
        $message = "Cet email est déjà utilisé par un autre compte.";
        $message_type = 'error';
        $has_errors = true;
    }
    
    // Si un nouveau mot de passe est fourni
    if (!empty($nouveau_password)) {
        // Vérifier l'ancien mot de passe
        $password_check_sql = "SELECT mot_de_passe FROM utilisateurs WHERE id = $professeur_id";
        $password_result = $conn->query($password_check_sql);
        $password_row = $password_result->fetch_assoc();
        
        if (hash('sha256', $ancien_password) != $password_row['mot_de_passe']) {
            $message = "L'ancien mot de passe est incorrect.";
            $message_type = 'error';
            $has_errors = true;
        } elseif ($nouveau_password != $confirmer_password) {
            $message = "Les nouveaux mots de passe ne correspondent pas.";
            $message_type = 'error';
            $has_errors = true;
        } elseif (strlen($nouveau_password) < 6) {
            $message = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
            $message_type = 'error';
            $has_errors = true;
        }
    }
    
    // Si pas d'erreurs, procéder à la modification
    if (!$has_errors) {
        // Construction de la requête SQL
        $sql = "UPDATE utilisateurs SET nom = '$nom', email = '$email'";
        
        // Ajouter le mot de passe si nécessaire
        if (!empty($nouveau_password)) {
            $hashed_password = hash('sha256', $nouveau_password);
            $sql .= ", mot_de_passe = '$hashed_password'";
        }
        
        $sql .= " WHERE id = $professeur_id";
        
        if ($conn->query($sql) === TRUE) {
            $message = "Profil mis à jour avec succès.";
            $message_type = 'success';
            
            // Mettre à jour la session
            $_SESSION['user_name'] = $nom;
            $_SESSION['user_email'] = $email;
            
            // Recharger les données du professeur
            $professeur_result = $conn->query($professeur_sql);
            $professeur = $professeur_result->fetch_assoc();
        } else {
            $message = "Erreur lors de la mise à jour : " . $conn->error;
            $message_type = 'error';
        }
    }
}

// Statistiques du professeur
$stats_sql = "SELECT 
                COUNT(DISTINCT r.etudiant_id) as etudiants_suivis,
                COUNT(r.id) as resultats_ajoutes,
                AVG(r.note) as moyenne_generale,
                COUNT(DISTINCT e.classe) as classes_suivies,
                (SELECT COUNT(*) FROM evaluations WHERE professeur_id = $professeur_id) as evaluations_ajoutees
              FROM resultats r
              JOIN etudiants e ON r.etudiant_id = e.id
              WHERE r.professeur_id = $professeur_id";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Professeur</h2>
                <p><?php echo safe($_SESSION['user_name']); ?></p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Tableau de bord</a></li>
                    <li><a href="gestion_resultats.php">Gestion des résultats</a></li>
                    <li><a href="gestion_evaluations.php">Évaluations</a></li>
                    <li><a href="mes_classes.php">Mes classes</a></li>
                    <li><a href="profil.php" class="active">Mon profil</a></li>
                    <li><a href="../logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header>
                <h1>Mon profil</h1>
                <p>Gérez vos informations personnelles</p>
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
                    <h3>Étudiants suivis</h3>
                    <div class="stat-value"><?php echo $stats['etudiants_suivis'] ?? 0; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Résultats ajoutés</h3>
                    <div class="stat-value"><?php echo $stats['resultats_ajoutes'] ?? 0; ?></div>
                </div>
                
                <div class="stat-card">
                    <h3>Moyenne générale</h3>
                    <div class="stat-value">
                        <?php echo isset($stats['moyenne_generale']) ? round($stats['moyenne_generale'], 2) : '0'; ?>/20
                    </div>
                </div>
                
                <div class="stat-card">
                    <h3>Évaluations</h3>
                    <div class="stat-value"><?php echo $stats['evaluations_ajoutees'] ?? 0; ?></div>
                </div>
            </div>
            
            <!-- Informations personnelles -->
            <div class="form-section">
                <h2>Informations personnelles</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="nom">Nom complet :</label>
                        <input type="text" id="nom" name="nom" 
                               value="<?php echo safe($professeur['nom']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email :</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo safe($professeur['email']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Date d'inscription :</label>
                        <input type="text" value="<?php echo formatDate($professeur['date_creation']); ?>" 
                               readonly style="background: #f5f5f5;">
                    </div>
                    
                    <h3 style="margin-top: 2rem; margin-bottom: 1rem;">Changer le mot de passe</h3>
                    <p class="text-muted">Remplissez uniquement si vous souhaitez changer votre mot de passe</p>
                    
                    <div class="form-group">
                        <label for="ancien_password">Ancien mot de passe :</label>
                        <input type="password" id="ancien_password" name="ancien_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="nouveau_password">Nouveau mot de passe :</label>
                        <input type="password" id="nouveau_password" name="nouveau_password">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmer_password">Confirmer le nouveau mot de passe :</label>
                        <input type="password" id="confirmer_password" name="confirmer_password">
                    </div>
                    
                    <button type="submit" name="modifier_profil" class="btn btn-primary">
                        Mettre à jour mon profil
                    </button>
                </form>
            </div>
            
            <!-- Guide de sécurité -->
            <div class="form-section">
                <h2>Conseils de sécurité</h2>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px;">
                    <ul>
                        <li>Utilisez un mot de passe fort (minimum 8 caractères, mélange de lettres, chiffres et symboles)</li>
                        <li>Ne partagez jamais votre mot de passe avec qui que ce soit</li>
                        <li>Changez votre mot de passe régulièrement</li>
                        <li>Déconnectez-vous toujours après utilisation, surtout sur les ordinateurs partagés</li>
                        <li>Vérifiez que l'adresse du site commence toujours par "https://"</li>
                    </ul>
                </div>
            </div>
            
            <!-- Support -->
            <div class="form-section">
                <h2>Support technique</h2>
                <div style="background: #e8f4fd; padding: 1rem; border-radius: 4px;">
                    <p>En cas de problème technique ou de question :</p>
                    <ul>
                        <li><strong>Email de support :</strong> support@suivi-scolaire.mr</li>
                        <li><strong>Téléphone :</strong> +222 1234 5678</li>
                        <li><strong>Horaires :</strong> Lundi - Vendredi, 8h - 16h</li>
                    </ul>
                    <p class="text-muted">Pour les problèmes urgents, contactez directement l'administration.</p>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Validation du formulaire
    document.querySelector('form').addEventListener('submit', function(e) {
        const nouveauPassword = document.getElementById('nouveau_password').value;
        const confirmerPassword = document.getElementById('confirmer_password').value;
        const ancienPassword = document.getElementById('ancien_password').value;
        
        // Si un nouveau mot de passe est fourni
        if (nouveauPassword) {
            // Vérifier que l'ancien mot de passe est aussi fourni
            if (!ancienPassword) {
                e.preventDefault();
                alert('Veuillez entrer votre ancien mot de passe pour le changer.');
                return false;
            }
            
            // Vérifier la correspondance
            if (nouveauPassword !== confirmerPassword) {
                e.preventDefault();
                alert('Les nouveaux mots de passe ne correspondent pas.');
                return false;
            }
            
            // Vérifier la longueur
            if (nouveauPassword.length < 6) {
                e.preventDefault();
                alert('Le nouveau mot de passe doit contenir au moins 6 caractères.');
                return false;
            }
        }
        
        return true;
    });
    </script>
</body>
</html>