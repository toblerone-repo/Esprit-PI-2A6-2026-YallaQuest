-- 1) Retrait des 46 quêtes « bien-être » importées le 06/12 depuis le Word avec des valeurs devinées,
--    remplacées par l'import officiel. Seulement si rien ne les utilise (programmation, proposition, réalisation).
SET NAMES utf8mb4;
DROP TEMPORARY TABLE IF EXISTS _yq_word;
CREATE TEMPORARY TABLE _yq_word (titre VARCHAR(150) NOT NULL, difficulte VARCHAR(30) NOT NULL, xp INT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO _yq_word VALUES
('Relever le défi sportif quotidien', 'Moyenne', 70),
('Adopter une bonne hydratation', 'Moyenne', 70),
('Prendre soin de son bien-être mental', 'Moyenne', 70),
('Préparer un petit-déjeuner équilibré', 'Moyenne', 70),
('Améliorer son sommeil', 'Moyenne', 70),
('Une journée sans sédentarité', 'Difficile', 110),
('Organiser une séance de sport en groupe', 'Difficile', 110),
('Préparer un repas équilibré', 'Moyenne', 70),
('Faire une séance de marche', 'Facile', 40),
('Faire une séance de renforcement musculaire', 'Moyenne', 70),
('Préparer une boisson saine', 'Moyenne', 70),
('Réduire le temps passé devant les écrans', 'Facile', 40),
('Faire une pause active pendant les études', 'Moyenne', 70),
('Réaliser une séance de vélo', 'Moyenne', 70),
('Prendre soin de son dos', 'Moyenne', 70),
('Préparer une salade de fruits', 'Moyenne', 70),
('Faire une routine de relaxation', 'Moyenne', 70),
('Améliorer son équilibre alimentaire', 'Moyenne', 70),
('Organiser une journée bien-être', 'Difficile', 110),
('Faire une séance de natation', 'Moyenne', 70),
('Créer une routine matinale saine', 'Moyenne', 70),
('Composer un goûter équilibré', 'Moyenne', 70),
('Faire une séance de yoga doux', 'Moyenne', 70),
('Explorer un parcours de marche en nature', 'Moyenne', 70),
('Pratiquer la course en intervalles adaptée', 'Difficile', 110),
('Préparer un dîner riche en légumes', 'Moyenne', 70),
('Améliorer sa posture au quotidien', 'Moyenne', 70),
('Organiser une pause numérique en soirée', 'Difficile', 110),
('Développer sa concentration avec la lecture', 'Moyenne', 70),
('Découvrir des exercices d’équilibre', 'Moyenne', 70),
('Faire une séance de danse active', 'Moyenne', 70),
('Préparer un smoothie sans sucre ajouté', 'Moyenne', 70),
('Faire une séance de mobilité des hanches', 'Moyenne', 70),
('Construire une routine de respiration consciente', 'Moyenne', 70),
('Faire un circuit de renforcement du haut du corps', 'Difficile', 110),
('Planifier des repas équilibrés pour la semaine', 'Difficile', 110),
('Faire une randonnée accessible', 'Difficile', 110),
('Prendre soin de ses poignets et de ses mains', 'Moyenne', 70),
('Préparer un déjeuner à emporter équilibré', 'Moyenne', 70),
('Organiser une séance de récupération après l’effort', 'Difficile', 110),
('Renforcer les jambes en douceur', 'Moyenne', 70),
('Gérer son stress avant un examen', 'Moyenne', 70),
('Faire une routine d’activité physique à la maison', 'Moyenne', 70),
('S’hydrater pendant une sortie active', 'Moyenne', 70),
('Préparer une collation après le sport', 'Moyenne', 70),
('Préparer une soirée favorable au sommeil', 'Moyenne', 70);
DROP TEMPORARY TABLE IF EXISTS _yq_q_supp;
CREATE TEMPORARY TABLE _yq_q_supp ENGINE=InnoDB AS SELECT q.id_quete FROM quete q JOIN _yq_word w ON w.titre = q.titre AND w.difficulte = q.difficulte AND w.xp = q.xp WHERE NOT EXISTS (SELECT 1 FROM programmation p WHERE p.id_quete = q.id_quete) AND NOT EXISTS (SELECT 1 FROM proposition p WHERE p.id_quete = q.id_quete) AND NOT EXISTS (SELECT 1 FROM activite_quete a JOIN realiser r ON r.id_activite = a.id_activite WHERE a.id_quete = q.id_quete);
DELETE a FROM activite_quete a JOIN _yq_q_supp s ON s.id_quete = a.id_quete;
DELETE q FROM quete q JOIN _yq_q_supp s ON s.id_quete = q.id_quete;
-- Les 6 activités du Word ajoutées à l'ancienne quête « Préparer une salade saine » (sans réalisation).
DELETE a FROM activite_quete a JOIN quete q ON q.id_quete = a.id_quete WHERE q.titre = 'Préparer une salade saine' AND a.nom IN ('Laver la laitue', 'Couper les tomates', 'Couper le concombre', 'Râper les carottes', 'Ajouter l''huile d''olive', 'Mélanger les ingrédients') AND a.description IS NOT NULL AND NOT EXISTS (SELECT 1 FROM realiser r WHERE r.id_activite = a.id_activite);
