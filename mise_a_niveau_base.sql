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

-- Dorra : deuxième vérification (Microsoft Authenticator) et reconnaissance faciale.
-- totp_secret : secret chiffré (clé dans yallaquest-totp.php) ; totp_last_step : dernier intervalle de 30 s utilisé ;
-- face_id : identifiant de la référence faciale chez Luxand.cloud (aucune image n'est gardée).
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'totp_secret') = 0,
  'ALTER TABLE utilisateur ADD COLUMN totp_secret TEXT DEFAULT NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'totp_last_step') = 0,
  'ALTER TABLE utilisateur ADD COLUMN totp_last_step BIGINT DEFAULT NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'face_id') = 0,
  'ALTER TABLE utilisateur ADD COLUMN face_id VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;
SET @s = IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND index_name = 'uq_utilisateur_face_id') = 0,
  'ALTER TABLE utilisateur ADD UNIQUE KEY uq_utilisateur_face_id (face_id)', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- Houssem : rôle super_admin. Les valeurs 'admin' et 'user' déjà enregistrées sont conservées.
SET @s = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'role' AND column_type NOT LIKE '%super_admin%') = 1,
  'ALTER TABLE utilisateur MODIFY role ENUM(''admin'',''user'',''super_admin'') NOT NULL DEFAULT ''user''', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- Houssem : journal des actions d'administration (page « Administrateurs », fiche d'un admin).
-- Une ligne par action faite depuis le back-office : qui, sur quel compte, quoi, quand.
-- Le nom du compte visé est copié : l'action reste lisible même après la suppression du compte.
CREATE TABLE IF NOT EXISTS `journal_admin` (
  `id_journal` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_admin` int(10) UNSIGNED DEFAULT NULL,
  `id_cible` int(10) UNSIGNED DEFAULT NULL,
  `nom_cible` varchar(201) NOT NULL,
  `action` enum('creation','promotion_admin','promotion_super_admin','retrogradation','blocage','deblocage','suppression') NOT NULL,
  `date_action` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_journal`),
  KEY `idx_journal_admin` (`id_admin`, `date_action`),
  CONSTRAINT `fk_journal_admin_admin` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL,
  CONSTRAINT `fk_journal_admin_cible` FOREIGN KEY (`id_cible`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Connexion Google / GitHub / Microsoft (OAuth 2.0 / OpenID Connect) : comptes externes liés à un utilisateur.
-- Un compte YallaQuest a au plus une liaison par fournisseur ; la suppression du compte supprime ses liaisons.
CREATE TABLE IF NOT EXISTS `compte_oauth` (
  `id_compte_oauth` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `fournisseur` enum('google','github','microsoft') NOT NULL,
  `id_fournisseur` varchar(255) NOT NULL,
  `email_fournisseur` varchar(254) DEFAULT NULL,
  `date_liaison` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_compte_oauth`),
  UNIQUE KEY `uq_oauth_fournisseur` (`fournisseur`, `id_fournisseur`),
  UNIQUE KEY `uq_oauth_utilisateur_fournisseur` (`id_utilisateur`, `fournisseur`),
  CONSTRAINT `fk_oauth_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Houssem : le PREMIER super-administrateur se désigne ici, par une personne qui a accès à la base
-- (ensuite, un super-admin promeut un admin actif depuis la page « Administrateurs »).
-- Remplacer l'adresse, retirer les « -- », exécuter, puis se reconnecter :
-- UPDATE utilisateur SET role = 'super_admin' WHERE mail = 'adresse.du.responsable@exemple.tn' AND statut = 'actif';
