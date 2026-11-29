-- Intégration : le fichier peut être importé sur une base neuve comme sur une base existante.
-- Les tables et contraintes déjà présentes sont conservées avec leurs données ; seules les parties
-- manquantes sont créées (par exemple la colonne pseudo d'Eya sur une ancienne base).
CREATE DATABASE IF NOT EXISTS yalla_quest
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE yalla_quest;

CREATE TABLE IF NOT EXISTS images (
    id_image VARCHAR(64) PRIMARY KEY,
    chemin VARCHAR(2048) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS guilde (
    id_guilde INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT NULL,
    date_creation DATE NOT NULL,
    id_utilisateur_createur INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    mail VARCHAR(254) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    statut ENUM('actif', 'bloque') NOT NULL DEFAULT 'actif',
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    total_xp INT UNSIGNED NOT NULL DEFAULT 0,
    niveau INT UNSIGNED NOT NULL DEFAULT 1,
    derniere_prolongation_at DATETIME DEFAULT NULL,
    id_totem INT UNSIGNED NULL,
    date_obtention_totem DATE NULL,
    img_profil VARCHAR(100) DEFAULT NULL,
    id_guilde INT UNSIGNED DEFAULT NULL,
    CONSTRAINT uq_utilisateur_mail UNIQUE (mail),
    CONSTRAINT fk_utilisateur_img_profil
        FOREIGN KEY (img_profil) REFERENCES images (id_image),
    CONSTRAINT fk_utilisateur_guilde
        FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde)
) ENGINE=InnoDB;

SET @yq_sql := IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'guilde' AND CONSTRAINT_NAME = 'fk_guilde_createur') = 0,
    'ALTER TABLE guilde ADD CONSTRAINT fk_guilde_createur FOREIGN KEY (id_utilisateur_createur) REFERENCES utilisateur (id_utilisateur)',
    'DO 0');
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

CREATE TABLE IF NOT EXISTS competence (
    id_competence INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT NULL,
    visuel VARCHAR(255) NULL,
    pourcentage DECIMAL(5,2) NULL,
    id_utilisateur_maj INT UNSIGNED NOT NULL,
    CONSTRAINT fk_competence_utilisateur_maj
        FOREIGN KEY (id_utilisateur_maj) REFERENCES utilisateur (id_utilisateur)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS totem (
    id_totem INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    visuel VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    seuil INT UNSIGNED NOT NULL,
    id_competence INT UNSIGNED NOT NULL,
    id_utilisateur_maj INT UNSIGNED NOT NULL,
    CONSTRAINT uq_totem_competence UNIQUE (id_competence),
    CONSTRAINT fk_totem_competence
        FOREIGN KEY (id_competence) REFERENCES competence (id_competence),
    CONSTRAINT fk_totem_utilisateur_maj
        FOREIGN KEY (id_utilisateur_maj) REFERENCES utilisateur (id_utilisateur)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exp_competence (
    id_utilisateur INT UNSIGNED NOT NULL,
    id_competence INT UNSIGNED NOT NULL,
    xp_c INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_utilisateur, id_competence),
    CONSTRAINT fk_exp_competence_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_exp_competence_competence
        FOREIGN KEY (id_competence) REFERENCES competence (id_competence)
) ENGINE=InnoDB;

SET @yq_sql := IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND CONSTRAINT_NAME = 'fk_utilisateur_totem') = 0,
    'ALTER TABLE utilisateur ADD CONSTRAINT fk_utilisateur_totem FOREIGN KEY (id_totem) REFERENCES totem (id_totem)',
    'DO 0');
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

CREATE TABLE IF NOT EXISTS categorie (
    id_categorie INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quete (
    id_quete INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    difficulte VARCHAR(30) NOT NULL,
    xp INT UNSIGNED NOT NULL,
    id_categorie INT UNSIGNED NOT NULL,
    id_competence INT UNSIGNED NOT NULL,
    CONSTRAINT fk_quete_categorie
        FOREIGN KEY (id_categorie) REFERENCES categorie (id_categorie),
    CONSTRAINT fk_quete_competence
        FOREIGN KEY (id_competence) REFERENCES competence (id_competence)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS programmation (
    id_programmation INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT UNSIGNED NOT NULL,
    id_quete INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut VARCHAR(30) NOT NULL DEFAULT 'programmee',
    CONSTRAINT uq_programmation_utilisateur_quete_debut
        UNIQUE (id_utilisateur, id_quete, date_debut),
    KEY ix_programmation_utilisateur_fin (id_utilisateur, date_fin),
    CONSTRAINT ck_programmation_dates CHECK (date_fin >= date_debut),
    CONSTRAINT fk_programmation_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_programmation_quete
        FOREIGN KEY (id_quete) REFERENCES quete (id_quete)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS type_act (
    id_type_act INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    unite_mesure VARCHAR(50) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activite_quete (
    id_activite INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    quantite DECIMAL(10,2) NOT NULL,
    description TEXT NULL,
    id_quete INT UNSIGNED NOT NULL,
    id_type_act INT UNSIGNED NOT NULL,
    CONSTRAINT fk_activite_quete
        FOREIGN KEY (id_quete) REFERENCES quete (id_quete),
    CONSTRAINT fk_activite_type_act
        FOREIGN KEY (id_type_act) REFERENCES type_act (id_type_act)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS realiser (
    id_utilisateur INT UNSIGNED NOT NULL,
    id_activite INT UNSIGNED NOT NULL,
    ressenti TEXT NULL,
    date_validation DATE NULL,
    note_preuve TEXT NULL,
    PRIMARY KEY (id_utilisateur, id_activite),
    CONSTRAINT fk_realiser_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_realiser_activite
        FOREIGN KEY (id_activite) REFERENCES activite_quete (id_activite)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS objectif (
    id_objectif INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(150) NOT NULL,
    note TEXT NULL,
    description TEXT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    date_limite DATE NULL,
    statut ENUM('a_venir', 'en_cours', 'atteint') NOT NULL DEFAULT 'en_cours',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_utilisateur INT UNSIGNED NULL,
    id_categorie INT UNSIGNED NOT NULL,
    id_competence INT UNSIGNED NULL,
    CONSTRAINT fk_objectif_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_objectif_categorie
        FOREIGN KEY (id_categorie) REFERENCES categorie (id_categorie),
    CONSTRAINT fk_objectif_competence
        FOREIGN KEY (id_competence) REFERENCES competence (id_competence)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS etape_objectif (
    id_etape_objectif INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    est_validee BOOLEAN NOT NULL DEFAULT FALSE,
    date_validation DATETIME NULL,
    id_objectif INT UNSIGNED NOT NULL,
    CONSTRAINT fk_etape_objectif_objectif
        FOREIGN KEY (id_objectif) REFERENCES objectif (id_objectif)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS adherer (
    id_utilisateur INT UNSIGNED NOT NULL,
    id_guilde INT UNSIGNED NOT NULL,
    date_adhesion DATE NOT NULL,
    PRIMARY KEY (id_utilisateur, id_guilde),
    CONSTRAINT fk_adherer_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_adherer_guilde
        FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS proposition (
    id_proposition INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    date_proposition DATE NOT NULL,
    date_limite_vote DATE NOT NULL,
    id_guilde INT UNSIGNED NOT NULL,
    id_quete INT UNSIGNED NOT NULL,
    CONSTRAINT fk_proposition_guilde
        FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde),
    CONSTRAINT fk_proposition_quete
        FOREIGN KEY (id_quete) REFERENCES quete (id_quete)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS voter (
    id_utilisateur INT UNSIGNED NOT NULL,
    id_proposition INT UNSIGNED NOT NULL,
    date_vote DATE NOT NULL,
    reponse_vote VARCHAR(30) NOT NULL,
    PRIMARY KEY (id_utilisateur, id_proposition),
    CONSTRAINT fk_voter_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_voter_proposition
        FOREIGN KEY (id_proposition) REFERENCES proposition (id_proposition)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS publication (
    id_publication INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    titre VARCHAR(150) NOT NULL,
    contenu TEXT NOT NULL,
    date_publication DATE NOT NULL,
    statut VARCHAR(30) NOT NULL,
    sources TEXT NULL,
    id_utilisateur INT UNSIGNED NOT NULL,
    CONSTRAINT fk_publication_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS signalement (
    id_signalement INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    motif VARCHAR(150) NOT NULL,
    commentaire TEXT NULL,
    date_signalement DATE NOT NULL,
    statut VARCHAR(30) NOT NULL,
    id_utilisateur INT UNSIGNED NOT NULL,
    id_publication INT UNSIGNED NOT NULL,
    CONSTRAINT fk_signalement_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur),
    CONSTRAINT fk_signalement_publication
        FOREIGN KEY (id_publication) REFERENCES publication (id_publication)
) ENGINE=InnoDB;

-- Eya : pseudo utilisé par l’inscription, compatible avec les anciens comptes.
SET @yq_sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND COLUMN_NAME = 'pseudo') = 0,
    'ALTER TABLE utilisateur ADD COLUMN pseudo VARCHAR(50) NULL AFTER prenom',
    'DO 0');
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;
SET @yq_sql := IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND CONSTRAINT_NAME = 'uq_utilisateur_pseudo') = 0,
    'ALTER TABLE utilisateur ADD CONSTRAINT uq_utilisateur_pseudo UNIQUE (pseudo)',
    'DO 0');
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

-- =====================================================================
-- Module Objectifs : données de départ et migration idempotente
-- =====================================================================

-- b. Données de départ idempotentes : catégories et compétences
INSERT INTO categorie (nom, description)
SELECT 'Activité physique', 'Sport, endurance, force et mobilité'
WHERE NOT EXISTS (SELECT 1 FROM categorie WHERE nom = 'Activité physique');

INSERT INTO categorie (nom, description)
SELECT 'Nutrition & Santé', 'Alimentation équilibrée et hydratation'
WHERE NOT EXISTS (SELECT 1 FROM categorie WHERE nom = 'Nutrition & Santé');

INSERT INTO categorie (nom, description)
SELECT 'Santé mentale', 'Méditation, concentration et gestion du stress'
WHERE NOT EXISTS (SELECT 1 FROM categorie WHERE nom = 'Santé mentale');

INSERT INTO categorie (nom, description)
SELECT 'Sommeil & Récupération', 'Qualité du sommeil, repos et récupération'
WHERE NOT EXISTS (SELECT 1 FROM categorie WHERE nom = 'Sommeil & Récupération');

INSERT INTO categorie (nom, description)
SELECT 'Habitudes de vie', 'Routines quotidiennes, lecture et discipline'
WHERE NOT EXISTS (SELECT 1 FROM categorie WHERE nom = 'Habitudes de vie');

INSERT INTO competence (nom, description, visuel, pourcentage, id_utilisateur_maj)
SELECT 'Force', 'Renforcement musculaire', 'force.jpg', 30.00,
       (SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur ASC LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Force')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage, id_utilisateur_maj)
SELECT 'Endurance', 'Marche, cardio', 'endurance.jpg', 30.00,
       (SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur ASC LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Endurance')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage, id_utilisateur_maj)
SELECT 'Mobilité', 'Étirements, souplesse', 'mobilite.jpg', 10.00,
       (SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur ASC LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Mobilité')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage, id_utilisateur_maj)
SELECT 'Focus', 'Respiration, sérénité', 'focus.jpg', 20.00,
       (SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur ASC LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Focus')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage, id_utilisateur_maj)
SELECT 'Nutrition', 'Recettes locales, hydratation', 'nutrition.jpg', 10.00,
       (SELECT id_utilisateur FROM utilisateur WHERE role = 'admin' ORDER BY id_utilisateur ASC LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Nutrition')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

-- a. Suppression de objectif.xp_recompense
SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'xp_recompense') > 0,
    'ALTER TABLE objectif DROP COLUMN xp_recompense',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

-- c. Migration de objectif.categorie (texte) vers id_categorie INT UNSIGNED + FK
SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'id_categorie') = 0,
    'ALTER TABLE objectif ADD COLUMN id_categorie INT UNSIGNED NULL AFTER id_utilisateur',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

SET @yq_has_old_cat := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'categorie'
);

SET @yq_sql := IF(@yq_has_old_cat > 0,
    'INSERT INTO categorie (nom) SELECT DISTINCT TRIM(o.categorie) FROM objectif o WHERE o.categorie IS NOT NULL AND TRIM(o.categorie) <> '''' AND NOT EXISTS (SELECT 1 FROM categorie c WHERE c.nom COLLATE utf8mb4_unicode_ci = TRIM(o.categorie) COLLATE utf8mb4_unicode_ci)',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

SET @yq_sql := IF(@yq_has_old_cat > 0,
    'UPDATE objectif o INNER JOIN categorie c ON c.nom COLLATE utf8mb4_unicode_ci = TRIM(o.categorie) COLLATE utf8mb4_unicode_ci SET o.id_categorie = c.id_categorie WHERE o.id_categorie IS NULL',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

UPDATE objectif
SET id_categorie = (SELECT id_categorie FROM categorie ORDER BY id_categorie ASC LIMIT 1)
WHERE id_categorie IS NULL;

SET @yq_sql := IF(@yq_has_old_cat > 0,
    'ALTER TABLE objectif DROP COLUMN categorie',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

ALTER TABLE objectif MODIFY COLUMN id_categorie INT UNSIGNED NOT NULL;

SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND CONSTRAINT_NAME = 'fk_objectif_categorie') = 0,
    'ALTER TABLE objectif ADD CONSTRAINT fk_objectif_categorie FOREIGN KEY (id_categorie) REFERENCES categorie (id_categorie)',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

-- e. Clé primaire : déplacer d'éventuelles FK depuis objectif.id puis faire de id_objectif la seule PK AUTO_INCREMENT
SET @yq_fk_drop := (
    SELECT CONCAT('ALTER TABLE `', TABLE_NAME, '` DROP FOREIGN KEY `', CONSTRAINT_NAME, '`')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND REFERENCED_TABLE_SCHEMA = DATABASE()
      AND REFERENCED_TABLE_NAME = 'objectif'
      AND REFERENCED_COLUMN_NAME = 'id'
    LIMIT 1
);
SET @yq_sql := IFNULL(@yq_fk_drop, 'DO 0');
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

SET @yq_has_id := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'id'
);
SET @yq_has_id_obj := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'id_objectif'
);
SET @yq_id_obj_gen := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'id_objectif' AND EXTRA LIKE '%GENERATED%'
);

SET @yq_sql := IF(@yq_has_id > 0 AND @yq_has_id_obj > 0 AND @yq_id_obj_gen > 0,
    'ALTER TABLE objectif DROP COLUMN id_objectif, CHANGE COLUMN id id_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT',
    IF(@yq_has_id > 0 AND @yq_has_id_obj > 0,
        'ALTER TABLE objectif MODIFY COLUMN id INT NOT NULL, DROP PRIMARY KEY, DROP COLUMN id, MODIFY COLUMN id_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
        IF(@yq_has_id > 0,
            'ALTER TABLE objectif CHANGE COLUMN id id_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT',
            'DO 0'
        )
    )
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

-- d & g. Colonnes date_debut/date_fin DATETIME, id_utilisateur NULL-able, id_competence NULL-able + FKs
UPDATE objectif
SET date_debut = COALESCE(date_debut, date_creation, NOW()),
    date_fin = COALESCE(date_fin, date_debut, NOW())
WHERE date_debut IS NULL OR date_fin IS NULL;

ALTER TABLE objectif
    MODIFY COLUMN date_debut DATETIME NOT NULL,
    MODIFY COLUMN date_fin DATETIME NOT NULL,
    MODIFY COLUMN statut ENUM('a_venir', 'en_cours', 'atteint') NOT NULL DEFAULT 'en_cours',
    MODIFY COLUMN id_utilisateur INT UNSIGNED NULL;

SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND COLUMN_NAME = 'id_competence') = 0,
    'ALTER TABLE objectif ADD COLUMN id_competence INT UNSIGNED NULL AFTER id_categorie',
    'ALTER TABLE objectif MODIFY COLUMN id_competence INT UNSIGNED NULL'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND CONSTRAINT_NAME = 'fk_objectif_utilisateur') = 0,
    'ALTER TABLE objectif ADD CONSTRAINT fk_objectif_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur)',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'objectif' AND CONSTRAINT_NAME = 'fk_objectif_competence') = 0,
    'ALTER TABLE objectif ADD CONSTRAINT fk_objectif_competence FOREIGN KEY (id_competence) REFERENCES competence (id_competence)',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

-- f. etape_objectif : alignement sur id_etape_objectif, types et FK vers objectif(id_objectif)
SET @yq_has_ideo := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etape_objectif' AND COLUMN_NAME = 'IdEO'
);
SET @yq_has_id_eo := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etape_objectif' AND COLUMN_NAME = 'id_etape_objectif'
);
SET @yq_id_eo_gen := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'etape_objectif' AND COLUMN_NAME = 'id_etape_objectif' AND EXTRA LIKE '%GENERATED%'
);

SET @yq_sql := IF(@yq_has_ideo > 0 AND @yq_has_id_eo > 0 AND @yq_id_eo_gen > 0,
    'ALTER TABLE etape_objectif DROP COLUMN id_etape_objectif, CHANGE COLUMN IdEO id_etape_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT',
    IF(@yq_has_ideo > 0 AND @yq_has_id_eo > 0,
        'ALTER TABLE etape_objectif MODIFY COLUMN IdEO INT NOT NULL, DROP PRIMARY KEY, DROP COLUMN IdEO, MODIFY COLUMN id_etape_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
        IF(@yq_has_ideo > 0,
            'ALTER TABLE etape_objectif CHANGE COLUMN IdEO id_etape_objectif INT UNSIGNED NOT NULL AUTO_INCREMENT',
            'DO 0'
        )
    )
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;

ALTER TABLE etape_objectif
    MODIFY COLUMN titre VARCHAR(255) NOT NULL,
    MODIFY COLUMN est_validee TINYINT(1) NOT NULL DEFAULT 0,
    MODIFY COLUMN date_validation DATETIME NULL,
    MODIFY COLUMN id_objectif INT UNSIGNED NOT NULL;

SET @yq_sql := IF(
    (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'etape_objectif' AND CONSTRAINT_NAME = 'fk_etape_objectif_objectif') = 0,
    'ALTER TABLE etape_objectif ADD CONSTRAINT fk_etape_objectif_objectif FOREIGN KEY (id_objectif) REFERENCES objectif (id_objectif)',
    'DO 0'
);
PREPARE yq_stmt FROM @yq_sql;
EXECUTE yq_stmt;
DEALLOCATE PREPARE yq_stmt;
