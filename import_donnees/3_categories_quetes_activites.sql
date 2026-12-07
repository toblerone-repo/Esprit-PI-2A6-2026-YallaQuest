-- YallaQuest | Import ADDITIF sans IDs fixes (MariaDB 10.4 / MySQL compatible)
-- Source : export phpMyAdmin du 04/12/2026 (15 catégories, 100 quêtes, 456 activités).
-- Aucune suppression, aucun TRUNCATE, aucun changement de structure des tables métiers.
-- Les colonnes AUTO_INCREMENT id_categorie, id_quete, id_activite ne sont pas fournies
-- aux tables de destination. Les anciens numéros sont utilisés UNIQUEMENT comme
-- repères dans des tables TEMPORAIRES pour reconstituer les relations.
-- Les catégories et les types d'activité manquants sont ajoutés, sans modifier les existants.
-- Les quêtes déjà équivalentes sont conservées (même titre, difficulté, XP, catégorie,
-- compétence). Les activités déjà équivalentes sont conservées.
-- Prérequis : tables existantes categorie, quete, activite_quete, competence, type_act;
-- les 5 compétences Nutrition, Endurance, Mobilité, Focus, Force doivent exister.
-- Faire une sauvegarde avant le premier import. Exécuter le fichier ENTIER en une fois.
-- Le script utilise temporairement une PROCEDURE pour contrôler les correspondances
-- et ANNULER LA TRANSACTION en cas d'erreur. Elle est supprimée à la fin.

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS `_yq_src_categorie`;
DROP TEMPORARY TABLE IF EXISTS `_yq_src_quete`;
DROP TEMPORARY TABLE IF EXISTS `_yq_src_activite`;
DROP TEMPORARY TABLE IF EXISTS `_yq_src_type`;
DROP TEMPORARY TABLE IF EXISTS `_yq_src_competence`;
DROP TEMPORARY TABLE IF EXISTS `_yq_map_categorie`;
DROP TEMPORARY TABLE IF EXISTS `_yq_map_competence`;
DROP TEMPORARY TABLE IF EXISTS `_yq_map_type`;
DROP TEMPORARY TABLE IF EXISTS `_yq_map_quete`;

-- 1) Tables temporaires de correspondance : IDs de l'export, NON insérés dans les vraies tables.
CREATE TEMPORARY TABLE `_yq_src_categorie` (
    `id_source` INT UNSIGNED NOT NULL PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `description` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE `_yq_src_quete` (
    `id_source` INT UNSIGNED NOT NULL PRIMARY KEY,
    `titre` VARCHAR(150) NOT NULL,
    `difficulte` VARCHAR(30) NOT NULL,
    `xp` INT UNSIGNED NOT NULL,
    `id_categorie_source` INT UNSIGNED NOT NULL,
    `id_competence_source` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE `_yq_src_activite` (
    `id_source` INT UNSIGNED NOT NULL PRIMARY KEY,
    `nom` VARCHAR(150) NOT NULL,
    `quantite` DECIMAL(10,2) NOT NULL,
    `description` TEXT NULL,
    `id_quete_source` INT UNSIGNED NOT NULL,
    `id_type_source` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE `_yq_src_type` (
    `id_source` INT UNSIGNED NOT NULL PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `unite_mesure` VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TEMPORARY TABLE `_yq_src_competence` (
    `id_source` INT UNSIGNED NOT NULL PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `_yq_src_categorie` (`id_source`,`nom`,`description`) VALUES
(1, 'Recette', 'Quêtes liées à la préparation de recettes et de repas sains.'),
(2, 'Marche', 'Quêtes encourageant la marche et l’activité physique quotidienne.'),
(3, 'Étirements', 'Quêtes visant à améliorer la souplesse et la mobilité grâce aux étirements.'),
(4, 'Exercice de respiration', 'Quêtes favorisant la relaxation et la concentration à travers des exercices de respiration.'),
(5, 'Renforcement musculaire', 'Quêtes destinées à développer la force et à renforcer les muscles.'),
(6, 'Yoga', 'Quêtes associant mouvements doux, souplesse, équilibre et relaxation.'),
(7, 'Pause sans écran', 'Quêtes encourageant la déconnexion numérique et le bien-être mental.'),
(8, 'Autre', 'Autre'),
(11, 'Sommeil et récupération', 'Quêtes favorisant le repos, la détente, la récupération physique et une routine de sommeil adaptée.'),
(12, 'Plein air', 'Quêtes de mouvement et de bien-être pratiquées dehors, sur des parcours accessibles ou en milieu naturel.'),
(13, 'Méditation', 'Quêtes d’attention consciente, de visualisation, de respiration méditative et de relaxation mentale.'),
(14, 'Organisation personnelle', 'Quêtes de planification, de concentration, de gestion du temps et d’organisation d’habitudes positives.'),
(15, 'Danse', 'Quêtes de mouvements rythmés, de coordination, de chorégraphie et d’activité physique en musique.'),
(16, 'Sports collectifs', 'Quêtes d’activité physique à deux ou en groupe, fondées sur la coopération et la participation.'),
(17, 'Habitudes alimentaires', 'Quêtes de choix alimentaires, d’hydratation et de régularité des repas au quotidien.');

INSERT INTO `_yq_src_quete` (`id_source`,`titre`,`difficulte`,`xp`,`id_categorie_source`,`id_competence_source`) VALUES
(1, 'Préparer une salade saine 🥗', 'Facile', 10, 1, 1),
(2, 'Relever le défi sportif quotidien', 'Difficile', 50, 5, 5),
(3, 'Adopter une bonne hydratation 💧', 'Facile', 10, 1, 1),
(4, 'Prendre soin de son bien-être mental 🧘', 'Moyenne', 25, 4, 4),
(5, 'Préparer un petit-déjeuner équilibré 🍳', 'Facile', 10, 1, 1),
(6, 'Améliorer son sommeil 🌙', 'Moyenne', 25, 7, 4),
(7, 'Une journée sans sédentarité 🚶', 'Moyenne', 25, 2, 2),
(8, 'Organiser une séance de sport en groupe 🏋️', 'Difficile', 50, 2, 2),
(9, 'Préparer un repas équilibré', 'Moyenne', 25, 1, 1),
(10, 'Faire une séance de marche', 'Facile', 10, 2, 2),
(11, 'Faire une séance de renforcement musculaire', 'Difficile', 50, 5, 5),
(12, 'Préparer une boisson saine', 'Facile', 10, 1, 1),
(13, 'Réduire le temps passé devant les écrans', 'Moyenne', 25, 7, 4),
(14, 'Faire une pause active pendant les études', 'Facile', 10, 3, 3),
(15, 'Réaliser une séance de vélo', 'Difficile', 50, 2, 2),
(16, 'Prendre soin de son dos', 'Facile', 10, 3, 3),
(17, 'Préparer une salade de fruits', 'Facile', 10, 1, 1),
(18, 'Faire une routine de relaxation', 'Facile', 10, 4, 4),
(19, 'Améliorer son équilibre alimentaire', 'Moyenne', 25, 1, 1),
(20, 'Organiser une journée bien-être', 'Moyenne', 25, 7, 4),
(21, 'Faire une séance de natation', 'Difficile', 50, 2, 2),
(22, 'Créer une routine matinale saine', 'Facile', 10, 4, 4),
(23, 'Composer un goûter équilibré', 'Facile', 10, 1, 1),
(24, 'Faire une séance de yoga doux', 'Moyenne', 25, 6, 3),
(25, 'Explorer un parcours de marche en nature', 'Moyenne', 25, 2, 2),
(26, 'Pratiquer la course en intervalles adaptée', 'Difficile', 50, 2, 2),
(27, 'Préparer un dîner riche en légumes', 'Moyenne', 25, 1, 1),
(28, 'Améliorer sa posture au quotidien', 'Facile', 10, 3, 3),
(29, 'Organiser une pause numérique en soirée', 'Facile', 10, 7, 4),
(30, 'Développer sa concentration avec la lecture', 'Moyenne', 25, 7, 4),
(31, 'Découvrir des exercices d’équilibre', 'Moyenne', 25, 3, 3),
(32, 'Faire une séance de danse active', 'Moyenne', 25, 2, 2),
(33, 'Préparer un smoothie sans sucre ajouté', 'Facile', 10, 1, 1),
(34, 'Faire une séance de mobilité des hanches', 'Moyenne', 25, 3, 3),
(35, 'Construire une routine de respiration consciente', 'Facile', 10, 4, 4),
(36, 'Faire un circuit de renforcement du haut du corps', 'Difficile', 50, 5, 5),
(37, 'Planifier des repas équilibrés pour la semaine', 'Moyenne', 25, 1, 1),
(38, 'Faire une randonnée accessible', 'Difficile', 50, 2, 2),
(39, 'Prendre soin de ses poignets et de ses mains', 'Facile', 10, 3, 3),
(40, 'Préparer un déjeuner à emporter équilibré', 'Moyenne', 25, 1, 1),
(41, 'Organiser une séance de récupération après l’effort', 'Facile', 10, 3, 3),
(42, 'Renforcer les jambes en douceur', 'Moyenne', 25, 5, 5),
(43, 'Gérer son stress avant un examen', 'Moyenne', 25, 4, 4),
(44, 'Faire une routine d’activité physique à la maison', 'Difficile', 50, 5, 5),
(45, 'S’hydrater pendant une sortie active', 'Facile', 10, 1, 1),
(46, 'Préparer une collation après le sport', 'Facile', 10, 1, 1),
(47, 'Éveiller les muscles en douceur sans matériel', 'Facile', 10, 5, 5),
(48, 'Composer un bol d’avoine aux fruits', 'Facile', 10, 1, 1),
(49, 'Préparer une assiette de crudités colorées', 'Facile', 10, 1, 1),
(50, 'Préparer une eau aromatisée maison', 'Facile', 10, 17, 1),
(51, 'Composer une collation riche en fibres', 'Facile', 10, 17, 1),
(52, 'Équilibrer une pause hydratation', 'Facile', 10, 17, 1),
(53, 'Préparer des collations pour trois jours', 'Moyenne', 25, 17, 1),
(54, 'Cuisiner un repas végétarien protéiné', 'Moyenne', 25, 1, 1),
(55, 'Préparer un potage de légumes de saison', 'Moyenne', 25, 1, 1),
(56, 'Améliorer un petit-déjeuner habituel', 'Moyenne', 25, 17, 1),
(57, 'Construire une assiette équilibrée maison', 'Moyenne', 25, 1, 1),
(58, 'Préparer un dîner léger et varié', 'Moyenne', 25, 1, 1),
(59, 'Cuisiner deux déjeuners à l’avance', 'Difficile', 50, 14, 1),
(60, 'Réaliser un menu complet fait maison', 'Difficile', 50, 1, 1),
(61, 'Organiser une journée de repas réguliers', 'Difficile', 50, 17, 1),
(62, 'Préparer trois repas avec des ingrédients communs', 'Difficile', 50, 1, 1),
(63, 'Marcher à allure régulière pendant quinze minutes', 'Facile', 10, 2, 2),
(64, 'S’accorder une marche de récupération douce', 'Facile', 10, 11, 2),
(65, 'Intégrer des escaliers à une promenade', 'Facile', 10, 2, 2),
(66, 'Atteindre un objectif de pas modéré', 'Facile', 10, 2, 2),
(67, 'Alterner marche rapide et marche lente', 'Moyenne', 25, 2, 2),
(68, 'Découvrir une chorégraphie cardio accessible', 'Moyenne', 25, 15, 2),
(69, 'Parcourir un itinéraire à vélo en plein air', 'Moyenne', 25, 12, 2),
(70, 'Bouger au rythme de la musique pendant vingt minutes', 'Moyenne', 25, 15, 2),
(71, 'Explorer un sentier avec un dénivelé doux', 'Moyenne', 25, 12, 2),
(72, 'Réaliser une longue sortie nature avec pauses', 'Difficile', 50, 12, 2),
(73, 'Courir par intervalles sur un parcours extérieur', 'Difficile', 50, 12, 2),
(74, 'Organiser un relais d’endurance en petit groupe', 'Difficile', 50, 16, 2),
(75, 'Mobiliser les chevilles au réveil', 'Facile', 10, 3, 3),
(76, 'Détendre la nuque après les écrans', 'Facile', 10, 3, 3),
(77, 'Dérouiller les épaules en douceur', 'Facile', 10, 3, 3),
(78, 'Enchaîner des étirements du bas du corps', 'Moyenne', 25, 3, 3),
(79, 'Faire une routine de souplesse du dos', 'Moyenne', 25, 3, 3),
(80, 'Mobiliser les hanches en mouvements circulaires', 'Moyenne', 25, 3, 3),
(81, 'Pratiquer un yoga axé sur l’équilibre', 'Moyenne', 25, 6, 3),
(82, 'Réaliser un enchaînement fluide de yoga', 'Difficile', 50, 6, 3),
(83, 'Construire une routine complète de mobilité', 'Difficile', 50, 3, 3),
(84, 'Réaliser une routine de mobilité dansée', 'Difficile', 50, 15, 3),
(85, 'Faire cinq minutes de respiration calme', 'Facile', 10, 4, 4),
(86, 'Écrire un journal de détente avant le coucher', 'Facile', 10, 11, 4),
(87, 'Préparer un espace de travail sans distractions', 'Facile', 10, 14, 4),
(88, 'Lire avec attention pendant vingt minutes', 'Moyenne', 25, 7, 4),
(89, 'Construire une séance de travail concentré', 'Moyenne', 25, 14, 4),
(90, 'Pratiquer une visualisation positive', 'Moyenne', 25, 13, 4),
(91, 'Planifier une matinée sans notifications', 'Difficile', 50, 14, 4),
(92, 'Pratiquer une méditation prolongée', 'Difficile', 50, 13, 4),
(93, 'Découvrir le renforcement musculaire en binôme', 'Facile', 10, 16, 5),
(94, 'Faire un circuit jambes sans matériel', 'Moyenne', 25, 5, 5),
(95, 'Renforcer le haut du corps avec appui', 'Moyenne', 25, 5, 5),
(96, 'Réaliser un circuit complet au poids du corps', 'Difficile', 50, 5, 5),
(97, 'Composer une séance de renforcement progressive', 'Difficile', 50, 5, 5),
(98, 'Renforcer les bras avec des mouvements doux', 'Facile', 10, 5, 5),
(99, 'Assouplir les chevilles et les mollets', 'Facile', 10, 3, 3),
(100, 'Réaliser deux blocs de concentration sans distraction', 'Difficile', 50, 14, 4);

INSERT INTO `_yq_src_activite` (`id_source`,`nom`,`quantite`,`description`,`id_quete_source`,`id_type_source`) VALUES
(1, 'Laver la laitue', 1.00, 'Nettoyer soigneusement les aliments ou le matériel avant de poursuivre.', 1, 1),
(2, 'Couper les tomates', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 1, 1),
(3, 'Couper le concombre', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 1, 1),
(4, 'Râper les carottes', 100.00, 'Râper l’aliment pour obtenir de petits morceaux.', 1, 2),
(5, 'Ajouter l\'huile d\'olive', 15.00, 'Ajouter la quantité prévue à la préparation ou à la consommation.', 1, 3),
(6, 'Mélanger les ingrédients', 10.00, 'Mélanger doucement jusqu’à obtenir une préparation homogène.', 1, 4),
(7, 'Faire des échauffements', 10.00, 'Préparer progressivement le corps à l’effort avec des mouvements légers.', 2, 5),
(8, 'Faire des squats', 10.00, 'Réaliser le mouvement en contrôlant la posture et le rythme.', 2, 6),
(9, 'Faire des pompes', 10.00, 'Effectuer des répétitions adaptées à son niveau, en gardant le corps aligné.', 2, 6),
(10, 'Courir', 2.00, 'Courir à une allure adaptée à sa condition physique.', 2, 7),
(11, 'Faire des étirements', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 2, 8),
(12, 'Boire un verre d\'eau au réveil', 1.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 3, 9),
(13, 'Boire de l\'eau après le petit-déjeuner', 1.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 3, 9),
(14, 'Boire de l\'eau après le déjeuner', 1.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 3, 9),
(15, 'Boire de l\'eau après le sport', 1.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 3, 9),
(16, 'Suivre sa consommation quotidienne', 1.50, 'Noter la quantité d’eau consommée au cours de la journée.', 3, 10),
(17, 'Faire des exercices de respiration', 10.00, 'Inspirer et expirer lentement pour retrouver un rythme calme.', 4, 11),
(18, 'Méditer', 10.00, 'Se concentrer sur la respiration et laisser passer les pensées sans jugement.', 4, 12),
(19, 'Écrire trois choses positives', 3.00, 'Écrire trois éléments positifs de la journée ou de sa vie.', 4, 13),
(20, 'Lire un livre', 5.00, 'Lire quelques pages dans un environnement calme.', 4, 14),
(21, 'Faire une séance de relaxation', 10.00, 'Prendre un moment calme pour relâcher les tensions.', 4, 15),
(22, 'Laver les fruits', 1.00, 'Nettoyer soigneusement les aliments ou le matériel avant de poursuivre.', 5, 1),
(23, 'Couper une banane', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 5, 1),
(24, 'Préparer des œufs', 1.00, 'Préparer les œufs selon la méthode choisie.', 5, 16),
(25, 'Préparer une tartine complète', 1.00, 'Préparer une tartine à base de pain complet.', 5, 17),
(26, 'Ajouter un yaourt nature', 1.00, 'Ajouter une portion de yaourt nature au petit-déjeuner.', 5, 17),
(27, 'Éteindre les écrans avant de dormir', 10.00, 'S’éloigner des écrans pendant la durée prévue.', 6, 18),
(28, 'Préparer sa chambre', 1.00, 'Préparer un environnement confortable et propice au sommeil.', 6, 19),
(29, 'Faire une séance de relaxation', 10.00, 'Prendre un moment calme pour relâcher les tensions.', 6, 15),
(30, 'Se coucher à l\'heure prévue', 1.00, 'Respecter l’horaire ou l’habitude prévue pour favoriser le repos.', 6, 20),
(31, 'Respecter son temps de sommeil', 8.00, 'Respecter l’horaire ou l’habitude prévue pour favoriser le repos.', 6, 20),
(32, 'Marcher le matin', 1000.00, 'Marcher à une allure confortable pendant la durée prévue.', 7, 21),
(33, 'Prendre les escaliers', 2.00, 'Privilégier les escaliers lorsque cela est possible et adapté.', 7, 22),
(34, 'Faire une pause active', 10.00, 'Interrompre la position assise par quelques mouvements.', 7, 23),
(35, 'Faire une promenade', 10.00, 'Marcher à une allure confortable pendant la durée prévue.', 7, 24),
(36, 'Faire du vélo', 2.00, 'Effectuer l’activité à vélo en adaptant l’intensité à son niveau.', 7, 25),
(37, 'Réunir les participants', 3.00, 'Rassembler les personnes prévues et vérifier qu’elles sont prêtes.', 8, 26),
(38, 'Faire un échauffement collectif', 10.00, 'Préparer progressivement le corps à l’effort avec des mouvements légers.', 8, 5),
(39, 'Réaliser des exercices de groupe', 10.00, 'Réaliser l’exercice ensemble en respectant le rythme de chacun.', 8, 27),
(40, 'Faire une course collective', 2.00, 'Courir à une allure adaptée à sa condition physique.', 8, 7),
(41, 'Terminer par des étirements', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 8, 8),
(42, 'Laver les légumes', 1.00, 'Nettoyer soigneusement les aliments ou le matériel avant de poursuivre.', 9, 1),
(43, 'Couper les légumes', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 9, 1),
(44, 'Cuire une portion de riz complet', 100.00, 'Préparer la portion de riz complet prévue pour le repas.', 9, 28),
(45, 'Préparer une source de protéines', 1.00, 'Préparer une portion de l’aliment source de protéines choisi.', 9, 29),
(46, 'Servir le repas', 1.00, 'Répartir la préparation en portions et la présenter pour le repas.', 9, 30),
(47, 'S’échauffer en marchant lentement', 10.00, 'Préparer progressivement le corps à l’effort avec des mouvements légers.', 10, 31),
(48, 'Marcher à rythme modéré', 10.00, 'Marcher à une allure confortable pendant la durée prévue.', 10, 31),
(49, 'Marcher à rythme soutenu', 10.00, 'Marcher à une allure confortable pendant la durée prévue.', 10, 31),
(50, 'Faire quelques étirements', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 10, 32),
(51, 'faire des squats', 10.00, 'Réaliser le mouvement en contrôlant la posture et le rythme.', 11, 33),
(52, 'Faire des fentes', 10.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 11, 33),
(53, 'Faire des pompes adaptées à son niveau', 10.00, 'Effectuer des répétitions adaptées à son niveau, en gardant le corps aligné.', 11, 33),
(54, 'Maintenir la planche', 30.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 11, 34),
(55, 'S’étirer après la séance', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 11, 32),
(56, 'Laver les fruits', 1.00, 'Nettoyer soigneusement les aliments ou le matériel avant de poursuivre.', 12, 1),
(57, 'Couper les fruits', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 12, 1),
(58, 'Ajouter de l’eau', 250.00, 'Ajouter la quantité prévue à la préparation ou à la consommation.', 12, 35),
(59, 'Mixer les ingrédients', 30.00, 'Assembler les ingrédients et préparer la boisson jusqu’à la consistance souhaitée.', 12, 36),
(60, 'Servir la boisson', 1.00, 'Répartir la préparation en portions et la présenter pour le repas.', 12, 29),
(61, 'Faire une pause sans téléphone', 10.00, 'S’éloigner des écrans pendant la durée prévue.', 13, 37),
(62, 'Lire quelques pages d’un livre', 5.00, 'Lire quelques pages dans un environnement calme.', 13, 38),
(63, 'Faire une promenade sans écran', 10.00, 'S’éloigner des écrans pendant la durée prévue.', 13, 31),
(64, 'Réaliser un exercice de respiration', 10.00, 'Inspirer et expirer lentement pour retrouver un rythme calme.', 13, 37),
(65, 'Se lever de sa chaise', 1.00, 'Se lever de sa chaise pour rompre la position assise.', 14, 39),
(66, 'Faire des rotations des épaules', 10.00, 'Effectuer des rotations lentes et contrôlées des épaules.', 14, 40),
(67, 'S’étirer le dos', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 14, 32),
(68, 'Marcher quelques minutes', 10.00, 'Marcher à une allure confortable pendant la durée prévue.', 14, 31),
(69, 'Reprendre ses activités après la pause', 1.00, 'Reprendre les études ou le travail après la pause.', 14, 39),
(70, 'Préparer son vélo et son équipement', 1.00, 'Effectuer l’activité à vélo en adaptant l’intensité à son niveau.', 15, 41),
(71, 'Pédaler doucement pour s’échauffer', 10.00, 'Préparer progressivement le corps à l’effort avec des mouvements légers.', 15, 31),
(72, 'Faire une sortie à vélo', 2.00, 'Effectuer l’activité à vélo en adaptant l’intensité à son niveau.', 15, 42),
(73, 'Ralentir pour récupérer', 10.00, 'Réduire progressivement l’intensité pour récupérer.', 15, 31),
(74, 'Faire des étirements', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 15, 32),
(75, 'Faire des rotations douces du dos', 10.00, 'Effectuer des rotations lentes et contrôlées des épaules.', 16, 40),
(76, 'Faire un étirement du dos', 30.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 16, 43),
(77, 'Faire une courte marche', 10.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 16, 31),
(78, 'Ajuster sa posture de travail', 1.00, 'Adopter une posture confortable et effectuer le mouvement sans douleur.', 16, 39),
(79, 'Faire une pause active', 10.00, 'Interrompre la position assise par quelques mouvements.', 16, 31),
(80, 'Laver les fruits', 1.00, 'Nettoyer soigneusement les aliments ou le matériel avant de poursuivre.', 17, 1),
(81, 'Éplucher les fruits nécessaires', 1.00, 'Retirer la peau des fruits nécessaires à la recette.', 17, 1),
(82, 'Couper les fruits', 1.00, 'Découper l’aliment en morceaux adaptés à la préparation.', 17, 1),
(83, 'Mélanger les fruits', 10.00, 'Mélanger doucement jusqu’à obtenir une préparation homogène.', 17, 4),
(84, 'Servir la salade de fruits', 1.00, 'Répartir la préparation en portions et la présenter pour le repas.', 17, 29),
(85, 'Installer un espace calme', 1.00, 'Aménager un endroit tranquille et confortable.', 18, 44),
(86, 'Faire une respiration lente', 10.00, 'Inspirer et expirer lentement pour retrouver un rythme calme.', 18, 37),
(87, 'Écouter une musique relaxante', 10.00, 'Écouter une musique apaisante dans un environnement calme.', 18, 37),
(88, 'Faire une courte méditation', 10.00, 'Se concentrer sur la respiration et laisser passer les pensées sans jugement.', 18, 37),
(89, 'Noter son ressenti', 1.00, 'Noter brièvement ses sensations ou son humeur après la séance.', 18, 45),
(90, 'Ajouter un fruit à son petit-déjeuner', 1.00, 'Inclure une portion de fruit dans le repas indiqué.', 19, 29),
(91, 'Manger une portion de légumes', 1.00, 'Préparer les légumes en les nettoyant ou en les découpant selon l’étape.', 19, 29),
(92, 'Préparer un repas maison', 1.00, 'Préparer un repas chez soi avec des aliments équilibrés.', 19, 46),
(93, 'Boire de l’eau au cours de la journée', 250.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 19, 35),
(94, 'Préparer une collation équilibrée', 1.00, 'Préparer une collation composée d’aliments adaptés à une alimentation équilibrée.', 19, 29),
(95, 'Faire une activité physique', 10.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 20, 31),
(96, 'Préparer un repas équilibré', 1.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 20, 47),
(97, 'Faire une pause de relaxation', 10.00, 'Prendre un moment calme pour relâcher les tensions.', 20, 37),
(98, 'Boire de l’eau régulièrement', 250.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 20, 35),
(99, 'Préparer sa routine du soir', 1.00, 'Organiser les étapes de sa routine avant le coucher.', 20, 48),
(100, 'Faire un échauffement hors de l’eau', 10.00, 'Préparer progressivement le corps à l’effort avec des mouvements légers.', 21, 31),
(101, 'Nager à rythme modéré', 100.00, 'Nager à une allure adaptée et respecter les pauses prévues.', 21, 49),
(102, 'Faire une pause de récupération', 10.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 21, 31),
(103, 'Reprendre la nage', 100.00, 'Nager à une allure adaptée et respecter les pauses prévues.', 21, 49),
(104, 'Faire des étirements après la séance', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 21, 32),
(105, 'Boire un verre d’eau au réveil', 1.00, 'Boire de l’eau à ce moment de la journée et comptabiliser la quantité.', 22, 9),
(106, 'Faire quelques étirements', 10.00, 'Étendre doucement les muscles sans forcer ni provoquer de douleur.', 22, 32),
(107, 'Prendre un petit-déjeuner équilibré', 1.00, 'Réaliser l’action prévue en respectant la quantité ou la durée indiquée.', 22, 47),
(108, 'Marcher quelques minutes', 10.00, 'Marcher à une allure confortable pendant la durée prévue.', 22, 31),
(109, 'Préparer ses objectifs de la journée', 3.00, 'Définir les objectifs de la journée et les noter.', 22, 50),
(110, 'Choisir un fruit de saison', 1.00, 'Sélectionner un fruit frais adapté à son goût.', 23, 51),
(111, 'Laver le fruit', 1.00, 'Nettoyer soigneusement le fruit avant de le consommer.', 23, 1),
(112, 'Préparer une portion de noix', 100.00, 'Mesurer une petite portion de fruits à coque non salés.', 23, 28),
(113, 'Préparer un verre d’eau', 1.00, 'Accompagner le goûter d’un verre d’eau.', 23, 9),
(114, 'Déguster sans écran', 10.00, 'Prendre le temps de manger tranquillement et de savourer sa collation.', 23, 37),
(115, 'Préparer un espace confortable', 1.00, 'Installer un tapis sur une surface stable et dégagée.', 24, 39),
(116, 'Pratiquer une respiration calme', 10.00, 'Respirer lentement pour commencer la séance.', 24, 11),
(117, 'Réaliser la posture du chat-vache', 10.00, 'Mobiliser doucement la colonne vertébrale, sans douleur.', 24, 52),
(118, 'Maintenir la posture de l’enfant', 30.00, 'Adopter une position confortable sans forcer.', 24, 53),
(119, 'Terminer par une relaxation', 10.00, 'Rester allongé ou assis dans le calme pour récupérer.', 24, 15),
(120, 'Choisir un itinéraire accessible', 1.00, 'Repérer un parcours sûr et adapté à son niveau.', 25, 39),
(121, 'Préparer une gourde', 250.00, 'Emporter de l’eau avant le départ.', 25, 35),
(122, 'Marcher à allure confortable', 10.00, 'Parcourir l’itinéraire sans chercher la vitesse.', 25, 24),
(123, 'Faire une pause pour observer la nature', 10.00, 'Prêter attention à son environnement et à ses sensations.', 25, 37),
(124, 'Revenir au calme', 10.00, 'Terminer par quelques minutes de marche lente.', 25, 24),
(125, 'Marcher pour s’échauffer', 10.00, 'Commencer par une marche dynamique progressive.', 26, 5),
(126, 'Alterner course lente et marche', 10.00, 'Enchaîner de courtes phases de course et de récupération adaptées à son niveau.', 26, 54),
(127, 'Courir à allure légère', 10.00, 'Maintenir un rythme qui permet de parler.', 26, 55),
(128, 'Marcher pour récupérer', 10.00, 'Ralentir progressivement avant de s’arrêter.', 26, 24),
(129, 'Étirer doucement les mollets', 30.00, 'Faire un étirement léger de chaque mollet, sans douleur.', 26, 56),
(130, 'Choisir trois légumes variés', 3.00, 'Prévoir plusieurs couleurs de légumes pour le repas.', 27, 51),
(131, 'Laver les légumes', 1.00, 'Nettoyer soigneusement tous les légumes.', 27, 1),
(132, 'Découper les ingrédients', 1.00, 'Couper les légumes en morceaux adaptés à leur cuisson.', 27, 1),
(133, 'Cuire les légumes', 10.00, 'Cuire les légumes selon la recette choisie.', 27, 57),
(134, 'Assembler une assiette équilibrée', 1.00, 'Servir les légumes avec une source de protéines et un féculent adapté.', 27, 29),
(135, 'Ajuster la hauteur de son écran', 1.00, 'Placer l’écran face à soi dans une position confortable.', 28, 39),
(136, 'Poser les pieds au sol', 1.00, 'S’installer de façon stable sur son siège.', 28, 39),
(137, 'Faire des rotations d’épaules', 10.00, 'Effectuer lentement des cercles d’épaules sans forcer.', 28, 40),
(138, 'Se lever pour marcher', 10.00, 'Interrompre la position assise pour bouger quelques minutes.', 28, 24),
(139, 'Relâcher la nuque', 30.00, 'Incliner très doucement la tête sans tirer sur le cou.', 28, 43),
(140, 'Choisir une heure de déconnexion', 1.00, 'Définir une période sans écrans avant de dormir.', 29, 39),
(141, 'Mettre le téléphone à distance', 1.00, 'Laisser le téléphone hors de portée pendant la pause.', 29, 19),
(142, 'Lire un livre papier', 5.00, 'Lire quelques pages dans un endroit calme.', 29, 14),
(143, 'Faire un exercice de respiration', 10.00, 'Ralentir la respiration et relâcher les tensions.', 29, 11),
(144, 'Préparer son espace de sommeil', 1.00, 'Ranger légèrement la chambre et réduire les distractions.', 29, 19),
(145, 'Choisir un texte à lire', 1.00, 'Sélectionner un livre ou un article imprimé.', 30, 58),
(146, 'Éloigner les notifications', 1.00, 'Écarter le téléphone pour éviter les interruptions.', 30, 44),
(147, 'Lire attentivement', 5.00, 'Lire à un rythme régulier en se concentrant sur le texte.', 30, 14),
(148, 'Noter trois idées importantes', 3.00, 'Écrire les points principaux retenus après la lecture.', 30, 13),
(149, 'Faire une pause visuelle', 10.00, 'Regarder au loin et reposer les yeux quelques instants.', 30, 15),
(150, 'Préparer un espace stable', 1.00, 'Se placer près d’un appui solide, si nécessaire.', 31, 39),
(151, 'Marcher sur une ligne imaginaire', 1000.00, 'Faire de petits pas contrôlés en gardant son équilibre.', 31, 59),
(152, 'Tenir sur un pied avec appui', 30.00, 'Maintenir l’équilibre près d’un support sûr.', 31, 60),
(153, 'Faire des montées sur la pointe des pieds', 10.00, 'Monter puis redescendre lentement et de façon contrôlée.', 31, 61),
(154, 'Terminer par une marche lente', 10.00, 'Marcher tranquillement pour relâcher les jambes.', 31, 24),
(155, 'Choisir une musique entraînante', 1.00, 'Préparer une musique adaptée à son énergie.', 32, 41),
(156, 'Faire un échauffement dansé', 10.00, 'Bouger progressivement les bras et les jambes.', 32, 5),
(157, 'Danser à son rythme', 10.00, 'Enchaîner des mouvements libres et confortables.', 32, 31),
(158, 'Faire une pause d’hydratation', 1.00, 'Boire de l’eau selon ses besoins.', 32, 9),
(159, 'Terminer par des mouvements lents', 10.00, 'Réduire l’intensité et relâcher progressivement les muscles.', 32, 8),
(160, 'Choisir des fruits mûrs', 1.00, 'Sélectionner des fruits naturellement sucrés.', 33, 51),
(161, 'Laver les fruits', 1.00, 'Rincer soigneusement les fruits avant leur préparation.', 33, 1),
(162, 'Découper les fruits', 1.00, 'Couper les fruits en morceaux faciles à mixer.', 33, 1),
(163, 'Ajouter du yaourt nature', 1.00, 'Verser une portion de yaourt non sucré, si souhaité.', 33, 29),
(164, 'Mixer et servir', 30.00, 'Mixer brièvement et servir dans un verre propre.', 33, 36),
(165, 'Marcher pour se préparer', 10.00, 'Activer doucement les jambes avant les mouvements.', 34, 5),
(166, 'Faire des cercles de hanches', 10.00, 'Effectuer de petits cercles avec contrôle.', 34, 40),
(167, 'Mobiliser les genoux debout', 10.00, 'Lever alternativement les genoux sans perdre l’équilibre.', 34, 61),
(168, 'Étirer les fléchisseurs de hanche', 30.00, 'Maintenir un étirement doux sans douleur.', 34, 56),
(169, 'Terminer par une marche', 10.00, 'Faire quelques pas pour revenir au calme.', 34, 24),
(170, 'S’installer dans un lieu calme', 1.00, 'S’asseoir confortablement et limiter les distractions.', 35, 44),
(171, 'Observer sa respiration naturelle', 10.00, 'Porter son attention sur le souffle sans le modifier.', 35, 11),
(172, 'Pratiquer une respiration lente', 10.00, 'Inspirer et expirer doucement, sans retenir l’air.', 35, 11),
(173, 'Relâcher les épaules', 10.00, 'Détendre volontairement les épaules et la mâchoire.', 35, 62),
(174, 'Noter son niveau de calme', 1.00, 'Écrire brièvement son ressenti à la fin de la séance.', 35, 63),
(175, 'Échauffer les bras', 10.00, 'Faire des mouvements articulaires progressifs.', 36, 5),
(176, 'Faire des pompes contre un mur', 10.00, 'Pousser contre un mur en conservant le dos aligné.', 36, 6),
(177, 'Faire des tirages avec une bande élastique', 10.00, 'Tirer doucement sur une bande adaptée et relâcher.', 36, 6),
(178, 'Maintenir une planche adaptée', 30.00, 'Garder une posture stable pendant une courte durée.', 36, 64),
(179, 'Étirer les épaules', 30.00, 'Relâcher progressivement les épaules après l’effort.', 36, 56),
(180, 'Faire l’inventaire des aliments disponibles', 1.00, 'Vérifier les aliments déjà présents à la maison.', 37, 39),
(181, 'Choisir des recettes variées', 1.00, 'Prévoir plusieurs repas simples et équilibrés.', 37, 47),
(182, 'Préparer une liste de courses', 1.00, 'Noter les ingrédients manquants pour les recettes.', 37, 39),
(183, 'Prévoir des légumes à chaque repas', 1.00, 'Associer une portion de légumes aux repas prévus.', 37, 29),
(184, 'Organiser la préparation à l’avance', 10.00, 'Réserver un moment pour laver ou préparer certains ingrédients.', 37, 4),
(185, 'Choisir un parcours balisé', 1.00, 'Sélectionner un itinéraire adapté à sa condition physique.', 38, 39),
(186, 'Préparer de l’eau et une collation', 250.00, 'Emporter suffisamment d’eau et une petite collation.', 38, 35),
(187, 'Marcher sur le parcours', 2.00, 'Avancer à un rythme confortable en respectant les indications.', 38, 65),
(188, 'Faire une pause de récupération', 10.00, 'S’arrêter si nécessaire et récupérer avant de repartir.', 38, 31),
(189, 'Terminer par des étirements doux', 10.00, 'Relâcher légèrement les jambes après la marche.', 38, 8),
(190, 'Relâcher les mains', 30.00, 'Laisser reposer les mains dans une position confortable.', 39, 66),
(191, 'Faire des cercles de poignets', 10.00, 'Effectuer des rotations lentes dans chaque sens.', 39, 40),
(192, 'Ouvrir et fermer les mains', 10.00, 'Écarter puis refermer doucement les doigts.', 39, 61),
(193, 'Étirer les avant-bras', 30.00, 'Faire un étirement léger sans forcer l’articulation.', 39, 56),
(194, 'Faire une pause du clavier', 10.00, 'Interrompre les gestes répétitifs pendant quelques minutes.', 39, 67),
(195, 'Choisir un contenant propre', 1.00, 'Préparer une boîte alimentaire propre et adaptée.', 40, 1),
(196, 'Préparer des légumes', 100.00, 'Laver puis couper les légumes choisis.', 40, 68),
(197, 'Ajouter une source de protéines', 1.00, 'Prévoir une portion de protéines pour compléter le repas.', 40, 29),
(198, 'Ajouter un féculent complet', 1.00, 'Compléter avec une portion de céréales ou de féculents.', 40, 29),
(199, 'Conserver le repas au frais', 1.00, 'Placer le repas dans des conditions de conservation adaptées.', 40, 39),
(200, 'Marcher lentement', 10.00, 'Réduire progressivement l’intensité de l’activité.', 41, 24),
(201, 'Boire de l’eau', 1.00, 'Se réhydrater selon la soif et l’effort réalisé.', 41, 9),
(202, 'Étirer doucement les quadriceps', 30.00, 'Maintenir un étirement confortable de chaque jambe.', 41, 56),
(203, 'Détendre les épaules', 10.00, 'Faire quelques mouvements lents pour relâcher les tensions.', 41, 15),
(204, 'Noter ses sensations après l’effort', 1.00, 'Écrire brièvement son niveau de fatigue et son ressenti.', 41, 63),
(205, 'Échauffer les jambes', 10.00, 'Marcher sur place pour préparer les muscles.', 42, 5),
(206, 'Faire des squats avec appui', 10.00, 'Fléchir légèrement les genoux en gardant un appui stable.', 42, 6),
(207, 'Faire des montées sur la pointe des pieds', 10.00, 'Monter et redescendre lentement, sans à-coups.', 42, 6),
(208, 'Faire des extensions de jambe assis', 10.00, 'Tendre alternativement les jambes de manière contrôlée.', 42, 6),
(209, 'Terminer par une marche lente', 10.00, 'Marcher quelques minutes pour récupérer.', 42, 24),
(210, 'Préparer un espace de travail calme', 1.00, 'Réduire les distractions et installer le matériel nécessaire.', 43, 39),
(211, 'Lister trois priorités de révision', 3.00, 'Noter les points essentiels à revoir.', 43, 50),
(212, 'Faire une séance de respiration lente', 10.00, 'Respirer tranquillement en relâchant les tensions.', 43, 11),
(213, 'Réviser sans notifications', 10.00, 'Se concentrer sur une seule tâche pendant une période courte.', 43, 37),
(214, 'Prendre une pause de marche', 10.00, 'Faire quelques pas pour se détendre entre deux périodes de travail.', 43, 24),
(215, 'Dégager un espace de mouvement', 1.00, 'S’assurer que l’espace est stable et sans obstacle.', 44, 39),
(216, 'Faire un échauffement général', 10.00, 'Mobiliser progressivement les bras et les jambes.', 44, 5),
(217, 'Réaliser des squats adaptés', 10.00, 'Faire les mouvements à une amplitude confortable.', 44, 6),
(218, 'Réaliser des pompes contre un mur', 10.00, 'Adapter l’effort à son niveau en gardant un bon alignement.', 44, 6),
(219, 'Terminer par des étirements doux', 10.00, 'Détendre les muscles sollicités sans forcer.', 44, 8),
(220, 'Remplir une gourde d’eau', 250.00, 'Préparer de l’eau potable avant la sortie.', 45, 35),
(221, 'Vérifier le bouchon de la gourde', 1.00, 'S’assurer que la gourde est bien fermée.', 45, 39),
(222, 'Boire avant de partir', 1.00, 'Prendre un verre d’eau selon ses besoins.', 45, 9),
(223, 'Faire une pause pour boire', 1.00, 'Boire régulièrement selon la chaleur et l’effort.', 45, 9),
(224, 'Noter la quantité bue', 250.00, 'Estimer la quantité totale d’eau consommée pendant la sortie.', 45, 35),
(225, 'Choisir un fruit', 1.00, 'Sélectionner un fruit frais de saison.', 46, 51),
(226, 'Laver le fruit', 1.00, 'Rincer le fruit avant de le préparer.', 46, 1),
(227, 'Préparer une portion de yaourt nature', 1.00, 'Prévoir un produit laitier ou une alternative adaptée.', 46, 29),
(228, 'Ajouter une petite portion de céréales', 100.00, 'Ajouter des céréales peu sucrées si souhaité.', 46, 28),
(229, 'Boire un verre d’eau', 1.00, 'Accompagner la collation d’eau potable.', 46, 9),
(235, 'Préparer un espace stable et dégagé', 1.00, 'Écarter les obstacles pour bouger confortablement.', 47, 39),
(236, 'Échauffer doucement les bras et les jambes', 5.00, 'Faire des mouvements progressifs avant la séance.', 47, 31),
(237, 'Effectuer des flexions de jambes avec appui', 8.00, 'Garder un support stable et une amplitude confortable.', 47, 6),
(238, 'Réaliser des poussées contre un mur', 8.00, 'Pousser en gardant le dos aligné et sans bloquer la respiration.', 47, 6),
(239, 'Terminer avec des étirements légers', 5.00, 'Relâcher les muscles sans forcer.', 47, 32),
(240, 'Mesurer les flocons d’avoine', 50.00, 'Prévoir une portion de céréales complètes non sucrées.', 48, 28),
(241, 'Laver et couper un fruit', 1.00, 'Choisir un fruit frais et le préparer en morceaux.', 48, 1),
(242, 'Ajouter un yaourt nature', 1.00, 'Ajouter un produit laitier ou une alternative adaptée.', 48, 29),
(243, 'Assembler le bol', 5.00, 'Mélanger les ingrédients sans ajouter de sucre obligatoire.', 48, 4),
(244, 'Laver trois légumes différents', 3.00, 'Rincer des légumes frais de couleurs variées.', 49, 1),
(245, 'Couper les crudités', 8.00, 'Préparer des morceaux faciles à consommer.', 49, 4),
(246, 'Préparer une vinaigrette simple', 15.00, 'Mélanger une petite quantité d’huile et de citron.', 49, 3),
(247, 'Dresser une portion équilibrée', 1.00, 'Servir les crudités dans une assiette.', 49, 17),
(248, 'Laver un agrume', 1.00, 'Nettoyer soigneusement le fruit.', 50, 1),
(249, 'Couper quelques rondelles', 4.00, 'Préparer de fines tranches sans excès.', 50, 1),
(250, 'Remplir une carafe d’eau', 750.00, 'Utiliser de l’eau potable.', 50, 35),
(251, 'Laisser infuser les fruits', 15.00, 'Patienter avant de déguster sans sucre ajouté.', 50, 4),
(252, 'Choisir un fruit de saison', 1.00, 'Privilégier un fruit frais disponible localement.', 51, 51),
(253, 'Préparer une portion de céréales complètes', 1.00, 'Choisir une petite portion peu sucrée.', 51, 29),
(254, 'Ajouter une poignée de noix si adaptées', 25.00, 'Tenir compte des allergies alimentaires.', 51, 28),
(255, 'Assembler la collation', 5.00, 'Préparer un encas simple à emporter.', 51, 4),
(256, 'Remplir une gourde', 500.00, 'Préparer de l’eau potable pour la pause.', 52, 35),
(257, 'Préparer une portion de fruit', 1.00, 'Choisir une portion adaptée à son appétit.', 52, 17),
(258, 'Boire un verre d’eau', 1.00, 'Boire tranquillement pendant la pause.', 52, 9),
(259, 'Prévoir une deuxième pause hydratation', 1.00, 'Identifier un moment approprié plus tard.', 52, 39),
(260, 'Choisir trois idées de collations', 3.00, 'Prévoir des options variées et faciles à conserver.', 53, 39),
(261, 'Laver les fruits', 3.00, 'Préparer les fruits nécessaires à la semaine.', 53, 1),
(262, 'Répartir les portions', 3.00, 'Préparer trois portions distinctes.', 53, 29),
(263, 'Vérifier les conditions de conservation', 1.00, 'Conserver chaque aliment dans des conditions adaptées.', 53, 39),
(264, 'Rincer des légumineuses cuites', 150.00, 'Utiliser des légumineuses déjà cuites et rincées.', 54, 28),
(265, 'Couper des légumes', 3.00, 'Préparer plusieurs légumes pour accompagner le plat.', 54, 1),
(266, 'Cuire ou réchauffer la préparation', 15.00, 'Préparer le repas avec une cuisson adaptée.', 54, 57),
(267, 'Servir une portion complète', 1.00, 'Associer légumineuses, légumes et une source de féculents.', 54, 30),
(268, 'Choisir et laver trois légumes', 3.00, 'Prendre des légumes de saison selon les disponibilités.', 55, 1),
(269, 'Découper les légumes en morceaux', 10.00, 'Couper des morceaux réguliers pour la cuisson.', 55, 4),
(270, 'Cuire les légumes', 25.00, 'Laisser mijoter jusqu’à ce qu’ils soient tendres.', 55, 57),
(271, 'Mixer et servir le potage', 2.00, 'Mixer prudemment et répartir en deux portions.', 55, 30),
(272, 'Observer son petit-déjeuner habituel', 1.00, 'Identifier les composants et leur variété.', 56, 39),
(273, 'Préparer une portion de fruit', 1.00, 'Ajouter un fruit frais ou une alternative équivalente.', 56, 17),
(274, 'Ajouter une céréale complète', 1.00, 'Privilégier un aliment peu raffiné.', 56, 29),
(275, 'Composer le petit-déjeuner amélioré', 1.00, 'Réunir les aliments et prendre le repas tranquillement.', 56, 46),
(276, 'Préparer une portion de légumes', 1.00, 'Utiliser des légumes frais ou cuits.', 57, 29),
(277, 'Prévoir une source de protéines', 1.00, 'Choisir une source adaptée aux habitudes alimentaires.', 57, 29),
(278, 'Ajouter une portion de féculents', 1.00, 'Privilégier une quantité équilibrée.', 57, 29),
(279, 'Servir et observer les proportions', 1.00, 'Vérifier la diversité des composants de l’assiette.', 57, 30),
(280, 'Préparer deux variétés de légumes', 2.00, 'Choisir des légumes différents en couleur et texture.', 58, 1),
(281, 'Cuire une portion de céréales', 15.00, 'Utiliser une céréale selon les préférences.', 58, 57),
(282, 'Préparer une source de protéines', 1.00, 'Ajouter une portion adaptée au repas.', 58, 29),
(283, 'Assembler le dîner', 1.00, 'Servir un repas complet et agréable.', 58, 46),
(284, 'Établir deux menus complémentaires', 2.00, 'Prévoir des repas différents pour éviter la monotonie.', 59, 39),
(285, 'Préparer plusieurs légumes', 4.00, 'Laver et découper les légumes nécessaires.', 59, 1),
(286, 'Cuire les éléments des deux repas', 40.00, 'Organiser les cuissons en respectant les règles de sécurité.', 59, 57),
(287, 'Répartir les repas dans des contenants', 2.00, 'Refroidir puis conserver chaque repas correctement.', 59, 46),
(288, 'Planifier entrée plat et dessert simple', 3.00, 'Choisir trois préparations complémentaires.', 60, 39),
(289, 'Préparer les ingrédients frais', 5.00, 'Nettoyer et organiser les produits nécessaires.', 60, 1),
(290, 'Cuisiner les préparations', 50.00, 'Gérer plusieurs préparations avec une bonne organisation.', 60, 57),
(291, 'Servir un menu équilibré', 1.00, 'Présenter un ensemble varié et cohérent.', 60, 46),
(292, 'Planifier trois repas principaux', 3.00, 'Choisir des horaires réalistes pour la journée.', 61, 39),
(293, 'Préparer les ingrédients nécessaires', 400.00, 'Organiser plusieurs portions d’aliments adaptés.', 61, 28),
(294, 'Préparer les repas de la journée', 3.00, 'Maintenir des repas variés sans sauter de repas.', 61, 47),
(295, 'Faire le bilan en fin de journée', 1.00, 'Noter les aspects pratiques à améliorer.', 61, 44),
(296, 'Choisir des ingrédients polyvalents', 5.00, 'Sélectionner des produits utilisables dans plusieurs plats.', 62, 39),
(297, 'Préparer les légumes de base', 4.00, 'Laver et couper des légumes pour plusieurs recettes.', 62, 1),
(298, 'Cuisiner trois repas différents', 3.00, 'Varier les associations et les assaisonnements.', 62, 46),
(299, 'Conserver les portions pour les repas suivants', 3.00, 'Réfrigérer correctement les préparations restantes.', 62, 39),
(300, 'Préparer une tenue confortable', 1.00, 'Choisir des vêtements et des chaussures adaptés.', 63, 41),
(301, 'Commencer par une marche douce', 3.00, 'Démarrer progressivement sans se presser.', 63, 24),
(302, 'Maintenir une marche régulière', 12.00, 'Adopter un rythme permettant encore de parler.', 63, 24),
(303, 'Ralentir avant de terminer', 2.00, 'Finir la sortie progressivement.', 63, 24),
(304, 'Choisir un trajet court et sûr', 1.00, 'Préférer un parcours accessible.', 64, 41),
(305, 'Marcher tranquillement', 12.00, 'Conserver une allure confortable tout au long du trajet.', 64, 24),
(306, 'Respirer calmement en marchant', 3.00, 'Prendre conscience de sa respiration sans forcer.', 64, 11),
(307, 'Terminer par quelques pas lents', 150.00, 'Diminuer progressivement l’allure.', 64, 21),
(308, 'Choisir un escalier sûr', 1.00, 'Privilégier des marches stables avec une rampe disponible.', 65, 41),
(309, 'Marcher pour s’échauffer', 5.00, 'Commencer à allure modérée.', 65, 24),
(310, 'Monter un étage à son rythme', 1.00, 'S’aider de la rampe si nécessaire.', 65, 22),
(311, 'Marcher pour récupérer', 5.00, 'Revenir à une allure confortable.', 65, 24),
(312, 'Choisir un itinéraire accessible', 1.00, 'Identifier un parcours sûr.', 66, 41),
(313, 'Marcher pendant la première partie', 600.00, 'Avancer régulièrement sans rechercher la vitesse.', 66, 21),
(314, 'Faire une courte pause', 2.00, 'Se reposer si nécessaire.', 66, 24),
(315, 'Compléter les pas prévus', 600.00, 'Terminer le parcours à son rythme.', 66, 21),
(316, 'S’échauffer en marchant', 5.00, 'Préparer progressivement les jambes.', 67, 24),
(317, 'Marcher rapidement', 4.00, 'Accélérer jusqu’à une allure soutenue mais confortable.', 67, 24),
(318, 'Récupérer en marchant lentement', 3.00, 'Revenir à un rythme modéré.', 67, 24),
(319, 'Répéter deux cycles de variation', 2.00, 'Alterner deux fois la marche rapide et lente.', 67, 33),
(320, 'Choisir une musique entraînante', 1.00, 'Sélectionner un morceau au rythme confortable.', 68, 41),
(321, 'Échauffer les bras et les jambes en musique', 5.00, 'Bouger progressivement avant de commencer les pas.', 68, 5),
(322, 'Apprendre quatre pas de danse cardio', 4.00, 'Découvrir des pas simples et facilement reproductibles.', 68, 41),
(323, 'Répéter la chorégraphie à rythme modéré', 15.00, 'Enchaîner les pas sans accélération brusque ni douleur.', 68, 31),
(324, 'Terminer par une récupération en musique', 5.00, 'Ralentir les mouvements et respirer tranquillement.', 68, 31),
(325, 'Vérifier le vélo et le casque', 2.00, 'Contrôler rapidement les éléments de sécurité.', 69, 41),
(326, 'Pédaler pour s’échauffer', 5.00, 'Commencer sur un parcours adapté.', 69, 31),
(327, 'Parcourir une distance modérée', 5.00, 'Adapter la distance à ses capacités.', 69, 25),
(328, 'Terminer en pédalant doucement', 5.00, 'Réduire l’effort progressivement.', 69, 31),
(329, 'Préparer une liste de trois morceaux', 3.00, 'Choisir des musiques adaptées à son énergie.', 70, 39),
(330, 'Danser avec des pas simples', 10.00, 'Bouger librement en gardant une intensité confortable.', 70, 31),
(331, 'Alterner des pas dynamiques et des pas lents', 8.00, 'Varier le rythme sans perdre le contrôle des mouvements.', 70, 31),
(332, 'Revenir au calme en musique', 5.00, 'Réduire progressivement l’intensité et détendre les épaules.', 70, 31),
(333, 'Choisir un chemin praticable', 1.00, 'Éviter les zones dangereuses ou glissantes.', 71, 41),
(334, 'Marcher sur une partie plane', 10.00, 'Installer une allure confortable.', 71, 24),
(335, 'Marcher sur une partie en légère pente', 10.00, 'Adapter son rythme au terrain.', 71, 24),
(336, 'Faire un retour calme', 5.00, 'Revenir progressivement au calme.', 71, 24),
(337, 'Préparer un itinéraire et de l’eau', 2.00, 'Prévoir un trajet réalisable et une hydratation suffisante.', 72, 41),
(338, 'Marcher sur un premier tronçon', 20.00, 'Avancer régulièrement en conservant de l’énergie.', 72, 24),
(339, 'Prendre une pause de récupération', 5.00, 'S’arrêter quelques minutes dans un endroit sûr.', 72, 31),
(340, 'Marcher sur un deuxième tronçon', 20.00, 'Adapter l’allure avant le retour.', 72, 24),
(341, 'S’échauffer par une marche', 8.00, 'Préparer le corps avant la course.', 73, 24),
(342, 'Courir à une allure adaptée', 3.00, 'Faire une première séquence de course sans sprint.', 73, 55),
(343, 'Marcher pour récupérer', 2.00, 'Faire redescendre progressivement le souffle.', 73, 24),
(344, 'Répéter trois alternances', 3.00, 'Adapter les intervalles à son niveau.', 73, 54),
(345, 'Réunir trois participants', 3.00, 'Former un petit groupe volontaire et vérifier les possibilités de chacun.', 74, 26),
(346, 'Définir le parcours et les règles du relais', 1.00, 'Choisir une zone dégagée et des consignes simples.', 74, 41),
(347, 'Faire un échauffement collectif', 8.00, 'Préparer progressivement les articulations et les jambes.', 74, 5),
(348, 'Effectuer trois relais adaptés', 3.00, 'Alterner effort et récupération sans compétition excessive.', 74, 27),
(349, 'Terminer par un retour au calme ensemble', 6.00, 'Marcher lentement et récupérer en groupe.', 74, 31),
(350, 'Faire des cercles de cheville droite', 10.00, 'Dessiner des cercles lents dans les deux sens.', 75, 61),
(351, 'Faire des cercles de cheville gauche', 10.00, 'Mobiliser sans douleur.', 75, 61),
(352, 'Lever et abaisser les pointes de pieds', 12.00, 'Alterner flexion et extension des pieds.', 75, 40),
(353, 'Marcher quelques pas pour terminer', 100.00, 'Ressentir la mobilité des articulations.', 75, 59),
(354, 'Relâcher les épaules', 1.00, 'Laisser les épaules descendre naturellement.', 76, 23),
(355, 'Incliner doucement la tête à droite', 15.00, 'Incliner sans tirer sur le cou.', 76, 60),
(356, 'Incliner doucement la tête à gauche', 15.00, 'Répéter sans forcer l’amplitude.', 76, 60),
(357, 'Faire de petits mouvements de regard', 8.00, 'Accompagner le retour à une posture neutre.', 76, 61),
(358, 'Faire des cercles d’épaules vers l’arrière', 10.00, 'Décrire des cercles lents et contrôlés.', 77, 61),
(359, 'Faire des cercles d’épaules vers l’avant', 10.00, 'Éviter tout mouvement brusque.', 77, 61),
(360, 'Ouvrir les bras sur les côtés', 8.00, 'Mobiliser la poitrine et le haut du dos.', 77, 40),
(361, 'Relâcher les bras et respirer', 2.00, 'Terminer en posture confortable.', 77, 23),
(362, 'Mobiliser les chevilles', 12.00, 'Commencer par de petits mouvements articulaires.', 78, 61),
(363, 'Étirer doucement les mollets', 30.00, 'Maintenir une position confortable de chaque côté.', 78, 56),
(364, 'Étirer les cuisses', 30.00, 'Garder une posture stable et éviter la douleur.', 78, 56),
(365, 'Détendre les hanches', 4.00, 'Terminer par des mouvements souples.', 78, 32),
(366, 'Adopter une posture neutre', 1.00, 'Se placer dans une position confortable.', 79, 23),
(367, 'Effectuer des flexions légères du dos', 8.00, 'Bouger lentement sans aller jusqu’à la douleur.', 79, 40),
(368, 'Alterner dos rond et dos neutre', 10.00, 'Coordonner doucement mouvement et respiration.', 79, 40),
(369, 'Terminer par une détente allongée', 3.00, 'Récupérer dans une position agréable.', 79, 32),
(370, 'Effectuer une préparation debout', 2.00, 'Prévoir un appui stable.', 80, 23),
(371, 'Faire des cercles lents du bassin', 10.00, 'Réaliser de petits cercles confortables.', 80, 61),
(372, 'Lever un genou à tour de rôle', 10.00, 'Mobiliser sans déséquilibre.', 80, 40),
(373, 'Tenir une ouverture douce des hanches', 20.00, 'Respirer pendant une position confortable.', 80, 43),
(374, 'S’échauffer par des mouvements doux', 4.00, 'Préparer les chevilles et les épaules.', 81, 23),
(375, 'Tenir une posture d’équilibre avec appui', 20.00, 'Garder un support proche si nécessaire.', 81, 53),
(376, 'Changer de jambe pour l’équilibre', 2.00, 'Alterner les côtés sans précipitation.', 81, 52),
(377, 'Terminer par une posture relaxante', 3.00, 'Revenir à une respiration naturelle.', 81, 23),
(378, 'Échauffer le corps avec des postures simples', 5.00, 'Préparer les articulations progressivement.', 82, 23),
(379, 'Enchaîner quatre postures de yoga', 4.00, 'Passer d’une posture à l’autre de façon contrôlée.', 82, 52),
(380, 'Tenir une posture de stabilité', 30.00, 'Ne pas dépasser sa capacité confortable.', 82, 53),
(381, 'Répéter l’enchaînement complet', 3.00, 'Conserver une respiration régulière.', 82, 52),
(382, 'Mobiliser les chevilles et les genoux', 16.00, 'Préparer le bas du corps.', 83, 40),
(383, 'Mobiliser les hanches et le dos', 8.00, 'Varier les amplitudes sans douleur.', 83, 32),
(384, 'Mobiliser les poignets et les épaules', 16.00, 'Équilibrer les mouvements du haut du corps.', 83, 40),
(385, 'Enchaîner les mouvements dans une routine', 10.00, 'Rassembler les étapes sans se précipiter.', 83, 32),
(386, 'Choisir une musique et préparer l’espace', 1.00, 'Dégager un espace sûr pour bouger sans obstacle.', 84, 41),
(387, 'Répéter des pas coordonnés et des transferts de poids', 12.00, 'Alterner les appuis en gardant l’équilibre.', 84, 61),
(388, 'Enchaîner des déplacements contrôlés', 10.00, 'Combiner plusieurs déplacements à rythme modéré.', 84, 31),
(389, 'Mobiliser les bras et les épaules en rythme', 12.00, 'Synchroniser les mouvements sans forcer les articulations.', 84, 40),
(390, 'Terminer par une routine d’étirements', 6.00, 'Relâcher doucement les muscles sollicités.', 84, 32),
(391, 'S’installer dans un endroit calme', 1.00, 'Réduire les distractions autour de soi.', 85, 44),
(392, 'Observer sa respiration naturelle', 2.00, 'Prendre conscience du rythme respiratoire.', 85, 11),
(393, 'Respirer lentement sans forcer', 3.00, 'Conserver une respiration confortable.', 85, 11),
(394, 'Noter son ressenti', 1.00, 'Écrire une observation simple après la séance.', 85, 63),
(395, 'Couper les notifications avant le coucher', 1.00, 'Éloigner les écrans pour préserver un moment calme.', 86, 39),
(396, 'Faire une respiration lente', 5.00, 'Inspirer et expirer paisiblement sans retenir l’air.', 86, 11),
(397, 'Noter trois événements apaisants de la journée', 3.00, 'Écrire les moments qui ont procuré du calme ou du bien-être.', 86, 13),
(398, 'Préparer un environnement de repos', 1.00, 'Aménager un espace confortable et peu stimulant.', 86, 48),
(399, 'Dégager le bureau', 1.00, 'Conserver uniquement le nécessaire.', 87, 44),
(400, 'Mettre les notifications en silencieux', 1.00, 'Éloigner les interruptions numériques.', 87, 39),
(401, 'Préparer le matériel pour une tâche', 1.00, 'Rassembler outils et documents.', 87, 44),
(402, 'Fixer un objectif de concentration', 1.00, 'Définir une tâche réalisable.', 87, 50),
(403, 'Choisir un texte à lire', 1.00, 'Sélectionner un document adapté à son intérêt.', 88, 58),
(404, 'Écarter les notifications', 1.00, 'Aménager une période sans interruption.', 88, 39),
(405, 'Lire attentivement', 20.00, 'Lire sans passer d’une application à l’autre.', 88, 37),
(406, 'Noter trois idées importantes', 3.00, 'Résumer brièvement ce qui a été lu.', 88, 45),
(407, 'Définir un objectif précis', 1.00, 'Formuler un résultat atteignable pour la séance.', 89, 50),
(408, 'Préparer le matériel nécessaire', 1.00, 'Limiter les interruptions évitables.', 89, 44),
(409, 'Travailler sans notifications', 25.00, 'Se concentrer sur une tâche à la fois.', 89, 37),
(410, 'Faire un bilan de la séance', 1.00, 'Noter ce qui a facilité la concentration.', 89, 63),
(411, 'Choisir un endroit calme', 1.00, 'S’installer confortablement.', 90, 44),
(412, 'Prendre conscience de sa respiration', 3.00, 'Respirer naturellement.', 90, 11),
(413, 'Imaginer une situation apaisante', 8.00, 'Visualiser des détails agréables sans se forcer.', 90, 37),
(414, 'Écrire un ressenti', 1.00, 'Décrire brièvement l’expérience.', 90, 63),
(415, 'Définir trois tâches prioritaires', 3.00, 'Choisir les activités de la matinée.', 91, 50),
(416, 'Désactiver les notifications non essentielles', 1.00, 'Réduire les sollicitations numériques.', 91, 39),
(417, 'Travailler en deux périodes concentrées', 50.00, 'Répartir le travail entre deux sessions.', 91, 37),
(418, 'Faire un bilan des distractions évitées', 1.00, 'Identifier ce qui a bien fonctionné.', 91, 63),
(419, 'Préparer un espace tranquille', 1.00, 'S’installer sans interruption prévue.', 92, 44),
(420, 'Observer la respiration', 5.00, 'Porter doucement son attention sur la respiration.', 92, 12),
(421, 'Poursuivre la méditation', 15.00, 'Revenir au souffle en cas de distraction.', 92, 12),
(422, 'Consigner une observation après la séance', 1.00, 'Noter les sensations ressenties sans les juger.', 92, 63),
(423, 'Choisir un partenaire et un espace adapté', 2.00, 'Préparer une séance simple à deux en gardant de la place pour bouger.', 93, 26),
(424, 'Faire un échauffement à deux', 4.00, 'Bouger progressivement les épaules et les jambes.', 93, 5),
(425, 'Réaliser des flexions de jambes avec appui', 8.00, 'Effectuer les flexions en contrôlant son équilibre.', 93, 6),
(426, 'Alterner des poussées douces contre un mur', 10.00, 'Faire l’exercice chacun à son tour et adapter l’intensité.', 93, 6),
(427, 'Échanger ses impressions après la séance', 1.00, 'Noter une observation sur le confort des mouvements.', 93, 63),
(428, 'Échauffer les jambes', 5.00, 'Marcher sur place et mobiliser les genoux.', 94, 31),
(429, 'Effectuer des squats adaptés', 12.00, 'Conserver une amplitude contrôlée.', 94, 6),
(430, 'Faire des montées sur pointes', 15.00, 'Garder un appui stable.', 94, 6),
(431, 'Répéter le circuit', 2.00, 'Faire deux tours avec des pauses si nécessaire.', 94, 33),
(432, 'Échauffer les épaules', 4.00, 'Mobiliser progressivement les bras.', 95, 31),
(433, 'Effectuer des pompes contre un mur', 12.00, 'Garder les mains stables et contrôler le mouvement.', 95, 6),
(434, 'Faire des rétractions des omoplates', 12.00, 'Rapprocher doucement les omoplates.', 95, 6),
(435, 'Réaliser un deuxième tour de mouvements', 1.00, 'Reprendre le circuit avec une pause au besoin.', 95, 33),
(436, 'Faire un échauffement complet', 7.00, 'Préparer les articulations et les muscles.', 96, 31),
(437, 'Effectuer des squats contrôlés', 15.00, 'Maintenir une technique adaptée.', 96, 6),
(438, 'Faire des pompes adaptées', 12.00, 'Choisir une variante compatible avec son niveau.', 96, 6),
(439, 'Tenir une planche courte', 25.00, 'Maintenir le gainage sans douleur.', 96, 64),
(440, 'Répéter le circuit après récupération', 2.00, 'Faire deux tours en respectant ses limites.', 96, 33),
(441, 'Échauffer le corps', 8.00, 'Préparer les différents groupes musculaires.', 97, 31),
(442, 'Faire une série de mouvements des jambes', 15.00, 'Choisir une variante adaptée.', 97, 6),
(443, 'Faire une série de mouvements des bras', 12.00, 'Contrôler la posture et le rythme.', 97, 6),
(444, 'Ajouter une série de gainage', 30.00, 'Garder une respiration régulière.', 97, 64),
(445, 'Effectuer deux tours supplémentaires', 2.00, 'Adapter les pauses à la fatigue ressentie.', 97, 33),
(446, 'Préparer un petit espace de mouvement', 1.00, 'S’assurer que les bras peuvent bouger sans obstacle.', 98, 39),
(447, 'Mobiliser les épaules et les coudes', 10.00, 'Réaliser des mouvements lents sans douleur.', 98, 40),
(448, 'Faire des pompes contre un mur', 8.00, 'Garder les mains stables et adapter la distance au mur.', 98, 6),
(449, 'Effectuer des tirages légers sans charge lourde', 10.00, 'Rapprocher les omoplates et relâcher progressivement.', 98, 6),
(450, 'Étirer doucement les épaules', 20.00, 'Maintenir un étirement confortable pendant quelques secondes.', 98, 56),
(451, 'Marcher tranquillement pour s’échauffer', 5.00, 'Commencer doucement avant les mouvements articulaires.', 99, 24),
(452, 'Faire des cercles avec chaque cheville', 10.00, 'Effectuer de petits cercles dans les deux sens.', 99, 40),
(453, 'Monter sur la pointe des pieds avec appui', 10.00, 'Monter puis redescendre lentement près d’un support stable.', 99, 61),
(454, 'Étirer chaque mollet', 25.00, 'Maintenir l’étirement sans douleur ni à-coup.', 99, 56),
(455, 'Finir par une marche lente', 3.00, 'Revenir à un rythme calme.', 99, 24),
(456, 'Préparer une liste de deux objectifs prioritaires', 2.00, 'Définir deux objectifs réalistes et mesurables.', 100, 50),
(457, 'Éloigner les notifications et les écrans inutiles', 1.00, 'Mettre de côté les sources de distraction.', 100, 39),
(458, 'Travailler sur un premier objectif', 25.00, 'Se consacrer à une seule activité pendant un premier bloc.', 100, 37),
(459, 'Faire une pause avec respiration lente', 5.00, 'Relâcher la tension pendant la pause.', 100, 11),
(460, 'Terminer le second bloc de concentration', 25.00, 'Reprendre le travail sur le second objectif.', 100, 37),
(461, 'Noter les objectifs réalisés', 1.00, 'Résumer les progrès et les points à revoir.', 100, 63);

INSERT INTO `_yq_src_type` (`id_source`,`nom`,`unite_mesure`) VALUES
(1, 'Préparation alimentaire', 'Pièces'),
  (2, 'Préparation alimentaire', 'Grammes (g)'),
  (3, 'Nutrition saine', 'ml'),
  (4, 'Préparation alimentaire', 'Minutes'),
  (5, 'Échauffement', 'Minutes'),
  (6, 'Musculation', 'Répétitions'),
  (7, 'Course à pied', 'km'),
  (8, 'Étirements', 'Minutes'),
  (9, 'Hydratation', 'Verres'),
  (10, 'Hydratation', 'Litres'),
  (11, 'Respiration', 'Minutes'),
  (12, 'Méditation', 'Minutes'),
  (13, 'Gratitude', 'Entrées'),
  (14, 'Lecture', 'Pages'),
  (15, 'Relaxation', 'Minutes'),
  (16, 'Cuisine saine', 'Pièces'),
  (17, 'Nutrition saine', 'Portions'),
  (18, 'Hygiène du sommeil', 'Minutes'),
  (19, 'Hygiène du sommeil', 'Actions'),
  (20, 'Sommeil', 'Heures'),
  (21, 'Marche', 'Pas'),
  (22, 'Activité physique', 'Étages'),
  (23, 'Mobilité', 'Minutes'),
  (24, 'Marche', 'Minutes'),
  (25, 'Vélo', 'km'),
  (26, 'Activité collective', 'Personnes'),
  (27, 'Sport collectif', 'Répétitions'),
  (28, 'Nutrition', 'Grammes'),
  (29, 'Nutrition', 'Portions'),
  (30, 'Préparation alimentaire', 'Portions'),
  (31, 'Activité physique', 'Minutes'),
  (32, 'Mobilité et étirements', 'Minutes'),
  (33, 'Activité physique', 'Répétitions'),
  (34, 'Activité physique', 'Secondes'),
  (35, 'Hydratation', 'Millilitres'),
  (36, 'Préparation alimentaire', 'Secondes'),
  (37, 'Bien-être mental', 'Minutes'),
  (38, 'Bien-être mental', 'Pages'),
  (39, 'Habitudes santé', 'Actions'),
  (40, 'Mobilité et étirements', 'Répétitions'),
  (41, 'Activité physique', 'Actions'),
  (42, 'Activité physique', 'Kilomètres'),
  (43, 'Mobilité et étirements', 'Secondes'),
  (44, 'Bien-être mental', 'Actions'),
  (45, 'Bien-être mental', 'Éléments'),
  (46, 'Préparation alimentaire', 'Repas'),
  (47, 'Nutrition', 'Repas'),
  (48, 'Sommeil et repos', 'Actions'),
  (49, 'Activité physique', 'Mètres'),
  (50, 'Bien-être mental', 'Objectifs'),
  (51, 'Nutrition', 'Pièces'),
  (52, 'Yoga', 'Répétitions'),
  (53, 'Yoga', 'Secondes'),
  (54, 'Course à pied', 'Répétitions'),
  (55, 'Course à pied', 'Minutes'),
  (56, 'Étirements', 'Secondes'),
  (57, 'Cuisine saine', 'Minutes'),
  (58, 'Lecture', 'Actions'),
  (59, 'Mobilité', 'Pas'),
  (60, 'Mobilité', 'Secondes'),
  (61, 'Mobilité', 'Répétitions'),
  (62, 'Relaxation', 'Répétitions'),
  (63, 'Bien-être mental', 'Entrées'),
  (64, 'Musculation', 'Secondes'),
  (65, 'Marche', 'Kilomètres'),
  (66, 'Relaxation', 'Secondes'),
  (67, 'Habitudes santé', 'Minutes'),
  (68, 'Préparation alimentaire', 'Grammes');

INSERT INTO `_yq_src_competence` (`id_source`,`nom`) VALUES
(1,'Nutrition'), (2,'Endurance'), (3,'Mobilité'), (4,'Focus'), (5,'Force');

-- 2) Mappings temporaires : ID original -> ID réel attribué par AUTO_INCREMENT.
CREATE TEMPORARY TABLE `_yq_map_categorie` (`id_source` INT UNSIGNED PRIMARY KEY, `id_cible` INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TEMPORARY TABLE `_yq_map_competence` (`id_source` INT UNSIGNED PRIMARY KEY, `id_cible` INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TEMPORARY TABLE `_yq_map_type` (`id_source` INT UNSIGNED PRIMARY KEY, `id_cible` INT UNSIGNED NOT NULL) ENGINE=InnoDB;
CREATE TEMPORARY TABLE `_yq_map_quete` (`id_source` INT UNSIGNED PRIMARY KEY, `id_cible` INT UNSIGNED NOT NULL) ENGINE=InnoDB;

-- 3) Import transactionnel et contrôlé.
DROP PROCEDURE IF EXISTS `_yq_import_additif_20261204`;
DELIMITER $$
CREATE PROCEDURE `_yq_import_additif_20261204`()
BEGIN
    DECLARE v_n INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- Les compétences sont une donnée de référence : ne pas les inventer.
    SELECT COUNT(*) INTO v_n
    FROM `_yq_src_competence` AS s
    WHERE NOT EXISTS (SELECT 1 FROM `competence` AS c WHERE c.nom = s.nom);
    IF v_n <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Import annule : une ou plusieurs des 5 competences sont absentes.';
    END IF;

    -- Catégories : ne créer que celles absentes.
    INSERT INTO `categorie` (`nom`, `description`)
    SELECT s.nom, s.description
    FROM `_yq_src_categorie` AS s
    WHERE NOT EXISTS (
        SELECT 1 FROM `categorie` AS c WHERE c.nom = s.nom
    );

    INSERT INTO `_yq_map_categorie` (`id_source`, `id_cible`)
    SELECT s.id_source, MIN(c.id_categorie)
    FROM `_yq_src_categorie` AS s
    JOIN `categorie` AS c ON c.nom = s.nom
    GROUP BY s.id_source;
    SELECT COUNT(*) INTO v_n FROM `_yq_map_categorie`;
    IF v_n <> 15 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Import annule : categorie non resolue.';
    END IF;

    INSERT INTO `_yq_map_competence` (`id_source`, `id_cible`)
    SELECT s.id_source, MIN(c.id_competence)
    FROM `_yq_src_competence` AS s
    JOIN `competence` AS c ON c.nom = s.nom
    GROUP BY s.id_source;
    SELECT COUNT(*) INTO v_n FROM `_yq_map_competence`;
    IF v_n <> 5 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Import annule : competence non resolue.';
    END IF;

    -- Les activités dépendent aussi de type_act : résoudre les références par nom + unité.
    -- On ajoute une combinaison manquante, sans modifier les combinaisons existantes.
    INSERT INTO `type_act` (`nom`, `unite_mesure`)
    SELECT s.nom, s.unite_mesure
    FROM `_yq_src_type` AS s
    WHERE NOT EXISTS (
        SELECT 1 FROM `type_act` AS t
        WHERE t.nom = s.nom AND t.unite_mesure <=> s.unite_mesure
    );

    INSERT INTO `_yq_map_type` (`id_source`, `id_cible`)
    SELECT s.id_source, MIN(t.id_type_act)
    FROM `_yq_src_type` AS s
    JOIN `type_act` AS t ON t.nom = s.nom AND t.unite_mesure <=> s.unite_mesure
    GROUP BY s.id_source;
    SELECT COUNT(*) INTO v_n FROM `_yq_map_type`;
    IF v_n <> 68 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Import annule : type activite non resolu.';
    END IF;

    -- Quêtes : aucune valeur fournie pour quete.id_quete (AUTO_INCREMENT).
    -- Un équivalent existe si tous les attributs structurants sont identiques.
    INSERT INTO `quete` (`titre`, `difficulte`, `xp`, `id_categorie`, `id_competence`)
    SELECT s.titre, s.difficulte, s.xp, mc.id_cible, mco.id_cible
    FROM `_yq_src_quete` AS s
    JOIN `_yq_map_categorie` AS mc ON mc.id_source = s.id_categorie_source
    JOIN `_yq_map_competence` AS mco ON mco.id_source = s.id_competence_source
    WHERE NOT EXISTS (
        SELECT 1 FROM `quete` AS q
        WHERE q.titre = s.titre
          AND q.difficulte = s.difficulte
          AND q.xp = s.xp
          AND q.id_categorie = mc.id_cible
          AND q.id_competence = mco.id_cible
    );

    INSERT INTO `_yq_map_quete` (`id_source`, `id_cible`)
    SELECT s.id_source, MIN(q.id_quete)
    FROM `_yq_src_quete` AS s
    JOIN `_yq_map_categorie` AS mc ON mc.id_source = s.id_categorie_source
    JOIN `_yq_map_competence` AS mco ON mco.id_source = s.id_competence_source
    JOIN `quete` AS q ON q.titre = s.titre
        AND q.difficulte = s.difficulte AND q.xp = s.xp
        AND q.id_categorie = mc.id_cible AND q.id_competence = mco.id_cible
    GROUP BY s.id_source;
    SELECT COUNT(*) INTO v_n FROM `_yq_map_quete`;
    IF v_n <> 100 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Import annule : quete non resolue.';
    END IF;

    -- Activités : aucune valeur fournie pour activite_quete.id_activite (AUTO_INCREMENT).
    -- Chaque activité reçoit les ID réels de la quête et du type d'activité.
    INSERT INTO `activite_quete` (`nom`, `quantite`, `description`, `id_quete`, `id_type_act`)
    SELECT s.nom, s.quantite, s.description, mq.id_cible, mt.id_cible
    FROM `_yq_src_activite` AS s
    JOIN `_yq_map_quete` AS mq ON mq.id_source = s.id_quete_source
    JOIN `_yq_map_type` AS mt ON mt.id_source = s.id_type_source
    WHERE NOT EXISTS (
        SELECT 1 FROM `activite_quete` AS a
        WHERE a.id_quete = mq.id_cible
          AND a.id_type_act = mt.id_cible
          AND a.nom = s.nom
          AND a.quantite = s.quantite
          AND a.description <=> s.description
    );

    -- Vérifier que toutes les lignes source sont retrouvables dans la destination.
    SELECT COUNT(*) INTO v_n
    FROM `_yq_src_activite` AS s
    JOIN `_yq_map_quete` AS mq ON mq.id_source = s.id_quete_source
    JOIN `_yq_map_type` AS mt ON mt.id_source = s.id_type_source
    WHERE EXISTS (
        SELECT 1 FROM `activite_quete` AS a
        WHERE a.id_quete = mq.id_cible
          AND a.id_type_act = mt.id_cible
          AND a.nom = s.nom
          AND a.quantite = s.quantite
          AND a.description <=> s.description
    );
    IF v_n <> 456 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Import annule : certaines activites manquent.';
    END IF;

    COMMIT;
END$$
DELIMITER ;

CALL `_yq_import_additif_20261204`();
DROP PROCEDURE IF EXISTS `_yq_import_additif_20261204`;

-- Vérification : 100 correspondances de quêtes et 456 correspondances d'activités.
SELECT COUNT(*) AS quetes_source_avec_id_reel FROM `_yq_map_quete`;
SELECT COUNT(*) AS activites_source FROM `_yq_src_activite`;
SELECT COUNT(*) AS categories_source FROM `_yq_map_categorie`;

-- Les tables temporaires disparaissent à la fermeture de la connexion.
-- AUCUN enregistrement préexistant n'a été supprimé.

