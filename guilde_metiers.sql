-- Guildes : base des métiers avancés (niveaux, recommandation, classement, candidature, inactivité, événements).
-- À importer dans yalla_quest APRÈS yalla_quest.sql. Rejouable : une étape déjà faite est sautée.
-- 4 nouvelles tables ; colonnes ajoutées à guilde, adherer et utilisateur (toutes facultatives ou avec une valeur
-- par défaut : les requêtes des autres modules ne changent pas). Les listes sont en JSON (colonnes TEXT).
SET NAMES utf8mb4;

-- ---------- guilde : profil, règles de candidature, règles d'inactivité, dernier classement calculé ----------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'guilde' AND column_name = 'classement') = 0,
 'ALTER TABLE guilde
    ADD COLUMN langue VARCHAR(10) NULL,
    ADD COLUMN interets TEXT NULL,
    ADD COLUMN sur_candidature TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN niveau_min INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN anciennete_min INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN questions TEXT NULL,
    ADD COLUMN inactivite_active TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN jours_inactif INT UNSIGNED NOT NULL DEFAULT 14,
    ADD COLUMN jours_delai INT UNSIGNED NOT NULL DEFAULT 7,
    ADD COLUMN action_inactif ENUM(''retrograder'',''retirer'') NOT NULL DEFAULT ''retrograder'',
    ADD COLUMN classement TEXT NULL', 'DO 0');
PREPARE etape FROM @sql; EXECUTE etape; DEALLOCATE PREPARE etape;

-- ---------- adherer : rôle, annonce de niveau, avertissement, dernier classement du membre ----------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'adherer' AND column_name = 'classement') = 0,
 'ALTER TABLE adherer
    ADD COLUMN role ENUM(''chef'',''officier'',''membre'') NOT NULL DEFAULT ''membre'',
    ADD COLUMN niveau_vu INT UNSIGNED NULL,
    ADD COLUMN date_avertissement DATETIME NULL,
    ADD COLUMN classement TEXT NULL', 'DO 0');
PREPARE etape FROM @sql; EXECUTE etape; DEALLOCATE PREPARE etape;

-- ---------- utilisateur : préférences de guilde et visites de la page Guildes ----------
SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'guilde_derniere_visite') = 0,
 'ALTER TABLE utilisateur
    ADD COLUMN guilde_langue VARCHAR(10) NULL,
    ADD COLUMN guilde_interets TEXT NULL,
    ADD COLUMN guilde_premiere_visite DATETIME NULL,
    ADD COLUMN guilde_derniere_visite DATETIME NULL', 'DO 0');
PREPARE etape FROM @sql; EXECUTE etape; DEALLOCATE PREPARE etape;

-- ---------- 1. Journal : gains d'XP (un message publié en est un), historique automatique, file d'e-mails ----------
CREATE TABLE IF NOT EXISTS guilde_journal (
  id_journal INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_guilde INT UNSIGNED NULL,
  id_utilisateur INT UNSIGNED NULL,
  type ENUM('quete','message','don','evenement','victoire','historique','email') NOT NULL,
  reference VARCHAR(60) NULL,
  titre VARCHAR(200) NULL,
  contenu TEXT NULL,
  xp_base INT UNSIGNED NOT NULL DEFAULT 0,
  xp INT UNSIGNED NOT NULL DEFAULT 0,
  statut ENUM('en_attente','envoye','simule','echec') NULL,
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
  date_journal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_guilde_journal (id_utilisateur, type, reference),
  KEY ix_guilde_journal_guilde (id_guilde, type, date_journal),
  KEY ix_guilde_journal_statut (statut, id_journal),
  CONSTRAINT fk_gj_guilde FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde) ON DELETE CASCADE,
  CONSTRAINT fk_gj_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 2. Candidatures (reponses : questions et réponses recopiées en JSON) ----------
CREATE TABLE IF NOT EXISTS guilde_candidature (
  id_candidature INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_guilde INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NOT NULL,
  statut ENUM('en_attente','acceptee','refusee','annulee') NOT NULL DEFAULT 'en_attente',
  automatique TINYINT(1) NOT NULL DEFAULT 0,
  motif VARCHAR(255) NOT NULL DEFAULT '',
  reponses TEXT NULL,
  date_candidature DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_traitement DATETIME NULL,
  traitee_par INT UNSIGNED NULL,
  KEY ix_guilde_candidature (id_guilde, statut),
  CONSTRAINT fk_gca_guilde FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde) ON DELETE CASCADE,
  CONSTRAINT fk_gca_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_gca_officier FOREIGN KEY (traitee_par) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 3 et 4. Événements et réponses des membres ----------
CREATE TABLE IF NOT EXISTS guilde_evenement (
  id_evenement INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_guilde INT UNSIGNED NOT NULL,
  id_adversaire INT UNSIGNED NULL,
  id_createur INT UNSIGNED NULL,
  titre VARCHAR(150) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  statut ENUM('propose','accepte','refuse','annule','termine') NOT NULL,
  score_guilde INT UNSIGNED NULL,
  score_adversaire INT UNSIGNED NULL,
  id_vainqueur INT UNSIGNED NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_guilde_evenement (statut, date_debut),
  CONSTRAINT fk_gev_guilde FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde) ON DELETE CASCADE,
  CONSTRAINT fk_gev_adversaire FOREIGN KEY (id_adversaire) REFERENCES guilde (id_guilde) ON DELETE CASCADE,
  CONSTRAINT fk_gev_vainqueur FOREIGN KEY (id_vainqueur) REFERENCES guilde (id_guilde) ON DELETE SET NULL,
  CONSTRAINT fk_gev_createur FOREIGN KEY (id_createur) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS guilde_participation (
  id_evenement INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NOT NULL,
  id_guilde INT UNSIGNED NOT NULL,
  reponse ENUM('oui','peut_etre') NOT NULL,
  rappel_envoye TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_evenement, id_utilisateur),
  CONSTRAINT fk_gpa_evenement FOREIGN KEY (id_evenement) REFERENCES guilde_evenement (id_evenement) ON DELETE CASCADE,
  CONSTRAINT fk_gpa_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_gpa_guilde FOREIGN KEY (id_guilde) REFERENCES guilde (id_guilde) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
