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

-- Profil : nouvelles images de profil (10 portraits gravés, Views/img/avatars/*.jpg).
-- La loutre et le panda disparaissent : leurs membres passent au héron et à l'ours, puis les deux lignes sont retirées
-- (seule exception à « sans supprimer de ligne » : leurs fichiers n'existent plus).
CREATE TABLE IF NOT EXISTS images (
    id_image VARCHAR(64) NOT NULL,
    chemin VARCHAR(2048) NOT NULL,
    PRIMARY KEY (id_image)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO images (id_image, chemin) VALUES
    ('belier', '../../img/avatars/belier.jpg'), ('chat', '../../img/avatars/chat.jpg'),
    ('grenouille', '../../img/avatars/grenouille.jpg'), ('herisson', '../../img/avatars/herisson.jpg'),
    ('heron', '../../img/avatars/heron.jpg'), ('hibou', '../../img/avatars/hibou.jpg'),
    ('lapin', '../../img/avatars/lapin.jpg'), ('ours', '../../img/avatars/ours.jpg'),
    ('renard', '../../img/avatars/renard.jpg'), ('souris', '../../img/avatars/souris.jpg')
ON DUPLICATE KEY UPDATE chemin = VALUES(chemin);
UPDATE utilisateur SET img_profil = 'heron' WHERE img_profil = 'loutre';
UPDATE utilisateur SET img_profil = 'ours' WHERE img_profil = 'panda';
DELETE FROM images WHERE id_image IN ('loutre', 'panda');

-- Profil : chaque compte sans image de profil en reçoit une, réparties à tour de rôle en commençant par les moins choisies.
UPDATE utilisateur u
JOIN (SELECT id_utilisateur, ROW_NUMBER() OVER (ORDER BY id_utilisateur) - 1 AS n
      FROM utilisateur WHERE img_profil IS NULL OR img_profil = '') s ON s.id_utilisateur = u.id_utilisateur
JOIN (SELECT i.id_image, ROW_NUMBER() OVER (ORDER BY COUNT(u2.id_utilisateur), i.id_image) - 1 AS k,
             (SELECT COUNT(*) FROM images) AS total
      FROM images i LEFT JOIN utilisateur u2 ON u2.img_profil = i.id_image GROUP BY i.id_image) im ON im.k = s.n % im.total
SET u.img_profil = im.id_image;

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
