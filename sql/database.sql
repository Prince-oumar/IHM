-- ===========================================
-- BASE DE DONNÉES : SYSTÈME DE SUIVI SCOLAIRE
-- ===========================================

-- Supprimer la base de données si elle existe
DROP DATABASE IF EXISTS suivi_scolaire;

-- Créer la base de données
CREATE DATABASE suivi_scolaire;
USE suivi_scolaire;

-- ===========================================
-- TABLE DES UTILISATEURS
-- ===========================================
CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin', 'professeur') NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE DES ÉTUDIANTS
-- ===========================================
CREATE TABLE etudiants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    matricule VARCHAR(20) UNIQUE NOT NULL,
    nom_complet VARCHAR(100) NOT NULL,
    date_naissance DATE,
    classe VARCHAR(50),
    telephone VARCHAR(20),
    email_parent VARCHAR(100),
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_matricule (matricule),
    INDEX idx_classe (classe),
    INDEX idx_nom (nom_complet),
    INDEX idx_date_inscription (date_inscription)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE DES MATIÈRES
-- ===========================================
CREATE TABLE matieres (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    INDEX idx_nom (nom),
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE DES RÉSULTATS SCOLAIRES
-- ===========================================
CREATE TABLE resultats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    etudiant_id INT NOT NULL,
    matiere_id INT NOT NULL,
    professeur_id INT NOT NULL,
    trimestre INT NOT NULL CHECK (trimestre BETWEEN 1 AND 3),
    note DECIMAL(4,2) NOT NULL CHECK (note BETWEEN 0 AND 20),
    appreciation TEXT,
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    FOREIGN KEY (professeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_etudiant (etudiant_id),
    INDEX idx_matiere (matiere_id),
    INDEX idx_professeur (professeur_id),
    INDEX idx_trimestre (trimestre),
    INDEX idx_note (note),
    INDEX idx_date_ajout (date_ajout),
    UNIQUE KEY unique_resultat (etudiant_id, matiere_id, trimestre, professeur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE DES ÉVALUATIONS (ABSENCES, PERTURBATIONS)
-- ===========================================
CREATE TABLE evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    etudiant_id INT NOT NULL,
    professeur_id INT NOT NULL,
    matiere_id INT,
    type ENUM('absence', 'perturbation', 'remarque') NOT NULL,
    note DECIMAL(4,2),
    description TEXT,
    date_evaluation DATE NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (professeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE SET NULL,
    INDEX idx_etudiant (etudiant_id),
    INDEX idx_professeur (professeur_id),
    INDEX idx_matiere (matiere_id),
    INDEX idx_type (type),
    INDEX idx_date_evaluation (date_evaluation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE DES ALERTES INTELLIGENTES
-- ===========================================
CREATE TABLE alertes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    etudiant_id INT NOT NULL,
    type_alerte ENUM('difficulte', 'absence_repetee', 'baisse_performance', 'excellence') NOT NULL,
    message TEXT NOT NULL,
    statut ENUM('non_lu', 'lu', 'traite') DEFAULT 'non_lu',
    date_alerte TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    INDEX idx_etudiant (etudiant_id),
    INDEX idx_type_alerte (type_alerte),
    INDEX idx_statut (statut),
    INDEX idx_date_alerte (date_alerte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- TABLE POUR LE CACHE HORS LIGNE
-- ===========================================
CREATE TABLE cache_hors_ligne (
    id INT PRIMARY KEY AUTO_INCREMENT,
    operation VARCHAR(50) NOT NULL,
    table_cible VARCHAR(50) NOT NULL,
    donnees JSON NOT NULL,
    statut ENUM('en_attente', 'synchronise') DEFAULT 'en_attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_statut (statut),
    INDEX idx_date_creation (date_creation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================
-- INSERTION DES DONNÉES DE TEST
-- ===========================================

-- Insertion des utilisateurs de test
INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES
('Administrateur Principal', 'admin@ecole.mr', SHA2('admin123', 256), 'admin'),
('Professeure Fatima Ahmed', 'fatima@ecole.mr', SHA2('prof123', 256), 'professeur'),
('Professeur Mohamed Salem', 'mohamed@ecole.mr', SHA2('prof456', 256), 'professeur'),
('Professeure Aïcha Mint Ahmed', 'aicha@ecole.mr', SHA2('prof789', 256), 'professeur');

-- Insertion des matières
INSERT INTO matieres (nom, code, description) VALUES
('Mathématiques', 'MAT101', 'Algèbre, géométrie, arithmétique'),
('Français', 'FRA102', 'Grammaire, conjugaison, orthographe'),
('Sciences Physiques', 'SCI103', 'Physique et chimie'),
('Histoire-Géographie', 'HIS104', 'Histoire mondiale et géographie de la Mauritanie'),
('Éducation Islamique', 'ISL105', 'Coran et études islamiques'),
('Anglais', 'ANG106', 'Langue anglaise'),
('Éducation Physique et Sportive', 'EPS107', 'Activités sportives'),
('Informatique', 'INF108', 'Bases de l''informatique');

-- Insertion des étudiants de test
INSERT INTO etudiants (matricule, nom_complet, date_naissance, classe, telephone) VALUES
('ET2025001', 'Ahmed Ould Mohamed', '2010-05-15', '6ème A', '+222 42345678'),
('ET2025002', 'Fatimetou Mint Ali', '2010-08-22', '6ème A', '+222 23456789'),
('ET2025003', 'Mohamed Ould Brahim', '2009-11-30', '5ème C', '+222 34567890'),
('ET2025004', 'Khadijetou Mint Saleh', '2010-02-14', '6ème A', '+222 45678901'),
('ET2025005', 'Sidi Ould Ahmed', '2009-07-08', '5ème C', '+222 26789012'),
('ET2025006', 'Aïcha Mint Mohamed', '2010-12-25', '6ème A', '+222 47890123'),
('ET2025007', 'Moussa Ould Abdallah', '2009-04-18', '5ème C', '+222 28901234'),
('ET2025008', 'Mariem Mint Salem', '2010-09-03', '6ème A', '+222 49012345'),
('ET2025009', 'Ali Ould Cheikh', '2010-03-19', '6ème D', '+222 40123456'),
('ET2025010', 'Zeynab Mint Moustapha', '2009-12-08', '5ème A', '+222 21234567');

-- Insertion des résultats de test
INSERT INTO resultats (etudiant_id, matiere_id, professeur_id, trimestre, note, appreciation) VALUES
-- Trimestre 1
(1, 1, 2, 1, 15.5, 'Bon travail, peut faire mieux'),
(1, 2, 3, 1, 12.0, 'Satisfaisant'),
(2, 1, 2, 1, 18.0, 'Excellent travail !'),
(2, 2, 3, 1, 16.5, 'Très bon travail'),
(3, 1, 2, 1, 8.5, 'Doit travailler davantage'),
(3, 3, 4, 1, 14.0, 'Bonne participation'),
(4, 1, 2, 1, 17.5, 'Excellent élève'),
(5, 3, 4, 1, 9.0, 'En difficulté, besoin de soutien'),
(6, 1, 2, 1, 14.5, 'Bon potentiel'),
(7, 3, 4, 1, 16.0, 'Très bon élève'),
(8, 1, 2, 1, 19.0, 'Exceptionnel'),
(9, 2, 3, 1, 11.5, 'Peut mieux faire'),
(10, 2, 3, 1, 13.0, 'Satisfaisant'),

-- Trimestre 2
(1, 1, 2, 2, 16.0, 'Progrès notable'),
(2, 1, 2, 2, 19.0, 'Excellente progression'),
(3, 1, 2, 2, 10.5, 'Légère amélioration'),
(4, 1, 2, 2, 18.0, 'Toujours excellent'),
(5, 3, 4, 2, 8.0, 'Difficultés persistantes');

-- Insertion des évaluations de test
INSERT INTO evaluations (etudiant_id, professeur_id, matiere_id, type, description, date_evaluation) VALUES
(3, 2, 1, 'absence', 'Absent sans justification', '2025-01-15'),
(3, 2, 1, 'absence', 'Retard important', '2025-01-20'),
(5, 4, 3, 'perturbation', 'Bavardage en classe', '2025-01-18'),
(1, 2, 1, 'remarque', 'Participation exceptionnelle', '2025-01-22'),
(3, 2, 1, 'absence', 'Troisième absence ce mois-ci', '2025-01-25'),
(7, 4, 3, 'perturbation', 'Matériel non apporté', '2025-01-19'),
(9, 3, 2, 'remarque', 'Excellent travail de groupe', '2025-01-21');

-- Insertion d'alertes de test
INSERT INTO alertes (etudiant_id, type_alerte, message, statut) VALUES
(3, 'difficulte', 'Note de 8.5/20 en Mathématiques (Trimestre 1)', 'non_lu'),
(5, 'difficulte', 'Note de 9.0/20 en Sciences Physiques (Trimestre 1)', 'non_lu'),
(3, 'absence_repetee', '3 absences en Mathématiques dans les 30 derniers jours', 'non_lu'),
(8, 'excellence', 'Note exceptionnelle de 19/20 en Mathématiques (Trimestre 1)', 'lu');

-- ===========================================
-- TRIGGERS POUR LE SYSTÈME INTELLIGENT
-- ===========================================

DELIMITER $$

-- Trigger pour générer des alertes après l'insertion d'un résultat
CREATE TRIGGER after_insert_resultat
AFTER INSERT ON resultats
FOR EACH ROW
BEGIN
    -- Alerte pour difficulté (note < 10)
    IF NEW.note < 10 THEN
        INSERT INTO alertes (etudiant_id, type_alerte, message, statut)
        VALUES (
            NEW.etudiant_id,
            'difficulte',
            CONCAT('Difficulté détectée : note de ', NEW.note, '/20 en trimestre ', NEW.trimestre),
            'non_lu'
        );
    END IF;
    
    -- Alerte pour excellence (note >= 18)
    IF NEW.note >= 18 THEN
        INSERT INTO alertes (etudiant_id, type_alerte, message, statut)
        VALUES (
            NEW.etudiant_id,
            'excellence',
            CONCAT('Excellence détectée : note de ', NEW.note, '/20 en trimestre ', NEW.trimestre),
            'non_lu'
        );
    END IF;
    
    -- Alerte pour baisse de performance (si deuxième note dans la même matière)
    SET @ancienne_note = (
        SELECT note FROM resultats 
        WHERE etudiant_id = NEW.etudiant_id 
        AND matiere_id = NEW.matiere_id 
        AND trimestre < NEW.trimestre
        ORDER BY trimestre DESC 
        LIMIT 1
    );
    
    IF @ancienne_note IS NOT NULL AND (NEW.note - @ancienne_note) < -2 THEN
        INSERT INTO alertes (etudiant_id, type_alerte, message, statut)
        VALUES (
            NEW.etudiant_id,
            'baisse_performance',
            CONCAT('Baisse de performance : de ', @ancienne_note, '/20 à ', NEW.note, '/20 en trimestre ', NEW.trimestre),
            'non_lu'
        );
    END IF;
END$$

-- Trigger pour vérifier les absences répétées
CREATE TRIGGER after_insert_evaluation
AFTER INSERT ON evaluations
FOR EACH ROW
BEGIN
    IF NEW.type = 'absence' THEN
        -- Compter les absences dans les 30 derniers jours
        SET @nb_absences = (
            SELECT COUNT(*) 
            FROM evaluations 
            WHERE etudiant_id = NEW.etudiant_id 
            AND type = 'absence' 
            AND date_evaluation >= DATE_SUB(NEW.date_evaluation, INTERVAL 30 DAY)
        );
        
        -- Générer une alerte si 3 absences ou plus
        IF @nb_absences >= 3 THEN
            INSERT INTO alertes (etudiant_id, type_alerte, message, statut)
            VALUES (
                NEW.etudiant_id,
                'absence_repetee',
                CONCAT(@nb_absences, ' absences dans les 30 derniers jours'),
                'non_lu'
            );
        END IF;
    END IF;
END$$

DELIMITER ;

-- ===========================================
-- VUES POUR LES RAPPORTS
-- ===========================================

-- Vue pour les résultats complets
CREATE VIEW vue_resultats_complets AS
SELECT 
    r.id,
    e.matricule,
    e.nom_complet as etudiant,
    e.classe,
    m.nom as matiere,
    m.code as code_matiere,
    u.nom as professeur,
    r.trimestre,
    r.note,
    r.appreciation,
    r.date_ajout,
    CASE 
        WHEN r.note < 10 THEN 'Insuffisant'
        WHEN r.note < 12 THEN 'Passable'
        WHEN r.note < 14 THEN 'Assez bien'
        WHEN r.note < 16 THEN 'Bien'
        WHEN r.note < 18 THEN 'Très bien'
        ELSE 'Excellent'
    END as mention
FROM resultats r
JOIN etudiants e ON r.etudiant_id = e.id
JOIN matieres m ON r.matiere_id = m.id
JOIN utilisateurs u ON r.professeur_id = u.id;

-- Vue pour les statistiques par classe
CREATE VIEW vue_statistiques_classes AS
SELECT 
    e.classe,
    COUNT(DISTINCT e.id) as nb_etudiants,
    COUNT(r.id) as nb_resultats,
    AVG(r.note) as moyenne_classe,
    MIN(r.note) as note_min,
    MAX(r.note) as note_max,
    SUM(CASE WHEN r.note < 10 THEN 1 ELSE 0 END) as notes_insuffisantes,
    SUM(CASE WHEN r.note >= 16 THEN 1 ELSE 0 END) as notes_excellentes
FROM etudiants e
LEFT JOIN resultats r ON e.id = r.etudiant_id
WHERE e.classe IS NOT NULL
GROUP BY e.classe;

-- Vue pour les alertes récentes
CREATE VIEW vue_alertes_recentes AS
SELECT 
    a.*,
    e.nom_complet as etudiant,
    e.classe,
    DATEDIFF(NOW(), a.date_alerte) as jours_ecoules
FROM alertes a
JOIN etudiants e ON a.etudiant_id = e.id
WHERE a.statut = 'non_lu'
ORDER BY a.date_alerte DESC;

-- Vue pour les évaluations détaillées
CREATE VIEW vue_evaluations_detaillees AS
SELECT 
    e.id as evaluation_id,
    et.nom_complet as etudiant,
    et.classe,
    m.nom as matiere,
    u.nom as professeur,
    ev.type,
    ev.description,
    ev.date_evaluation,
    ev.date_creation
FROM evaluations ev
JOIN etudiants et ON ev.etudiant_id = et.id
LEFT JOIN matieres m ON ev.matiere_id = m.id
JOIN utilisateurs u ON ev.professeur_id = u.id;

-- ===========================================
-- PROCÉDURES STOCKÉES
-- ===========================================

DELIMITER $$

-- Procédure pour obtenir les statistiques d'un étudiant
CREATE PROCEDURE stats_etudiant(IN etudiant_id INT)
BEGIN
    -- Nombre de résultats
    SELECT COUNT(*) as nb_resultats,
           AVG(note) as moyenne_generale,
           MIN(note) as note_min,
           MAX(note) as note_max
    FROM resultats
    WHERE etudiant_id = etudiant_id;
    
    -- Nombre d'absences
    SELECT COUNT(*) as nb_absences
    FROM evaluations
    WHERE etudiant_id = etudiant_id 
    AND type = 'absence'
    AND date_evaluation >= DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Derniers résultats
    SELECT r.note, m.nom as matiere, r.trimestre, r.date_ajout
    FROM resultats r
    JOIN matieres m ON r.matiere_id = m.id
    WHERE r.etudiant_id = etudiant_id
    ORDER BY r.date_ajout DESC
    LIMIT 5;
END$$

-- Procédure pour générer un bulletin de notes
CREATE PROCEDURE bulletin_etudiant(IN etudiant_id INT, IN trimestre INT)
BEGIN
    SELECT 
        m.nom as matiere,
        r.note,
        r.appreciation,
        u.nom as professeur
    FROM resultats r
    JOIN matieres m ON r.matiere_id = m.id
    JOIN utilisateurs u ON r.professeur_id = u.id
    WHERE r.etudiant_id = etudiant_id
    AND r.trimestre = trimestre
    ORDER BY m.nom;
    
    -- Calcul de la moyenne
    SELECT 
        AVG(note) as moyenne_generale,
        COUNT(*) as nb_matieres
    FROM resultats
    WHERE etudiant_id = etudiant_id
    AND trimestre = trimestre;
END$$

DELIMITER ;

-- ===========================================
-- UTILISATEUR DE L'APPLICATION
-- ===========================================

-- Créer un utilisateur dédié pour l'application
CREATE USER 'app_suivi'@'localhost' IDENTIFIED BY 'SuiviScolaire2025!';
GRANT SELECT, INSERT, UPDATE, DELETE ON suivi_scolaire.* TO 'app_suivi'@'localhost';
GRANT EXECUTE ON PROCEDURE suivi_scolaire.stats_etudiant TO 'app_suivi'@'localhost';
GRANT EXECUTE ON PROCEDURE suivi_scolaire.bulletin_etudiant TO 'app_suivi'@'localhost';
FLUSH PRIVILEGES;

-- ===========================================
-- INDEX SUPPLÉMENTAIRES POUR LES PERFORMANCES
-- ===========================================

-- Index pour les recherches fréquentes
CREATE INDEX idx_etudiants_search ON etudiants(nom_complet, classe, matricule);
CREATE INDEX idx_resultats_search ON resultats(etudiant_id, matiere_id, trimestre);
CREATE INDEX idx_alertes_search ON alertes(statut, date_alerte);

-- ===========================================
-- VÉRIFICATION ET MAINTENANCE
-- ===========================================

-- Vérifier l'intégrité des données
DELIMITER $$

CREATE EVENT maintenance_quotidienne
ON SCHEDULE EVERY 1 DAY
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    -- Mettre à jour le statut des alertes anciennes
    UPDATE alertes 
    SET statut = 'lu' 
    WHERE statut = 'non_lu' 
    AND date_alerte < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Nettoyer le cache hors ligne synchronisé
    DELETE FROM cache_hors_ligne 
    WHERE statut = 'synchronise' 
    AND date_creation < DATE_SUB(NOW(), INTERVAL 7 DAY);
    
    -- Optimiser les tables
    OPTIMIZE TABLE utilisateurs, etudiants, matieres, resultats, evaluations, alertes;
END$$

DELIMITER ;

-- ===========================================
-- FIN DU SCRIPT
-- ===========================================
