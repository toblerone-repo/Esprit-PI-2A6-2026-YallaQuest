-- 2) Compétences (fichier competences.sql de l'équipe) appliquées PAR NOM.
--    Le fichier d'origine force les identifiants 1 à 5 dans un autre ordre (1 = Nutrition…), alors que la base
--    utilise déjà 1 = Endurance, 2 = Focus, 3 = Force, 4 = Mobilité, 5 = Nutrition, référencés par les quêtes,
--    l'XP des membres et les totems. On garde donc les identifiants et on reprend les descriptions.
SET NAMES utf8mb4;
UPDATE competence SET description = 'Quêtes liées à une alimentation saine et équilibrée.' WHERE nom = 'Nutrition';
UPDATE competence SET description = 'Quêtes visant à améliorer la résistance physique et cardiovasculaire.' WHERE nom = 'Endurance';
UPDATE competence SET description = 'Quêtes favorisant la souplesse, les étirements et la mobilité du corps.' WHERE nom = 'Mobilité';
UPDATE competence SET description = 'Quêtes visant à améliorer la concentration, la relaxation et le bien-être mental.' WHERE nom = 'Focus';
UPDATE competence SET description = 'Quêtes destinées à développer la force et le renforcement musculaire.' WHERE nom = 'Force';
INSERT INTO competence (nom, description)
SELECT n.nom, n.description FROM (
  SELECT 'Nutrition' AS nom, 'Quêtes liées à une alimentation saine et équilibrée.' AS description UNION ALL
  SELECT 'Endurance', 'Quêtes visant à améliorer la résistance physique et cardiovasculaire.' UNION ALL
  SELECT 'Mobilité', 'Quêtes favorisant la souplesse, les étirements et la mobilité du corps.' UNION ALL
  SELECT 'Focus', 'Quêtes visant à améliorer la concentration, la relaxation et le bien-être mental.' UNION ALL
  SELECT 'Force', 'Quêtes destinées à développer la force et le renforcement musculaire.'
) n WHERE NOT EXISTS (SELECT 1 FROM competence c WHERE c.nom = n.nom);
