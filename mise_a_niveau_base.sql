-- Met une ancienne base yalla_quest au niveau de yalla_quest.sql, sans supprimer ni colonne ni ligne.
-- Rejouable. À importer avant guilde_metiers.sql. Inutile sur une base créée avec le yalla_quest.sql actuel.
SET NAMES utf8mb4;

-- id_utilisateur_maj : supprimée du schéma par Darine. Elle est gardée, mais devient facultative (le code ne la remplit plus).
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'competence' AND column_name = 'id_utilisateur_maj' AND is_nullable = 'NO') = 1,
  'ALTER TABLE competence MODIFY id_utilisateur_maj INT UNSIGNED NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'totem' AND column_name = 'id_utilisateur_maj' AND is_nullable = 'NO') = 1,
  'ALTER TABLE totem MODIFY id_utilisateur_maj INT UNSIGNED NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- Communauté : heure de publication.
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'publication' AND column_name = 'heure_publication') = 0,
  'ALTER TABLE publication ADD COLUMN heure_publication TIME DEFAULT NULL AFTER date_publication', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- Objectifs : catégorie, description, dates avec heure. Seulement si la table est vide (id_categorie est obligatoire).
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'objectif' AND column_name = 'id_categorie') = 0
    AND (SELECT COUNT(*) FROM objectif) = 0,
  'ALTER TABLE objectif
     MODIFY note TEXT NULL, MODIFY date_debut DATETIME NOT NULL, MODIFY date_fin DATETIME NOT NULL,
     MODIFY statut ENUM(''a_venir'',''en_cours'',''atteint'') NOT NULL DEFAULT ''en_cours'',
     MODIFY id_utilisateur INT UNSIGNED NULL, MODIFY id_competence INT UNSIGNED NULL,
     ADD COLUMN description TEXT NULL, ADD COLUMN date_limite DATE NULL,
     ADD COLUMN date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
     ADD COLUMN id_categorie INT UNSIGNED NOT NULL,
     ADD CONSTRAINT fk_objectif_categorie FOREIGN KEY (id_categorie) REFERENCES categorie (id_categorie)', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'etape_objectif' AND column_name = 'date_validation' AND data_type = 'date') = 1,
  'ALTER TABLE etape_objectif MODIFY date_validation DATETIME NULL, MODIFY titre VARCHAR(255) NOT NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- Profil : historique des modifications (même définition que yalla_quest.sql).
CREATE TABLE IF NOT EXISTS historique_modifications_profil (
    id_modification INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NOT NULL,
    champ_modifie ENUM('nom', 'prenom', 'mail', 'mot_de_passe', 'img_profil') NOT NULL,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_modification),
    KEY idx_historique_profil_date (date_modification, id_modification),
    CONSTRAINT fk_historique_profil_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Darine : mot de passe oublié. Un lien de réinitialisation = une ligne ; seul le SHA-256 du jeton est stocké.
CREATE TABLE IF NOT EXISTS `reinitialisation_mdp` (
  `id_reinitialisation` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expire_at` datetime NOT NULL,
  `utilise_at` datetime DEFAULT NULL,
  `cree_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reinitialisation`),
  UNIQUE KEY `uq_reinitialisation_token` (`token_hash`),
  KEY `idx_reinitialisation_utilisateur` (`id_utilisateur`, `cree_at`),
  CONSTRAINT `fk_reinitialisation_utilisateur` FOREIGN KEY (`id_utilisateur`)
    REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
