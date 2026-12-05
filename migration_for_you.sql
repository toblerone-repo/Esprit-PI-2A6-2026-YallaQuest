-- Exécuter une seule fois sur la base yalla_quest avec les interactions de la communauté déjà installées.
CREATE TABLE preference_publication (
  id_preference INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_utilisateur INT UNSIGNED NOT NULL,
  categorie ENUM('Petite victoire', 'Discussion', 'Conseil') NOT NULL,
  score INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id_preference),
  UNIQUE KEY uq_preference_publication_utilisateur_categorie (id_utilisateur, categorie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les likes existants gardent une catégorie d’intérêt NULL, car ils n’ont pas crédité de points.
ALTER TABLE publication_like
  ADD COLUMN categorie_interet ENUM('Petite victoire', 'Discussion', 'Conseil') DEFAULT NULL;

ALTER TABLE commentaire
  ADD COLUMN jeton_creation CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  ADD UNIQUE KEY uq_commentaire_creation (id_publication, id_utilisateur, jeton_creation);
