<?php
/**
 * Profil du professeur - OPTIMISÉ ERGONOMIE (Scapin & Bastien)
 */
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Vérifier l'authentification et le rôle
requireLogin();
checkRole('professeur');

$professeur_id = $_SESSION['user_id'];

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
        redirectWithMessage('profil.php', 'danger', "Cet email est déjà utilisé par un autre compte.");
        $has_errors = true;
    }
    
    // Si un nouveau mot de passe est fourni
    if (!empty($nouveau_password) && !$has_errors) {
        // Vérifier l'ancien mot de passe
        $password_check_sql = "SELECT mot_de_passe FROM utilisateurs WHERE id = $professeur_id";
        $password_result = $conn->query($password_check_sql);
        $password_row = $password_result->fetch_assoc();
        
        if (hash('sha256', $ancien_password) != $password_row['mot_de_passe']) {
            redirectWithMessage('profil.php', 'danger', "L'ancien mot de passe est incorrect.");
            $has_errors = true;
        } elseif ($nouveau_password != $confirmer_password) {
            redirectWithMessage('profil.php', 'danger', "Les nouveaux mots de passe ne correspondent pas.");
            $has_errors = true;
        } elseif (strlen($nouveau_password) < 6) {
            redirectWithMessage('profil.php', 'danger', "Le nouveau mot de passe doit contenir au moins 6 caractères.");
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
            // Mettre à jour la session
            $_SESSION['user_name'] = $nom;
            $_SESSION['user_email'] = $email;
            
            redirectWithMessage('profil.php', 'success', "Votre profil a été mis à jour avec succès.");
        } else {
            redirectWithMessage('profil.php', 'danger', "Erreur lors de la mise à jour : " . $conn->error);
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
    <title>Mon profil - Espace Enseignant</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .validation-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            margin-top: 0.25rem;
            font-weight: 500;
        }
        .validation-badge.valid {
            color: var(--success);
        }
        .validation-badge.invalid {
            color: var(--danger);
        }
        .security-badge {
            background: rgba(79, 70, 229, 0.05);
            border-left: 4px solid var(--primary);
            padding: 0.75rem 1rem;
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
            color: var(--text-muted);
        }
    </style>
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
                    <li><a href="mes_classes.php">🏫 Mes classes</a></li>
                    <li><a href="profil.php" class="active">👤 Mon profil</a></li>
                    <li><a href="../logout.php" class="logout-link">🚪 Déconnexion</a></li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content fade-in">
            <!-- Fil d'Ariane -->
            <?php echo renderBreadcrumbs(['Mon profil' => '']); ?>
            
            <header class="page-header">
                <div>
                    <h1>👤 Mon profil</h1>
                    <p>Gérez vos informations de compte, vos accès sécurisés et visualisez votre activité</p>
                </div>
                <button class="theme-toggle-btn" type="button" onclick="toggleDarkMode()" aria-label="Changer de thème">🌓</button>
            </header>
            
            <!-- Messages Flash -->
            <?php displayFlashMessage(); ?>
            
            <!-- Statistiques de l'enseignant -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">👨‍🎓</div>
                    <h3>Élèves suivis</h3>
                    <div class="stat-value"><?php echo $stats['etudiants_suivis'] ?? 0; ?></div>
                    <small style="color: var(--text-muted); font-weight: 500;">Dans vos classes actives</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <h3>Notes saisies</h3>
                    <div class="stat-value"><?php echo $stats['resultats_ajoutes'] ?? 0; ?></div>
                    <small style="color: var(--text-muted); font-weight: 500;">Sur l'ensemble des trimestres</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <h3>Moyenne générale</h3>
                    <div class="stat-value" style="color: var(--primary);">
                        <?php echo isset($stats['moyenne_generale']) ? number_format($stats['moyenne_generale'], 2) : '0'; ?>/20
                    </div>
                    <small style="color: var(--text-muted); font-weight: 500;">Moyenne cumulée de vos élèves</small>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">📝</div>
                    <h3>Évaluations</h3>
                    <div class="stat-value"><?php echo $stats['evaluations_ajoutees'] ?? 0; ?></div>
                    <small style="color: var(--text-muted); font-weight: 500;">Absences et signalements</small>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 2rem; align-items: start; margin-top: 1rem;">
                <!-- Formulaire de modification -->
                <div class="card form-section">
                    <h2>⚙️ Informations & Sécurité</h2>
                    
                    <form method="POST" action="" id="profileForm">
                        <div class="form-group">
                            <label for="nom">Nom complet : <span class="required" aria-hidden="true">*</span></label>
                            <input type="text" id="nom" name="nom" 
                                   value="<?php echo safe($professeur['nom']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Adresse email : <span class="required" aria-hidden="true">*</span></label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo safe($professeur['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_creation">Date d'inscription :</label>
                            <input type="text" id="date_creation" value="<?php echo formatDate($professeur['date_creation']); ?>" 
                                   readonly style="background: var(--bg-color); cursor: not-allowed; opacity: 0.85;">
                        </div>
                        
                        <div style="border-top: 1px solid var(--card-border); margin: 2rem 0; padding-top: 1.5rem;">
                            <h3 style="font-size: 1.15rem; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 8px;">
                                <span>🔑</span> Modifier le mot de passe
                            </h3>
                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.5rem;">Laissez ces champs vides si vous ne souhaitez pas changer votre mot de passe actuel.</p>
                            
                            <div class="form-group">
                                <label for="ancien_password">Mot de passe actuel :</label>
                                <input type="password" id="ancien_password" name="ancien_password" placeholder="Requis uniquement en cas de changement">
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="nouveau_password">Nouveau mot de passe :</label>
                                <input type="password" id="nouveau_password" name="nouveau_password" onkeyup="checkPasswordStrength()" placeholder="Au moins 6 caractères">
                                <div id="lengthValidation" class="validation-badge invalid" style="display: none;">
                                    <span class="badge-icon">❌</span> <span class="badge-text">Au moins 6 caractères</span>
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="confirmer_password">Confirmer le nouveau mot de passe :</label>
                                <input type="password" id="confirmer_password" name="confirmer_password" onkeyup="checkPasswordMatch()" placeholder="Ressaisissez le même mot de passe">
                                <div id="matchValidation" class="validation-badge invalid" style="display: none;">
                                    <span class="badge-icon">❌</span> <span class="badge-text">Les mots de passe ne correspondent pas</span>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <button type="submit" name="modifier_profil" class="btn btn-primary" style="flex: 1;">
                                💾 Mettre à jour mon profil
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
                
                <!-- Recommandations de sécurité -->
                <div style="display: flex; flex-direction: column; gap: 2rem;">
                    <div class="card form-section" style="margin-top: 0;">
                        <h2>🔒 Conseils de sécurité</h2>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1.25rem;">Protégez l'accès à vos données élèves en suivant nos recommandations de sécurité.</p>
                        
                        <div class="security-badge">
                            <strong>🔑 Complexité du mot de passe</strong><br>
                            Mélangez des majuscules, minuscules, chiffres et symboles spéciaux pour renforcer sa robustesse.
                        </div>
                        <div class="security-badge">
                            <strong>🚫 Confidentialité absolue</strong><br>
                            Ne partagez jamais vos identifiants de connexion avec d'autres enseignants ou membres de l'école.
                        </div>
                        <div class="security-badge">
                            <strong>🚪 Déconnexion systématique</strong><br>
                            Pensez toujours à vous déconnecter en fin de session, particulièrement sur des ordinateurs partagés en salle des profs.
                        </div>
                    </div>
                    
                    <div class="card form-section" style="margin-top: 0; background: rgba(79, 70, 229, 0.03); border: 1px dashed var(--primary-light);">
                        <h2>🛠️ Support technique</h2>
                        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">Besoin d'aide ou problème avec votre compte ? Notre support technique est disponible.</p>
                        
                        <ul style="list-style-type: none; padding: 0; font-size: 0.9rem; color: var(--text-muted); display: flex; flex-direction: column; gap: 0.5rem;">
                            <li>📧 <strong>Support :</strong> support@suivi-scolaire.mr</li>
                            <li>📞 <strong>Téléphone :</strong> +222 1234 5678</li>
                            <li>🕒 <strong>Horaires :</strong> Lun - Ven, 8:00 - 16:00</li>
                        </ul>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/script.js"></script>
    <script>
    // Validation en temps réel du mot de passe
    function checkPasswordStrength() {
        const password = document.getElementById('nouveau_password').value;
        const validation = document.getElementById('lengthValidation');
        
        if (!password) {
            validation.style.display = 'none';
            return;
        }
        
        validation.style.display = 'inline-flex';
        if (password.length >= 6) {
            validation.className = 'validation-badge valid';
            validation.querySelector('.badge-icon').textContent = '✅';
            validation.querySelector('.badge-text').textContent = 'Longueur conforme';
        } else {
            validation.className = 'validation-badge invalid';
            validation.querySelector('.badge-icon').textContent = '❌';
            validation.querySelector('.badge-text').textContent = 'Au moins 6 caractères requis';
        }
        checkPasswordMatch();
    }
    
    function checkPasswordMatch() {
        const password = document.getElementById('nouveau_password').value;
        const confirm = document.getElementById('confirmer_password').value;
        const validation = document.getElementById('matchValidation');
        
        if (!confirm && !password) {
            validation.style.display = 'none';
            return;
        }
        
        validation.style.display = 'inline-flex';
        if (password === confirm && confirm !== '') {
            validation.className = 'validation-badge valid';
            validation.querySelector('.badge-icon').textContent = '✅';
            validation.querySelector('.badge-text').textContent = 'Les mots de passe correspondent';
        } else {
            validation.className = 'validation-badge invalid';
            validation.querySelector('.badge-icon').textContent = '❌';
            validation.querySelector('.badge-text').textContent = 'Les mots de passe ne correspondent pas';
        }
    }
    
    // Soumission du formulaire avec vérification de sécurité
    document.getElementById('profileForm').addEventListener('submit', function(e) {
        const nouveauPassword = document.getElementById('nouveau_password').value;
        const confirmerPassword = document.getElementById('confirmer_password').value;
        const ancienPassword = document.getElementById('ancien_password').value;
        
        if (nouveauPassword) {
            if (!ancienPassword) {
                e.preventDefault();
                alert('Veuillez entrer votre mot de passe actuel pour pouvoir le changer.');
                document.getElementById('ancien_password').focus();
                return false;
            }
            if (nouveauPassword.length < 6) {
                e.preventDefault();
                alert('Le nouveau mot de passe doit contenir au moins 6 caractères.');
                document.getElementById('nouveau_password').focus();
                return false;
            }
            if (nouveauPassword !== confirmerPassword) {
                e.preventDefault();
                alert('Les nouveaux mots de passe ne correspondent pas.');
                document.getElementById('confirmer_password').focus();
                return false;
            }
        }
        return true;
    });
    </script>
</body>
</html>