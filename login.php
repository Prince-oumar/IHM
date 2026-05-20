<?php
/**
 * Page de connexion
 */
session_start();

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'includes/config.php';

$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $conn->real_escape_string($_POST['email']);
    $password = hash('sha256', $_POST['password']);
    
    // Rechercher l'utilisateur
    $sql = "SELECT id, nom, email, role FROM utilisateurs 
            WHERE email = '$email' AND mot_de_passe = '$password'";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // Créer la session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nom'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        
        // Redirection selon le rôle
        if ($user['role'] == 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            header("Location: professeur/dashboard.php");
        }
        exit();
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Suivi Scolaire</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <h1 class="login-title" style="margin: 0; text-align: left;">Suivi Scolaire Intelligent</h1>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème" style="flex-shrink: 0;">🌓</button>
            </div>
            <h2>Connexion</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" style="text-align: left; margin-bottom: 1.5rem;">
                    <span class="alert-icon">⚠️</span>
                    <span class="alert-text"><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="form-validated" needs-validation>
                <div class="form-group" style="text-align: left;">
                    <label for="email">Email <span class="required">*</span> :</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           placeholder="votre@email.com">
                </div>
                
                <div class="form-group" style="text-align: left;">
                    <label for="password">Mot de passe <span class="required">*</span> :</label>
                    <input type="password" id="password" name="password" class="form-control" required 
                           placeholder="Votre mot de passe">
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">
                    🔑 Se connecter
                </button>
            </form>
            
            <div class="login-footer">
                <p>Système de suivi scolaire adapté aux zones rurales</p>
                <div class="demo-info">
                    <strong>Utilisateurs de Démo :</strong><br>
                    👑 <strong>Admin:</strong> <code>admin@ecole.mr</code> / <code>admin123</code><br>
                    👨‍🏫 <strong>Professeur:</strong> <code>fatima@ecole.mr</code> / <code>prof123</code>
                </div>
            </div>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>