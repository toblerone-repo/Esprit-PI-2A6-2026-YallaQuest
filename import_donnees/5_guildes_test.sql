-- YallaQuest · kit de test du module Guildes (idempotent : on peut le relancer sans doublons).
-- Mot de passe de tous les comptes test_* : Demo-Quest-2026 (même hash que demo_chef).
-- Les dates sont relatives à aujourd'hui : relancer le script un autre jour remet les scénarios à l'heure.

SET @hash := (SELECT mot_de_passe_hash FROM utilisateur WHERE pseudo = 'demo_chef');

-- 1) Comptes de test sans guilde ---------------------------------------------------------------
-- test_nouveau    : 0 XP, jamais venu sur Guildes  -> créer une guilde, rejoindre une guilde ouverte, recommandations
-- test_experimente: 1000 XP (niveau 4), compte de 60 jours -> candidature acceptée AUTOMATIQUEMENT aux Lanternes
-- test_debutant   : 150 XP (niveau 2), compte de 5 jours   -> candidature EN ATTENTE, décidée par un officier
INSERT INTO utilisateur (nom, prenom, pseudo, mail, role, statut, mot_de_passe_hash, total_xp, niveau, guilde_premiere_visite)
SELECT 'Test', x.prenom, x.pseudo, x.mail, 'user', 'actif', @hash, x.xp, x.niv, x.visite
FROM (SELECT 'Nouveau' prenom, 'test_nouveau' pseudo, 'test_nouveau@test.yallaquest.test' mail, 0 xp, 1 niv, CAST(NULL AS DATETIME) visite
      UNION ALL SELECT 'Expérimenté', 'test_experimente', 'test_experimente@test.yallaquest.test', 1000, 4, NOW() - INTERVAL 60 DAY
      UNION ALL SELECT 'Débutant', 'test_debutant', 'test_debutant@test.yallaquest.test', 150, 2, NOW() - INTERVAL 5 DAY
      UNION ALL SELECT 'Averti', 'test_averti', 'test_averti@test.yallaquest.test', 200, 2, NOW() - INTERVAL 90 DAY) x
WHERE NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.mail = x.mail);

-- Remise à zéro des trois comptes « sans guilde » (si un test précédent les a fait entrer quelque part).
DELETE a FROM adherer a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
 WHERE u.pseudo IN ('test_nouveau', 'test_experimente', 'test_debutant') AND a.role <> 'chef';
UPDATE utilisateur u SET u.id_guilde = NULL
 WHERE u.pseudo IN ('test_nouveau', 'test_experimente', 'test_debutant')
   AND NOT EXISTS (SELECT 1 FROM adherer a WHERE a.id_utilisateur = u.id_utilisateur);
DELETE c FROM guilde_candidature c JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
 WHERE u.pseudo IN ('test_experimente', 'test_debutant');

-- 2) Inactivité ---------------------------------------------------------------------------------
-- demo_inactif (Lanternes, seuil 14 j) : rien depuis 40 jours -> badge « inactif », averti au prochain passage de la tâche.
UPDATE adherer a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
   SET a.date_adhesion = CURDATE() - INTERVAL 40 DAY, a.date_avertissement = NULL,
       u.guilde_derniere_visite = NOW() - INTERVAL 40 DAY
 WHERE u.pseudo = 'demo_inactif' AND a.id_guilde = 3;
-- test_averti (Faucons, seuil 21 j, délai 7 j, action « retirer ») : averti il y a 10 jours -> retiré par la tâche.
INSERT INTO adherer (id_guilde, id_utilisateur, role, date_adhesion, date_avertissement)
SELECT 4, u.id_utilisateur, 'membre', CURDATE() - INTERVAL 60 DAY, NOW() - INTERVAL 10 DAY
FROM utilisateur u WHERE u.pseudo = 'test_averti'
  AND NOT EXISTS (SELECT 1 FROM adherer a WHERE a.id_utilisateur = u.id_utilisateur);
UPDATE adherer a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
   SET a.date_avertissement = NOW() - INTERVAL 10 DAY, u.id_guilde = 4, u.guilde_derniere_visite = NOW() - INTERVAL 60 DAY
 WHERE u.pseudo = 'test_averti';

-- 3) Propositions et votes aux Lanternes --------------------------------------------------------
-- Trois quêtes officielles : une proposition ouverte (5 jours), une adoptée hier, une rejetée hier.
SET @q1 := (SELECT id_quete FROM quete WHERE titre LIKE '%yoga%' ORDER BY id_quete DESC LIMIT 1);
SET @q2 := (SELECT id_quete FROM quete WHERE titre LIKE '%marche%' ORDER BY id_quete DESC LIMIT 1);
SET @q3 := (SELECT id_quete FROM quete WHERE titre LIKE '%lecture%' ORDER BY id_quete DESC LIMIT 1);
INSERT INTO proposition (date_proposition, date_limite_vote, id_guilde, id_quete)
SELECT x.d1, x.d2, 3, x.q FROM (
    SELECT CURDATE() - INTERVAL 1 DAY d1, CURDATE() + INTERVAL 5 DAY d2, @q1 q
    UNION ALL SELECT CURDATE() - INTERVAL 6 DAY, CURDATE() - INTERVAL 1 DAY, @q2
    UNION ALL SELECT CURDATE() - INTERVAL 6 DAY, CURDATE() - INTERVAL 1 DAY, @q3) x
WHERE x.q IS NOT NULL AND NOT EXISTS (SELECT 1 FROM proposition p WHERE p.id_guilde = 3 AND p.id_quete = x.q);
UPDATE proposition SET date_proposition = CURDATE() - INTERVAL 1 DAY, date_limite_vote = CURDATE() + INTERVAL 5 DAY WHERE id_guilde = 3 AND id_quete = @q1;
UPDATE proposition SET date_proposition = CURDATE() - INTERVAL 6 DAY, date_limite_vote = CURDATE() - INTERVAL 1 DAY WHERE id_guilde = 3 AND id_quete IN (@q2, @q3);

SET @p1 := (SELECT id_proposition FROM proposition WHERE id_guilde = 3 AND id_quete = @q1 LIMIT 1);
SET @p2 := (SELECT id_proposition FROM proposition WHERE id_guilde = 3 AND id_quete = @q2 LIMIT 1);
SET @p3 := (SELECT id_proposition FROM proposition WHERE id_guilde = 3 AND id_quete = @q3 LIMIT 1);
-- Votes : demo_chef et demo_membre ne votent PAS sur la proposition ouverte (à faire pendant le test).
INSERT IGNORE INTO voter (date_vote, id_proposition, id_utilisateur, reponse_vote)
SELECT CURDATE() - INTERVAL 1 DAY, v.p, u.id_utilisateur, v.r
FROM (SELECT @p1 p, 'demo_officier' ps, 'pour' r UNION ALL SELECT @p1, 'demo_yasmine10', 'pour'
      UNION ALL SELECT @p1, 'demo_anis11', 'contre'
      UNION ALL SELECT @p2, 'demo_officier', 'pour' UNION ALL SELECT @p2, 'demo_rim12', 'pour'
      UNION ALL SELECT @p2, 'demo_tarek13', 'pour' UNION ALL SELECT @p2, 'demo_olfa14', 'contre'
      UNION ALL SELECT @p3, 'demo_bilel15', 'contre' UNION ALL SELECT @p3, 'demo_sarra16', 'contre'
      UNION ALL SELECT @p3, 'demo_nizar17', 'pour') v
JOIN utilisateur u ON u.pseudo = v.ps
WHERE v.p IS NOT NULL;

-- 4) Événements entre guildes (titres préfixés « [Test] ») --------------------------------------
DELETE p FROM guilde_participation p JOIN guilde_evenement e ON e.id_evenement = p.id_evenement WHERE e.titre LIKE '[Test]%';
DELETE j FROM guilde_journal j WHERE j.type IN ('evenement', 'victoire') AND j.reference IN (SELECT id FROM (SELECT CAST(id_evenement AS CHAR) id FROM guilde_evenement WHERE titre LIKE '[Test]%') t);
DELETE FROM guilde_evenement WHERE titre LIKE '[Test]%';

SET @chef3 := (SELECT id_utilisateur FROM utilisateur WHERE pseudo = 'demo_chef');
SET @chef4 := (SELECT id_utilisateur FROM utilisateur WHERE pseudo = 'demo_rival');
SET @chef7 := (SELECT id_utilisateur FROM adherer WHERE id_guilde = 7 AND role = 'chef' LIMIT 1);
SET @chef9 := (SELECT id_utilisateur FROM adherer WHERE id_guilde = 9 AND role = 'chef' LIMIT 1);
SET @j0 := CURDATE() + INTERVAL 18 HOUR;   -- aujourd'hui 18 h

INSERT INTO guilde_evenement (id_guilde, id_adversaire, id_createur, titre, description, date_debut, date_fin, statut, date_creation) VALUES
 -- A. défi reçu par les Lanternes, à accepter ou refuser par demo_chef / demo_officier
 (9, 3, @chef9, '[Test] Défi des Jasmins', 'Le plus de quêtes validées en deux jours.', @j0 + INTERVAL 4 DAY, @j0 + INTERVAL 6 DAY, 'propose', NOW()),
 -- B. défi accepté à venir : RSVP possible des deux côtés
 (3, 4, @chef3, '[Test] Lanternes contre Faucons', 'Trois jours de quêtes, chaque membre inscrit compte.', @j0 + INTERVAL 3 DAY, @j0 + INTERVAL 5 DAY, 'accepte', NOW() - INTERVAL 1 DAY),
 -- C. commence dans moins de 24 h : la tâche envoie les rappels aux inscrits
 (3, 7, @chef3, '[Test] Rappel : Lanternes contre Étoiles', 'Défi qui commence demain.', NOW() + INTERVAL 20 HOUR, NOW() + INTERVAL 2 DAY, 'accepte', NOW() - INTERVAL 2 DAY),
 -- D. défi jamais accepté dont le début est passé : la tâche l'annule
 (7, 3, @chef7, '[Test] Défi sans réponse des Étoiles', 'Personne n’a répondu à temps.', NOW() - INTERVAL 1 HOUR, NOW() + INTERVAL 1 DAY, 'propose', NOW() - INTERVAL 3 DAY),
 -- E. défi terminé : la tâche calcule les scores, désigne le vainqueur (+50 XP) et crédite les présents (+20 XP)
 (3, 4, @chef3, '[Test] Défi terminé à clôturer', 'Les Lanternes ont publié plus de messages.', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 HOUR, 'accepte', NOW() - INTERVAL 4 DAY);

SET @eB := (SELECT id_evenement FROM guilde_evenement WHERE titre = '[Test] Lanternes contre Faucons');
SET @eC := (SELECT id_evenement FROM guilde_evenement WHERE titre = '[Test] Rappel : Lanternes contre Étoiles');
SET @eE := (SELECT id_evenement FROM guilde_evenement WHERE titre = '[Test] Défi terminé à clôturer');
INSERT IGNORE INTO guilde_participation (id_evenement, id_utilisateur, id_guilde, reponse, rappel_envoye)
SELECT x.e, u.id_utilisateur, x.g, x.r, 0
FROM (SELECT @eB e, 'demo_officier' ps, 3 g, 'oui' r UNION ALL SELECT @eB, 'demo_emna18', 4, 'oui'
      UNION ALL SELECT @eC, 'demo_chef', 3, 'oui' UNION ALL SELECT @eC, 'demo_membre', 3, 'peut_etre'
      UNION ALL SELECT @eE, 'demo_chef', 3, 'oui' UNION ALL SELECT @eE, 'demo_officier', 3, 'oui'
      UNION ALL SELECT @eE, 'demo_rival', 4, 'oui' UNION ALL SELECT @eE, 'demo_emna18', 4, 'peut_etre') x
JOIN utilisateur u ON u.pseudo = x.ps;

-- 5) Messages de guilde pendant le défi E (ils font le score : Lanternes > Faucons) --------------
INSERT IGNORE INTO guilde_journal (id_guilde, id_utilisateur, type, reference, titre, contenu, xp_base, xp, date_journal)
SELECT x.g, u.id_utilisateur, 'message', x.ref, NULL, x.c, 2, 2, NOW() - INTERVAL x.h HOUR
FROM (SELECT 3 g, 'demo_chef' ps, 'test-kit-1' ref, 'On garde le rythme, encore une quête ce soir !' c, 30 h
      UNION ALL SELECT 3, 'demo_officier', 'test-kit-2', 'Marche faite, je passe à la séance d’étirements.', 26
      UNION ALL SELECT 3, 'demo_chef', 'test-kit-3', 'Bravo à tous, on mène le défi.', 20
      UNION ALL SELECT 4, 'demo_rival', 'test-kit-4', 'Les Faucons ne lâchent rien !', 25) x
JOIN utilisateur u ON u.pseudo = x.ps
WHERE NOT EXISTS (SELECT 1 FROM guilde_journal j WHERE j.id_utilisateur = u.id_utilisateur AND j.type = 'message' AND j.reference = x.ref);

-- Contrôle
SELECT (SELECT COUNT(*) FROM utilisateur WHERE mail LIKE '%@test.yallaquest.test') AS comptes_test,
       (SELECT COUNT(*) FROM guilde_evenement WHERE titre LIKE '[Test]%') AS evenements_test,
       (SELECT COUNT(*) FROM proposition WHERE id_guilde = 3 AND id_quete IN (@q1, @q2, @q3)) AS propositions_test,
       (SELECT COUNT(*) FROM adherer WHERE id_guilde = 3) AS membres_lanternes;
