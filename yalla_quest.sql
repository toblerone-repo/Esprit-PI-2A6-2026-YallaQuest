-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2026 at 01:17 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `yalla_quest`
--

-- --------------------------------------------------------

--
-- Table structure for table `activite_quete`
--

CREATE TABLE `activite_quete` (
  `id_activite` int(10) UNSIGNED NOT NULL,
  `nom` varchar(150) NOT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `id_quete` int(10) UNSIGNED NOT NULL,
  `id_type_act` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `adherer`
--

CREATE TABLE `adherer` (
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_guilde` int(10) UNSIGNED NOT NULL,
  `date_adhesion` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categorie`
--

CREATE TABLE `categorie` (
  `id_categorie` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `competence`
--

CREATE TABLE `competence` (
  `id_competence` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `visuel` varchar(255) DEFAULT NULL,
  `pourcentage` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `etape_objectif`
--

CREATE TABLE `etape_objectif` (
  `id_etape_objectif` int(10) UNSIGNED NOT NULL,
  `titre` varchar(255) NOT NULL,
  `est_validee` tinyint(1) NOT NULL DEFAULT 0,
  `date_validation` datetime DEFAULT NULL,
  `id_objectif` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exp_competence`
--

CREATE TABLE `exp_competence` (
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_competence` int(10) UNSIGNED NOT NULL,
  `xp_c` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `guilde`
--

CREATE TABLE `guilde` (
  `id_guilde` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `date_creation` date NOT NULL,
  `id_utilisateur_createur` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `images`
--

CREATE TABLE `images` (
  `id_image` varchar(64) NOT NULL,
  `chemin` varchar(2048) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `objectif`
--

CREATE TABLE `objectif` (
  `id_objectif` int(10) UNSIGNED NOT NULL,
  `titre` varchar(150) NOT NULL,
  `note` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime NOT NULL,
  `date_limite` date DEFAULT NULL,
  `statut` enum('a_venir','en_cours','atteint') NOT NULL DEFAULT 'en_cours',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `id_utilisateur` int(10) UNSIGNED DEFAULT NULL,
  `id_categorie` int(10) UNSIGNED NOT NULL,
  `id_competence` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `programmation`
--

CREATE TABLE `programmation` (
  `id_programmation` int(10) UNSIGNED NOT NULL,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_quete` int(10) UNSIGNED NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'programmee',
  `surprise` tinyint(1) NOT NULL DEFAULT 0
) ;

-- --------------------------------------------------------

--
-- Table structure for table `proposition`
--

CREATE TABLE `proposition` (
  `id_proposition` int(10) UNSIGNED NOT NULL,
  `date_proposition` date NOT NULL,
  `date_limite_vote` date NOT NULL,
  `id_guilde` int(10) UNSIGNED NOT NULL,
  `id_quete` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `publication`
--

CREATE TABLE `publication` (
  `id_publication` int(10) UNSIGNED NOT NULL,
  `type` varchar(50) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `contenu` text NOT NULL,
  `date_publication` date NOT NULL,
  `statut` varchar(30) NOT NULL,
  `sources` text DEFAULT NULL,
  `id_utilisateur` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `publication`
  ADD COLUMN `heure_publication` time DEFAULT NULL AFTER `date_publication`;

-- --------------------------------------------------------

--
-- Table structure for table `quete`
--

CREATE TABLE `quete` (
  `id_quete` int(10) UNSIGNED NOT NULL,
  `titre` varchar(150) NOT NULL,
  `difficulte` varchar(30) NOT NULL,
  `xp` int(10) UNSIGNED NOT NULL,
  `id_categorie` int(10) UNSIGNED NOT NULL,
  `id_competence` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `realiser`
--

CREATE TABLE `realiser` (
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_activite` int(10) UNSIGNED NOT NULL,
  `ressenti` text DEFAULT NULL,
  `date_validation` date DEFAULT NULL,
  `note_preuve` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `signalement`
--

CREATE TABLE `signalement` (
  `id_signalement` int(10) UNSIGNED NOT NULL,
  `motif` varchar(150) NOT NULL,
  `commentaire` text DEFAULT NULL,
  `date_signalement` date NOT NULL,
  `statut` varchar(30) NOT NULL,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_publication` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `totem`
--

CREATE TABLE `totem` (
  `id_totem` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `visuel` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `seuil` int(10) UNSIGNED NOT NULL,
  `id_competence` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `type_act`
--

CREATE TABLE `type_act` (
  `id_type_act` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `unite_mesure` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `pseudo` varchar(50) DEFAULT NULL,
  `mail` varchar(254) NOT NULL,
  `role` enum('admin','user','super_admin') NOT NULL DEFAULT 'user',
  `statut` enum('actif','bloque') NOT NULL DEFAULT 'actif',
  `mot_de_passe_hash` varchar(255) NOT NULL,
  `total_xp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `niveau` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `derniere_prolongation_at` datetime DEFAULT NULL,
  `id_totem` int(10) UNSIGNED DEFAULT NULL,
  `date_obtention_totem` date DEFAULT NULL,
  `img_profil` varchar(100) DEFAULT NULL,
  `id_guilde` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `voter`
--

CREATE TABLE `voter` (
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_proposition` int(10) UNSIGNED NOT NULL,
  `date_vote` date NOT NULL,
  `reponse_vote` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activite_quete`
--
ALTER TABLE `activite_quete`
  ADD PRIMARY KEY (`id_activite`),
  ADD KEY `fk_activite_quete` (`id_quete`),
  ADD KEY `fk_activite_type_act` (`id_type_act`);

--
-- Indexes for table `adherer`
--
ALTER TABLE `adherer`
  ADD PRIMARY KEY (`id_utilisateur`,`id_guilde`),
  ADD KEY `fk_adherer_guilde` (`id_guilde`);

--
-- Indexes for table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`id_categorie`);

--
-- Indexes for table `competence`
--
ALTER TABLE `competence`
  ADD PRIMARY KEY (`id_competence`);

--
-- Indexes for table `etape_objectif`
--
ALTER TABLE `etape_objectif`
  ADD PRIMARY KEY (`id_etape_objectif`),
  ADD KEY `fk_etape_objectif_objectif` (`id_objectif`);

--
-- Indexes for table `exp_competence`
--
ALTER TABLE `exp_competence`
  ADD PRIMARY KEY (`id_utilisateur`,`id_competence`),
  ADD KEY `fk_exp_competence_competence` (`id_competence`);

--
-- Indexes for table `guilde`
--
ALTER TABLE `guilde`
  ADD PRIMARY KEY (`id_guilde`),
  ADD KEY `fk_guilde_createur` (`id_utilisateur_createur`);

--
-- Indexes for table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id_image`);

--
-- Indexes for table `objectif`
--
ALTER TABLE `objectif`
  ADD PRIMARY KEY (`id_objectif`),
  ADD KEY `fk_objectif_utilisateur` (`id_utilisateur`),
  ADD KEY `fk_objectif_categorie` (`id_categorie`),
  ADD KEY `fk_objectif_competence` (`id_competence`);

--
-- Indexes for table `programmation`
--
ALTER TABLE `programmation`
  ADD PRIMARY KEY (`id_programmation`),
  ADD UNIQUE KEY `uq_programmation_utilisateur_quete_debut` (`id_utilisateur`,`id_quete`,`date_debut`),
  ADD KEY `ix_programmation_utilisateur_fin` (`id_utilisateur`,`date_fin`),
  ADD KEY `fk_programmation_quete` (`id_quete`);

--
-- Indexes for table `proposition`
--
ALTER TABLE `proposition`
  ADD PRIMARY KEY (`id_proposition`),
  ADD KEY `fk_proposition_guilde` (`id_guilde`),
  ADD KEY `fk_proposition_quete` (`id_quete`);

--
-- Indexes for table `publication`
--
ALTER TABLE `publication`
  ADD PRIMARY KEY (`id_publication`),
  ADD KEY `fk_publication_utilisateur` (`id_utilisateur`);

--
-- Indexes for table `quete`
--
ALTER TABLE `quete`
  ADD PRIMARY KEY (`id_quete`),
  ADD KEY `fk_quete_categorie` (`id_categorie`),
  ADD KEY `fk_quete_competence` (`id_competence`);

--
-- Indexes for table `realiser`
--
ALTER TABLE `realiser`
  ADD PRIMARY KEY (`id_utilisateur`,`id_activite`),
  ADD KEY `fk_realiser_activite` (`id_activite`);

--
-- Indexes for table `signalement`
--
ALTER TABLE `signalement`
  ADD PRIMARY KEY (`id_signalement`),
  ADD KEY `fk_signalement_utilisateur` (`id_utilisateur`),
  ADD KEY `fk_signalement_publication` (`id_publication`);

--
-- Indexes for table `totem`
--
ALTER TABLE `totem`
  ADD PRIMARY KEY (`id_totem`),
  ADD UNIQUE KEY `uq_totem_competence` (`id_competence`);

--
-- Indexes for table `type_act`
--
ALTER TABLE `type_act`
  ADD PRIMARY KEY (`id_type_act`);

--
-- Indexes for table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `uq_utilisateur_mail` (`mail`),
  ADD UNIQUE KEY `uq_utilisateur_pseudo` (`pseudo`),
  ADD KEY `fk_utilisateur_img_profil` (`img_profil`),
  ADD KEY `fk_utilisateur_guilde` (`id_guilde`),
  ADD KEY `fk_utilisateur_totem` (`id_totem`);

--
-- Indexes for table `voter`
--
ALTER TABLE `voter`
  ADD PRIMARY KEY (`id_utilisateur`,`id_proposition`),
  ADD KEY `fk_voter_proposition` (`id_proposition`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activite_quete`
--
ALTER TABLE `activite_quete`
  MODIFY `id_activite` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categorie`
--
ALTER TABLE `categorie`
  MODIFY `id_categorie` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `competence`
--
ALTER TABLE `competence`
  MODIFY `id_competence` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `etape_objectif`
--
ALTER TABLE `etape_objectif`
  MODIFY `id_etape_objectif` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `guilde`
--
ALTER TABLE `guilde`
  MODIFY `id_guilde` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `objectif`
--
ALTER TABLE `objectif`
  MODIFY `id_objectif` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `programmation`
--
ALTER TABLE `programmation`
  MODIFY `id_programmation` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `proposition`
--
ALTER TABLE `proposition`
  MODIFY `id_proposition` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `publication`
--
ALTER TABLE `publication`
  MODIFY `id_publication` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quete`
--
ALTER TABLE `quete`
  MODIFY `id_quete` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `signalement`
--
ALTER TABLE `signalement`
  MODIFY `id_signalement` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `totem`
--
ALTER TABLE `totem`
  MODIFY `id_totem` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `type_act`
--
ALTER TABLE `type_act`
  MODIFY `id_type_act` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_utilisateur` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activite_quete`
--
ALTER TABLE `activite_quete`
  ADD CONSTRAINT `fk_activite_quete` FOREIGN KEY (`id_quete`) REFERENCES `quete` (`id_quete`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_activite_type_act` FOREIGN KEY (`id_type_act`) REFERENCES `type_act` (`id_type_act`);

--
-- Constraints for table `adherer`
--
ALTER TABLE `adherer`
  ADD CONSTRAINT `fk_adherer_guilde` FOREIGN KEY (`id_guilde`) REFERENCES `guilde` (`id_guilde`),
  ADD CONSTRAINT `fk_adherer_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `etape_objectif`
--
ALTER TABLE `etape_objectif`
  ADD CONSTRAINT `fk_etape_objectif_objectif` FOREIGN KEY (`id_objectif`) REFERENCES `objectif` (`id_objectif`);

--
-- Constraints for table `exp_competence`
--
ALTER TABLE `exp_competence`
  ADD CONSTRAINT `fk_exp_competence_competence` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`),
  ADD CONSTRAINT `fk_exp_competence_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `guilde`
--
ALTER TABLE `guilde`
  ADD CONSTRAINT `fk_guilde_createur` FOREIGN KEY (`id_utilisateur_createur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `objectif`
--
ALTER TABLE `objectif`
  ADD CONSTRAINT `fk_objectif_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`),
  ADD CONSTRAINT `fk_objectif_competence` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`),
  ADD CONSTRAINT `fk_objectif_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `programmation`
--
ALTER TABLE `programmation`
  ADD CONSTRAINT `fk_programmation_quete` FOREIGN KEY (`id_quete`) REFERENCES `quete` (`id_quete`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_programmation_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `proposition`
--
ALTER TABLE `proposition`
  ADD CONSTRAINT `fk_proposition_guilde` FOREIGN KEY (`id_guilde`) REFERENCES `guilde` (`id_guilde`),
  ADD CONSTRAINT `fk_proposition_quete` FOREIGN KEY (`id_quete`) REFERENCES `quete` (`id_quete`) ON DELETE CASCADE;

--
-- Constraints for table `publication`
--
ALTER TABLE `publication`
  ADD CONSTRAINT `fk_publication_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `quete`
--
ALTER TABLE `quete`
  ADD CONSTRAINT `fk_quete_categorie` FOREIGN KEY (`id_categorie`) REFERENCES `categorie` (`id_categorie`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_quete_competence` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`);

--
-- Constraints for table `realiser`
--
ALTER TABLE `realiser`
  ADD CONSTRAINT `fk_realiser_activite` FOREIGN KEY (`id_activite`) REFERENCES `activite_quete` (`id_activite`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_realiser_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `signalement`
--
ALTER TABLE `signalement`
  ADD CONSTRAINT `fk_signalement_publication` FOREIGN KEY (`id_publication`) REFERENCES `publication` (`id_publication`),
  ADD CONSTRAINT `fk_signalement_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

--
-- Constraints for table `totem`
--
ALTER TABLE `totem`
  ADD CONSTRAINT `fk_totem_competence` FOREIGN KEY (`id_competence`) REFERENCES `competence` (`id_competence`);

--
-- Constraints for table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD CONSTRAINT `fk_utilisateur_guilde` FOREIGN KEY (`id_guilde`) REFERENCES `guilde` (`id_guilde`),
  ADD CONSTRAINT `fk_utilisateur_img_profil` FOREIGN KEY (`img_profil`) REFERENCES `images` (`id_image`),
  ADD CONSTRAINT `fk_utilisateur_totem` FOREIGN KEY (`id_totem`) REFERENCES `totem` (`id_totem`);

--
-- Constraints for table `voter`
--
ALTER TABLE `voter`
  ADD CONSTRAINT `fk_voter_proposition` FOREIGN KEY (`id_proposition`) REFERENCES `proposition` (`id_proposition`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_voter_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`);

-- --------------------------------------------------------
-- Dorra : historique des modifications du profil
-- --------------------------------------------------------
CREATE TABLE historique_modifications_profil (
    id_modification INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_utilisateur INT UNSIGNED NOT NULL,
    champ_modifie ENUM('nom', 'prenom', 'mail', 'mot_de_passe', 'img_profil') NOT NULL,
    date_modification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_modification),
    KEY idx_historique_profil_date (date_modification, id_modification),
    CONSTRAINT fk_historique_profil_utilisateur
        FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur (id_utilisateur)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Interactions de la communauté.
CREATE TABLE commentaire (
  id_commentaire INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_publication INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED DEFAULT NULL,
  id_commentaire_parent INT UNSIGNED DEFAULT NULL,
  contenu TEXT NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_suppression DATETIME DEFAULT NULL,
  date_masquage DATETIME DEFAULT NULL,
  PRIMARY KEY (id_commentaire),
  UNIQUE KEY uq_commentaire_publication (id_commentaire, id_publication),
  KEY idx_commentaire_fil (id_publication, id_commentaire_parent, date_creation),
  CONSTRAINT fk_commentaire_publication FOREIGN KEY (id_publication)
    REFERENCES publication (id_publication) ON DELETE CASCADE,
  CONSTRAINT fk_commentaire_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL,
  CONSTRAINT fk_commentaire_parent FOREIGN KEY (id_commentaire_parent, id_publication)
    REFERENCES commentaire (id_commentaire, id_publication) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE publication_like (
  id_publication INT UNSIGNED NOT NULL,
  id_utilisateur INT UNSIGNED NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_publication, id_utilisateur),
  CONSTRAINT fk_publication_like_publication FOREIGN KEY (id_publication)
    REFERENCES publication (id_publication) ON DELETE CASCADE,
  CONSTRAINT fk_publication_like_utilisateur FOREIGN KEY (id_utilisateur)
    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE signalement
  ADD COLUMN id_commentaire INT UNSIGNED DEFAULT NULL,
  ADD CONSTRAINT fk_signalement_commentaire FOREIGN KEY (id_commentaire, id_publication)
    REFERENCES commentaire (id_commentaire, id_publication) ON DELETE CASCADE;

-- Début du bloc « Mise à jour For You »
-- Sur une base qui possède déjà les likes et les commentaires, exécuter uniquement ce bloc une fois.
-- Les likes existants gardent une catégorie d’intérêt NULL car ils n’ont pas crédité de points.
ALTER TABLE publication_like
  ADD COLUMN categorie_interet ENUM('Petite victoire', 'Discussion', 'Conseil') DEFAULT NULL;

ALTER TABLE commentaire
  ADD COLUMN jeton_creation CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  ADD UNIQUE KEY uq_commentaire_creation (id_publication, id_utilisateur, jeton_creation);

CREATE TABLE preference_publication (
  id_preference INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_utilisateur INT UNSIGNED NOT NULL,
  categorie ENUM('Petite victoire', 'Discussion', 'Conseil') NOT NULL,
  score INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_preference),
  UNIQUE KEY uq_preference_publication_utilisateur_categorie (id_utilisateur, categorie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Fin du bloc « Mise à jour For You »


-- ========================================================
-- Mise à niveau d'une ancienne base (ex-mise_a_niveau_base.sql)
-- BASE EXISTANTE : exécuter tout le texte qui suit, depuis ce bloc jusqu'à la ligne « COMMIT; » (non comprise),
-- dans l'onglet SQL de phpMyAdmin. Tout ce qui suit est rejouable : chaque étape vérifie d'abord si elle est
-- déjà faite, rien n'est supprimé et rien n'est ajouté deux fois. Sur une base neuve, ce bloc est sans effet.
-- ========================================================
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

-- ========================================================
-- Rôle super_admin (ex-migration_super_admin.sql)
-- Même remarque : seulement utile pour une base existante sans le rôle super_admin.
-- Aucun compte ne reçoit le rôle super_admin ici : voir la procédure juste en dessous.
-- ========================================================
-- Les valeurs 'admin' et 'user' déjà enregistrées sont conservées telles quelles.

SET @s = IF((SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'utilisateur' AND column_name = 'role'
               AND column_type NOT LIKE '%super_admin%') = 1,
  'ALTER TABLE utilisateur MODIFY role ENUM(''admin'',''user'',''super_admin'') NOT NULL DEFAULT ''user''', 'DO 0');
PREPARE e FROM @s; EXECUTE e; DEALLOCATE PREPARE e;

-- ---------------------------------------------------------------------------
-- Procédure : désigner le premier super-administrateur (décision du responsable du projet)
-- ---------------------------------------------------------------------------
-- Le PREMIER super_admin se désigne uniquement ici, par une personne qui a accès à la base de données.
-- Ensuite, un super_admin peut promouvoir un admin actif en super_admin depuis la page
-- « Gestion des administrateurs » (jamais directement un simple utilisateur).
--
-- 1. Choisir un compte EXISTANT et ACTIF, et noter son adresse e-mail.
-- 2. Remplacer l'adresse ci-dessous, retirer les « -- » devant les deux requêtes, puis les exécuter :
--
-- UPDATE utilisateur SET role = 'super_admin'
--  WHERE mail = 'adresse.du.responsable@exemple.tn' AND statut = 'actif';
-- SELECT id_utilisateur, prenom, nom, mail, role, statut FROM utilisateur WHERE role = 'super_admin';
--
-- 3. Vérifier que la première requête annonce « 1 ligne affectée » et que le SELECT affiche le compte.
--    0 ligne : l'e-mail est faux, ou le compte est bloqué. Rien n'a été modifié.
-- 4. Se déconnecter puis se reconnecter : le lien « Gestion des administrateurs » apparaît
--    dans la barre latérale du back-office.

-- ========================================================
-- Journal des actions d'administration (page « Gestion des administrateurs », icône œil)
-- Une ligne par action faite depuis le back-office : qui, sur quel compte, quoi, quand.
-- Le nom du compte visé est copié : l'action reste lisible même après la suppression du compte.
-- Rejouable : la table n'est créée qu'une fois. Les actions antérieures ne sont pas connues.
-- ========================================================
CREATE TABLE IF NOT EXISTS journal_admin (
    id_journal INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_admin INT UNSIGNED NULL,
    id_cible INT UNSIGNED NULL,
    nom_cible VARCHAR(201) NOT NULL,
    action ENUM('creation', 'promotion_admin', 'promotion_super_admin', 'retrogradation', 'blocage', 'deblocage', 'suppression') NOT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_journal),
    KEY idx_journal_admin (id_admin, date_action),
    CONSTRAINT fk_journal_admin_admin FOREIGN KEY (id_admin) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL,
    CONSTRAINT fk_journal_admin_cible FOREIGN KEY (id_cible) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Intégration (Amine) : guildes, catégories et compétences de base
-- pour le formulaire « Proposer une quête ».
-- Rejouable : chaque ligne n'est ajoutée que si son nom n'existe pas encore.
-- [Intégration] colonne id_utilisateur_maj retirée de l'INSERT competence
-- (supprimée du schéma par Darine). Les compétences ne dépendent plus d'un compte admin :
-- elles sont créées dès l'import, sinon les quêtes de démonstration plus bas échoueraient.
-- --------------------------------------------------------
INSERT INTO categorie (nom, description)
SELECT s.nom, s.description FROM (
    SELECT 'Sport' AS nom, 'Activité physique, seul ou en groupe.' AS description
    UNION ALL SELECT 'Bien-être', 'Respiration, sommeil et gestion du stress.'
    UNION ALL SELECT 'Cuisine', 'Recettes saines et de saison.'
    UNION ALL SELECT 'Découverte', 'Sortir, explorer, apprendre quelque chose de nouveau.'
) s
WHERE NOT EXISTS (SELECT 1 FROM categorie c WHERE c.nom = s.nom);

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT s.nom, s.description, s.visuel, NULL FROM (
    SELECT 'Endurance' AS nom, 'Tenir un effort dans la durée.' AS description, 'endurance.jpg' AS visuel
    UNION ALL SELECT 'Focus', 'Concentration et calme.', 'focus.jpg'
    UNION ALL SELECT 'Force', 'Renforcement musculaire.', 'force.jpg'
    UNION ALL SELECT 'Mobilité', 'Souplesse et étirements.', 'mobilite.jpg'
    UNION ALL SELECT 'Nutrition', 'Bien manger, simplement.', 'nutrition.jpg'
) s
WHERE NOT EXISTS (SELECT 1 FROM competence c WHERE c.nom = s.nom);

-- --------------------------------------------------------
-- Intégration (Mohamed) : module Objectifs, données de départ idempotentes
-- [Intégration] colonne id_utilisateur_maj retirée des INSERT competence
-- (supprimée du schéma par Darine) ; le reste est inchangé.
-- --------------------------------------------------------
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

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Force', 'Renforcement musculaire', 'force.jpg', 30.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Force');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Endurance', 'Marche, cardio', 'endurance.jpg', 30.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Endurance');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Mobilité', 'Étirements, souplesse', 'mobilite.jpg', 10.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Mobilité');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Focus', 'Respiration, sérénité', 'focus.jpg', 20.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Focus');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Nutrition', 'Recettes locales, hydratation', 'nutrition.jpg', 10.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Nutrition');


-- --------------------------------------------------------
-- Darine : Rituels d'éveil des totems (module 3, métier avancé).
-- Tables créées avec le reste de la base (plus de fichier rituels.sql séparé).
--
-- rituel           : l'épreuve webcam à réussir pour éveiller un totem (une par totem) :
--                    exercice + objectif (répétitions ou secondes), vérifié par MoveNet dans le navigateur.
-- tentative_rituel : chaque essai d'un membre : réussi ou échoué, avec son score (0 à 100).
--                    La vidéo n'est jamais envoyée : seul le résultat est gardé.

CREATE TABLE IF NOT EXISTS `rituel` (
  `id_rituel` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_totem` int(10) UNSIGNED NOT NULL,
  `consigne` varchar(255) NOT NULL,
  `exercice` varchar(30) NOT NULL,
  `objectif` smallint(5) UNSIGNED NOT NULL,
  PRIMARY KEY (`id_rituel`),
  UNIQUE KEY `uq_rituel_totem` (`id_totem`),
  CONSTRAINT `fk_rituel_totem` FOREIGN KEY (`id_totem`) REFERENCES `totem` (`id_totem`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tentative_rituel` (
  `id_tentative` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `id_rituel` int(10) UNSIGNED NOT NULL,
  `date_tentative` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('reussie','echouee') NOT NULL,
  `score` tinyint(3) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id_tentative`),
  KEY `fk_tentative_utilisateur` (`id_utilisateur`),
  KEY `fk_tentative_rituel` (`id_rituel`),
  CONSTRAINT `fk_tentative_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE,
  CONSTRAINT `fk_tentative_rituel` FOREIGN KEY (`id_rituel`) REFERENCES `rituel` (`id_rituel`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Eya : Smart Journal. Bilans hebdomadaires générés chaque lundi
-- (créée aussi automatiquement par Controllers/smartJournalC.php si elle manque).
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `bilan_hebdo` (
  `id_bilan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(10) UNSIGNED NOT NULL,
  `semaine_debut` date NOT NULL,
  `donnees` text NOT NULL,
  `conseil` text NOT NULL,
  `source_conseil` varchar(10) NOT NULL DEFAULT 'local',
  `date_generation` datetime NOT NULL,
  PRIMARY KEY (`id_bilan`),
  UNIQUE KEY `uk_bilan_semaine` (`id_utilisateur`, `semaine_debut`),
  CONSTRAINT `fk_bilan_utilisateur` FOREIGN KEY (`id_utilisateur`)
    REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- Guildes : métiers avancés (ex-guilde_metiers.sql)
-- Rejouable : une étape déjà faite est sautée.
-- ========================================================
-- Guildes : base des métiers avancés (niveaux, recommandation, classement, candidature, inactivité, événements).
-- 4 nouvelles tables ; colonnes ajoutées à guilde, adherer et utilisateur (toutes facultatives ou avec une valeur
-- par défaut : les requêtes des autres modules ne changent pas). Les listes sont en JSON (colonnes TEXT).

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

-- ========================================================
-- Quêtes et activités « bien-être » (ex-quetes_bien_etre.sql)
-- Rejouable : rien n'est ajouté deux fois. Document Word, 47 quêtes.
-- ========================================================
-- ========================================================
-- Données indispensables au fonctionnement du site
-- (types d'activité, avatars, totems et rituels, compte administrateur)
-- ========================================================
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité collective', 'Personnes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité collective' AND unite_mesure = 'Personnes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Mètres' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Mètres');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'km' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'km');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Activité physique', 'Étages' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Activité physique' AND unite_mesure = 'Étages');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Entrées' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Entrées');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Objectifs' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Objectifs');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Pages' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Pages');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Bien-être mental', 'Éléments' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Bien-être mental' AND unite_mesure = 'Éléments');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Course à pied', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Course à pied' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Course à pied', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Course à pied' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Course à pied', 'km' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Course à pied' AND unite_mesure = 'km');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Cuisine saine', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Cuisine saine' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Cuisine saine', 'Pièces' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Cuisine saine' AND unite_mesure = 'Pièces');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Gratitude', 'Entrées' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Gratitude' AND unite_mesure = 'Entrées');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Habitudes santé', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Habitudes santé' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Habitudes santé', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Habitudes santé' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Hydratation', 'Litres' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Hydratation' AND unite_mesure = 'Litres');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Hydratation', 'Millilitres' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Hydratation' AND unite_mesure = 'Millilitres');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Hydratation', 'Verres' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Hydratation' AND unite_mesure = 'Verres');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Hygiène du sommeil', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Hygiène du sommeil' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Hygiène du sommeil', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Hygiène du sommeil' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Lecture', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Lecture' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Lecture', 'Pages' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Lecture' AND unite_mesure = 'Pages');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Marche', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Marche' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Marche', 'Pas' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Marche' AND unite_mesure = 'Pas');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Marche', 'km' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Marche' AND unite_mesure = 'km');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité', 'Pas' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité' AND unite_mesure = 'Pas');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité et étirements', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité et étirements' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité et étirements', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité et étirements' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Mobilité et étirements', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Mobilité et étirements' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Musculation', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Musculation' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Musculation', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Musculation' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Méditation', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Méditation' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition', 'Grammes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition' AND unite_mesure = 'Grammes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition', 'Pièces' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition' AND unite_mesure = 'Pièces');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition', 'Portions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition' AND unite_mesure = 'Portions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition', 'Repas' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition' AND unite_mesure = 'Repas');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition saine', 'Millilitres' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition saine' AND unite_mesure = 'Millilitres');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Nutrition saine', 'Portions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Nutrition saine' AND unite_mesure = 'Portions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Grammes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Grammes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Pièces' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Pièces');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Portions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Portions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Repas' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Repas');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Préparation alimentaire', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Préparation alimentaire' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Relaxation', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Relaxation' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Relaxation', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Relaxation' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Relaxation', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Relaxation' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Respiration', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Respiration' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Sommeil', 'Heures' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Sommeil' AND unite_mesure = 'Heures');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Sommeil et repos', 'Actions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Sommeil et repos' AND unite_mesure = 'Actions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Sport collectif', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Sport collectif' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Vélo', 'km' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Vélo' AND unite_mesure = 'km');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Yoga', 'Répétitions' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Yoga' AND unite_mesure = 'Répétitions');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Yoga', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Yoga' AND unite_mesure = 'Secondes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Échauffement', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Échauffement' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Étirements', 'Minutes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Étirements' AND unite_mesure = 'Minutes');
INSERT INTO type_act (nom, unite_mesure) SELECT 'Étirements', 'Secondes' WHERE NOT EXISTS (SELECT 1 FROM type_act WHERE nom = 'Étirements' AND unite_mesure = 'Secondes');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('renard', '../../img/avatars/renard.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('chat', '../../img/avatars/chat.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('grenouille', '../../img/avatars/grenouille.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('hibou', '../../img/avatars/hibou.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('lapin', '../../img/avatars/lapin.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('loutre', '../../img/avatars/loutre.png');
INSERT IGNORE INTO images (id_image, chemin) VALUES ('panda', '../../img/avatars/panda.png');
INSERT INTO utilisateur (nom, prenom, pseudo, mail, role, statut, mot_de_passe_hash, img_profil, guilde_langue, guilde_interets, guilde_premiere_visite, guilde_derniere_visite)
SELECT 'Mejri', 'Sarra', 'demo_admin', 'demo_admin@demo.yallaquest.test', 'admin', 'actif', '$2y$10$bjkQuL5kvkdqpj/bLcCXhuO9Zje/o14e7r6uJglPrhg3VWW2aQ5Vm', 'chat', NULL, NULL, NOW() - INTERVAL 70 DAY, NOW() - INTERVAL 1 DAY
WHERE NOT EXISTS (SELECT 1 FROM utilisateur WHERE mail = 'demo_admin@demo.yallaquest.test' OR pseudo = 'demo_admin');
INSERT INTO totem (nom, visuel, description, seuil, id_competence) SELECT 'L’Ours barde', 'bear_the_bard.glb', 'Totem de la compétence Force.', 150, (SELECT id_competence FROM competence WHERE nom = 'Force' ORDER BY id_competence LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Force' ORDER BY id_competence LIMIT 1));
INSERT INTO totem (nom, visuel, description, seuil, id_competence) SELECT 'Le Chat chasseur', 'cat_the_hunter.glb', 'Totem de la compétence Endurance.', 250, (SELECT id_competence FROM competence WHERE nom = 'Endurance' ORDER BY id_competence LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Endurance' ORDER BY id_competence LIMIT 1));
INSERT INTO totem (nom, visuel, description, seuil, id_competence) SELECT 'La Grenouille sage', 'frog_the_sage.glb', 'Totem de la compétence Focus.', 100, (SELECT id_competence FROM competence WHERE nom = 'Focus' ORDER BY id_competence LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Focus' ORDER BY id_competence LIMIT 1));
INSERT INTO totem (nom, visuel, description, seuil, id_competence) SELECT 'Le Manchot nomade', 'penguin_the_nomad.glb', 'Totem de la compétence Mobilité.', 200, (SELECT id_competence FROM competence WHERE nom = 'Mobilité' ORDER BY id_competence LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Mobilité' ORDER BY id_competence LIMIT 1));
INSERT INTO totem (nom, visuel, description, seuil, id_competence) SELECT 'Le Rat rusé', 'rat_the_rogue.glb', 'Totem de la compétence Nutrition.', 300, (SELECT id_competence FROM competence WHERE nom = 'Nutrition' ORDER BY id_competence LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Nutrition' ORDER BY id_competence LIMIT 1));
INSERT IGNORE INTO rituel (id_totem, consigne, exercice, objectif) SELECT id_totem, 'Fais 20 squats complets face à la caméra pour éveiller l’Ours barde.', 'squats', 20 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Force' ORDER BY id_competence LIMIT 1);
INSERT IGNORE INTO rituel (id_totem, consigne, exercice, objectif) SELECT id_totem, 'Enchaîne 30 jumping jacks pour réveiller le Chat chasseur.', 'jumping_jacks', 30 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Endurance' ORDER BY id_competence LIMIT 1);
INSERT IGNORE INTO rituel (id_totem, consigne, exercice, objectif) SELECT id_totem, 'Tiens la posture en T pendant 30 secondes, calme comme la Grenouille sage.', 'posture_t', 30 FROM totem WHERE id_competence = (SELECT id_competence FROM competence WHERE nom = 'Focus' ORDER BY id_competence LIMIT 1);
COMMIT;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
