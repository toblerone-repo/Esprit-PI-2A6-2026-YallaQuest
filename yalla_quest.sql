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

--
-- Avatars proposés (Views/img/avatars) : choisis à l'inscription ou dans « Modifier le profil ».
-- Le chemin part d'une page de Views/front-office/pages ou Views/back-office/pages.
--

INSERT INTO `images` (`id_image`, `chemin`) VALUES
('belier', '../../img/avatars/belier.jpg'),
('chat', '../../img/avatars/chat.jpg'),
('grenouille', '../../img/avatars/grenouille.jpg'),
('herisson', '../../img/avatars/herisson.jpg'),
('heron', '../../img/avatars/heron.jpg'),
('hibou', '../../img/avatars/hibou.jpg'),
('lapin', '../../img/avatars/lapin.jpg'),
('ours', '../../img/avatars/ours.jpg'),
('renard', '../../img/avatars/renard.jpg'),
('souris', '../../img/avatars/souris.jpg');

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
  `histoire` text DEFAULT NULL,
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
  `totp_secret` text DEFAULT NULL,
  `totp_last_step` bigint DEFAULT NULL,
  `face_id` varchar(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `total_xp` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `niveau` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `derniere_prolongation_at` datetime DEFAULT NULL,
  `id_totem` int(10) UNSIGNED DEFAULT NULL,
  `date_obtention_totem` date DEFAULT NULL,
  `img_profil` varchar(100) DEFAULT NULL,
  `id_guilde` int(10) UNSIGNED DEFAULT NULL,
  `totp_secret` text DEFAULT NULL,
  `totp_last_step` bigint DEFAULT NULL,
  `face_id` varchar(191) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL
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
  ADD UNIQUE KEY `uq_utilisateur_face_id` (`face_id`),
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

-- --------------------------------------------------------
-- Intégration (Amine) : guildes, catégories et compétences de base
-- pour le formulaire « Proposer une quête ».
-- Rejouable : chaque ligne n'est ajoutée que si son nom n'existe pas encore.
-- [Intégration] colonne id_utilisateur_maj retirée de l'INSERT competence
-- (supprimée du schéma par Darine) ; le reste est inchangé.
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
JOIN (SELECT MIN(id_utilisateur) AS id_admin FROM utilisateur WHERE role = 'admin') a ON a.id_admin IS NOT NULL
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
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Force')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Endurance', 'Marche, cardio', 'endurance.jpg', 30.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Endurance')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Mobilité', 'Étirements, souplesse', 'mobilite.jpg', 10.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Mobilité')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Focus', 'Respiration, sérénité', 'focus.jpg', 20.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Focus')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');

INSERT INTO competence (nom, description, visuel, pourcentage)
SELECT 'Nutrition', 'Recettes locales, hydratation', 'nutrition.jpg', 10.00
WHERE NOT EXISTS (SELECT 1 FROM competence WHERE nom = 'Nutrition')
  AND EXISTS (SELECT 1 FROM utilisateur WHERE role = 'admin');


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

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
