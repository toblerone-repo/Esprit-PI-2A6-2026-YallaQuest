-- 4) Aucune quête sans activité : 3 activités par quête vide, choisies selon le thème du titre
--    (sinon selon sa compétence). Quantités : x1 Facile, x1,5 Moyenne, x2 Difficile. Rejouable.
SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS _yq_modele;
CREATE TEMPORARY TABLE _yq_modele (
  famille VARCHAR(20) NOT NULL, ordre TINYINT NOT NULL, nom VARCHAR(150) NOT NULL, description TEXT NOT NULL,
  type_nom VARCHAR(100) NOT NULL, type_unite VARCHAR(50) NOT NULL, quantite DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO _yq_modele VALUES
('course',1,'S’échauffer en marchant','Marcher d’un bon pas pour préparer le corps à la course.','Marche','minutes',5),
('course',2,'Courir à allure confortable','Courir à un rythme qui permet encore de parler.','Course','km',2),
('course',3,'S’étirer après la course','Étirer doucement mollets et cuisses, sans forcer.','Étirement','minutes',5),
('marche',1,'Préparer une tenue confortable','Choisir des chaussures adaptées et une bouteille d’eau.','Hydratation','verres',1),
('marche',2,'Marcher à allure régulière','Marcher d’un pas soutenu mais confortable.','Marche','minutes',20),
('marche',3,'Revenir au calme','Ralentir puis étirer légèrement les jambes.','Étirement','minutes',5),
('velo',1,'Vérifier le vélo et le casque','Contrôler les freins, les pneus et porter un casque.','Étirement','minutes',3),
('velo',2,'Pédaler sur un parcours sûr','Rouler à une intensité adaptée à son niveau.','Vélo','km',5),
('velo',3,'Récupérer et s’hydrater','Boire de l’eau et étirer les jambes.','Hydratation','verres',1),
('natation',1,'S’échauffer hors de l’eau','Mobiliser épaules et chevilles avant d’entrer dans l’eau.','Étirement','minutes',5),
('natation',2,'Nager à rythme régulier','Enchaîner les longueurs en respectant des pauses.','Natation','longueurs',10),
('natation',3,'S’étirer après la nage','Relâcher les épaules et le dos.','Étirement','minutes',5),
('yoga',1,'Préparer un espace calme','Dérouler un tapis dans un endroit dégagé.','Méditation','minutes',2),
('yoga',2,'Enchaîner des postures douces','Suivre une séance de yoga adaptée à son niveau.','Yoga','minutes',15),
('yoga',3,'Étirements de fin de séance','Maintenir quelques étirements sans douleur.','Étirement','minutes',5),
('meditation',1,'S’installer confortablement','Choisir un endroit calme et couper les notifications.','Méditation','minutes',2),
('meditation',2,'Méditer en suivant sa respiration','Revenir doucement au souffle à chaque distraction.','Méditation','minutes',10),
('meditation',3,'Noter son ressenti','Écrire quelques lignes sur son état après la séance.','Écriture','lignes',3),
('lecture',1,'Choisir un livre et un endroit calme','Préparer un moment de lecture sans écran.','Méditation','minutes',2),
('lecture',2,'Lire attentivement','Lire à son rythme en restant concentré.','Lecture','pages',15),
('lecture',3,'Résumer ce qui a été lu','Noter les idées importantes.','Écriture','lignes',5),
('cuisine',1,'Laver et préparer les ingrédients','Nettoyer et découper les aliments frais.','Préparation alimentaire','grammes',200),
('cuisine',2,'Cuisiner la recette','Préparer le plat en limitant sucre, sel et matières grasses.','Préparation alimentaire','grammes',300),
('cuisine',3,'Boire un verre d’eau avec le repas','Accompagner le repas d’eau plutôt que d’une boisson sucrée.','Hydratation','verres',1),
('hydratation',1,'Préparer une gourde','Remplir une gourde et la garder à portée de main.','Hydratation','verres',1),
('hydratation',2,'Boire régulièrement','Boire de l’eau à intervalles réguliers au cours de la journée.','Hydratation','verres',6),
('hydratation',3,'Noter sa consommation','Écrire le nombre de verres bus dans la journée.','Écriture','lignes',1),
('sommeil',1,'Éteindre les écrans','Arrêter les écrans avant de se coucher.','Méditation','minutes',30),
('sommeil',2,'Faire une relaxation du soir','Respirer lentement pour préparer le sommeil.','Méditation','minutes',10),
('sommeil',3,'Lire quelques pages au lit','Lire un livre papier avant de dormir.','Lecture','pages',10),
('danse',1,'Choisir une musique entraînante','Préparer quelques morceaux et dégager l’espace.','Étirement','minutes',3),
('danse',2,'Danser à son rythme','Enchaîner des pas simples en gardant une intensité confortable.','Marche','minutes',15),
('danse',3,'Revenir au calme en musique','Ralentir les mouvements et respirer tranquillement.','Étirement','minutes',5),
('force',1,'S’échauffer','Mobiliser les articulations et monter doucement en température.','Étirement','minutes',5),
('force',2,'Enchaîner les exercices de renforcement','Réaliser les mouvements en contrôlant la posture.','Renforcement','répétitions',30),
('force',3,'S’étirer après l’effort','Relâcher les muscles sollicités.','Étirement','minutes',5);

DROP TEMPORARY TABLE IF EXISTS _yq_vides;
CREATE TEMPORARY TABLE _yq_vides ENGINE=InnoDB AS
SELECT q.id_quete,
       CASE WHEN q.difficulte = 'Difficile' THEN 2 WHEN q.difficulte = 'Moyenne' THEN 1.5 ELSE 1 END AS facteur,
       CASE
         WHEN LOWER(q.titre) REGEXP 'danse|zumba|chorégraph|choregraph' THEN 'danse'
         WHEN LOWER(q.titre) REGEXP 'corde à sauter|corde a sauter|burpee|hiit' THEN 'force'
         WHEN LOWER(q.titre) REGEXP 'cour|footing|10 ?km|sprint|fractionn|interval' THEN 'course'
         WHEN LOWER(q.titre) REGEXP 'vélo|velo|pédal' THEN 'velo'
         WHEN LOWER(q.titre) REGEXP 'nag|piscine|natation' THEN 'natation'
         WHEN LOWER(q.titre) REGEXP 'march|balade|randonn|promenade|escalier|pas ' THEN 'marche'
         WHEN LOWER(q.titre) REGEXP 'yoga|équilibre|equilibre|étir|etir|souplesse|mobilit|dos|posture|hanche' THEN 'yoga'
         WHEN LOWER(q.titre) REGEXP 'sommeil|dormir|coucher|nuit' THEN 'sommeil'
         WHEN LOWER(q.titre) REGEXP 'lecture|lire|livre|apprendre|mots|langue' THEN 'lecture'
         WHEN LOWER(q.titre) REGEXP 'médit|medit|respir|calme|stress|zen|gratitude|écran|ecran' THEN 'meditation'
         WHEN LOWER(q.titre) REGEXP 'eau|hydrat|soda|boire|boisson' THEN 'hydratation'
         WHEN LOWER(q.titre) REGEXP 'salade|cuisin|repas|recette|déjeuner|dejeuner|dîner|diner|smoothie|soupe|chorba|couscous|mechouia|méchouia|fruit|légume|legume|sucre|collation|goûter' THEN 'cuisine'
         WHEN LOWER(q.titre) REGEXP 'pompe|squat|gainage|abdo|muscu|renfor|traction|force|planche' THEN 'force'
         WHEN q.id_competence = (SELECT MIN(id_competence) FROM competence WHERE nom = 'Endurance') THEN 'marche'
         WHEN q.id_competence = (SELECT MIN(id_competence) FROM competence WHERE nom = 'Focus') THEN 'meditation'
         WHEN q.id_competence = (SELECT MIN(id_competence) FROM competence WHERE nom = 'Force') THEN 'force'
         WHEN q.id_competence = (SELECT MIN(id_competence) FROM competence WHERE nom = 'Mobilité') THEN 'yoga'
         ELSE 'cuisine'
       END AS famille
FROM quete q
WHERE NOT EXISTS (SELECT 1 FROM activite_quete a WHERE a.id_quete = q.id_quete);

INSERT INTO activite_quete (nom, description, quantite, id_quete, id_type_act)
SELECT m.nom, m.description, ROUND(m.quantite * v.facteur), v.id_quete,
       (SELECT MIN(t.id_type_act) FROM type_act t WHERE t.nom COLLATE utf8mb4_unicode_ci = m.type_nom AND t.unite_mesure COLLATE utf8mb4_unicode_ci = m.type_unite)
FROM _yq_vides v JOIN _yq_modele m ON m.famille = v.famille COLLATE utf8mb4_unicode_ci
ORDER BY v.id_quete, m.ordre;

-- Contrôle : doit renvoyer 0.
SELECT COUNT(*) AS quetes_sans_activite FROM quete q WHERE NOT EXISTS (SELECT 1 FROM activite_quete a WHERE a.id_quete = q.id_quete);
