<?php
// Eya : journal d'activité. Réalisations des membres (table realiser), progression et validation des quêtes.
/* =====================================================================
   FRONT-OFFICE (l'identifiant du membre vient TOUJOURS de $_SESSION, jamais du formulaire)
   $realiserC->journalMembre($idU)                       -> quêtes en cours du membre + leurs activités
   $realiserC->ajouterRealisation($realisation)          -> code résultat (voir MESSAGES)
   $realiserC->modifierRealisation($realisation)         -> code résultat
   $realiserC->supprimerRealisation($idU, $idActivite)   -> code résultat
   $realiserC->validerQuete($idU, $idProgrammation)      -> code résultat
   $realiserC->progressionMembre($idU)                   -> progression par programmation (JSON pour la page Quêtes)

   BACK-OFFICE (consultation seulement)
   $realiserC->dernieresRealisations($limite, $decalage) / compterRealisations()
   $realiserC->avancementMembres($recherche, $etat, $limite, $decalage) / compterAvancement($recherche, $etat)

   Règles :
   - Une quête est « en cours » tant que programmation.date_fin >= CURDATE() (même règle que
     ProgrammationQueteC::readProgrammation du module Quêtes). Après, elle disparaît du journal
     et plus rien ne peut être réalisé, modifié ou supprimé pour elle. Rien n'est supprimé en base.
   - Une réalisation compte pour une programmation si sa date_validation est comprise entre
     date_debut et date_fin de cette programmation : une quête programmée à nouveau plus tard
     repart de 0 % et ne peut pas être validée (ni rapporter l'XP) avec les anciennes réalisations.
   - progression = activités terminées / activités de la quête × 100, calculée en SQL.
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/realisation.php';

class RealiserC {

    // Valeurs autorisées pour le ressenti (liste déroulante du journal).
    const RESSENTIS = [
        '1' => '1 - Très dur',
        '2' => '2 - Dur',
        '3' => '3 - Correct',
        '4' => '4 - Bien',
        '5' => '5 - Super',
    ];

    // Messages affichés au membre pour chaque code résultat.
    const MESSAGES = [
        'ajoutee'      => ['succes', "Activité terminée : ta progression a été mise à jour."],
        'modifiee'     => ['succes', "Ta réalisation a été modifiée."],
        'supprimee'    => ['succes', "Réalisation annulée : l'activité est de nouveau en attente."],
        'validee'      => ['succes', "Bravo, la quête est validée !"],
        'validee_xp'   => ['succes', "Bravo, la quête est validée et son XP a été ajoutée à ta compétence !"],
        'doublon'      => ['erreur', "Tu as déjà terminé cette activité."],
        'introuvable'  => ['erreur', "Cette activité ne fait partie d'aucune de tes quêtes en cours."],
        'quete_introuvable' => ['erreur', "Cette quête ne fait pas partie de tes quêtes en cours."],
        'expiree'      => ['erreur', "Cette quête a dépassé sa date de fin : elle ne peut plus être modifiée."],
        'verrouillee'  => ['erreur', "Cette quête est déjà validée : ses réalisations ne peuvent plus être annulées."],
        'pas_realisee' => ['erreur', "Tu n'as pas encore terminé cette activité."],
        'incomplete'   => ['erreur', "Vous devez terminer toutes les activités avant de valider cette quête."],
        'sans_activite'=> ['erreur', "Cette quête ne contient aucune activité : elle ne peut pas être validée."],
        'deja_validee' => ['erreur', "Cette quête est déjà validée."],
        'invalide'     => ['erreur', "Les informations envoyées ne sont pas valides."],
    ];

    // Une réalisation appartient à la programmation p si sa date est dans [date_debut, date_fin].
    const DANS_PERIODE = "r.date_validation BETWEEN p.date_debut AND p.date_fin";

    private static function erreurSql(Exception $e) {
        error_log('SQL journal : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    private static function progression($terminees, $total) {
        return $total > 0 ? (int) floor($terminees * 100 / $total) : 0;
    }

    // ==============================================================
    // FRONT-OFFICE : quêtes en cours et activités du membre
    // ==============================================================

    // Quêtes en cours du membre (non expirées), chacune avec la liste de ses activités
    // et, pour chaque activité, la réalisation du membre si elle existe.
    public function journalMembre($idUtilisateur) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT p.id_programmation, p.id_quete, p.date_debut, p.date_fin, p.statut,
                        q.titre, q.difficulte, q.xp, co.nom AS competence
                 FROM programmation p
                 JOIN quete q ON q.id_quete = p.id_quete
                 LEFT JOIN competence co ON co.id_competence = q.id_competence
                 WHERE p.id_utilisateur = :u AND p.date_fin >= CURDATE()
                 ORDER BY p.date_fin ASC, p.id_programmation ASC"
            );
            $query->execute(['u' => (int) $idUtilisateur]);
            $quetes = [];
            foreach ($query->fetchAll() as $ligne) {
                $ligne['activites'] = [];
                $ligne['total'] = 0;
                $ligne['terminees'] = 0;
                $quetes[(int) $ligne['id_programmation']] = $ligne;
            }
            if (!$quetes) {
                return [];
            }

            $query = $db->prepare(
                "SELECT p.id_programmation, a.id_activite, a.nom, a.quantite, a.description,
                        t.nom AS nom_type, t.unite_mesure,
                        r.ressenti, r.note_preuve, r.date_validation
                 FROM programmation p
                 JOIN activite_quete a ON a.id_quete = p.id_quete
                 JOIN type_act t ON t.id_type_act = a.id_type_act
                 LEFT JOIN realiser r ON r.id_activite = a.id_activite
                                     AND r.id_utilisateur = p.id_utilisateur
                                     AND " . self::DANS_PERIODE . "
                 WHERE p.id_utilisateur = :u AND p.date_fin >= CURDATE()
                 ORDER BY a.id_activite ASC"
            );
            $query->execute(['u' => (int) $idUtilisateur]);
            foreach ($query->fetchAll() as $activite) {
                $id = (int) $activite['id_programmation'];
                $activite['terminee'] = $activite['date_validation'] !== null;
                $quetes[$id]['activites'][] = $activite;
                $quetes[$id]['total']++;
                if ($activite['terminee']) {
                    $quetes[$id]['terminees']++;
                }
            }
        } catch (Exception $e) {
            self::erreurSql($e);
        }

        foreach ($quetes as &$quete) {
            $quete['est_validee'] = $quete['statut'] === 'validee';
            // Une quête validée reste à 100 %, même si une activité lui a été ajoutée ensuite.
            $quete['pourcentage'] = $quete['est_validee'] ? 100 : self::progression($quete['terminees'], $quete['total']);
            $quete['peut_valider'] = !$quete['est_validee'] && $quete['total'] > 0 && $quete['terminees'] === $quete['total'];
        }
        unset($quete);
        return array_values($quetes);
    }

    // Progression de chaque programmation en cours du membre (utilisée par la page Quêtes en JSON).
    public function progressionMembre($idUtilisateur) {
        $resultat = [];
        foreach ($this->journalMembre($idUtilisateur) as $quete) {
            $resultat[] = [
                'id_programmation' => (int) $quete['id_programmation'],
                'total' => $quete['total'],
                'terminees' => $quete['terminees'],
                'pourcentage' => $quete['pourcentage'],
                'statut' => $quete['statut'],
            ];
        }
        return $resultat;
    }

    // Programmation en cours du membre qui contient cette activité (false sinon).
    // Une programmation non validée est préférée si le membre a programmé deux fois la même quête.
    private function contexteActivite($idUtilisateur, $idActivite) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT p.id_programmation, p.date_debut, p.date_fin, p.statut, a.id_activite
                 FROM activite_quete a
                 JOIN programmation p ON p.id_quete = a.id_quete
                 WHERE a.id_activite = :a AND p.id_utilisateur = :u
                   AND p.date_debut <= CURDATE() AND p.date_fin >= CURDATE()
                 ORDER BY (p.statut = 'validee') ASC, p.date_fin DESC
                 LIMIT 1"
            );
            $query->execute(['a' => (int) $idActivite, 'u' => (int) $idUtilisateur]);
            return $query->fetch();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // L'activité existe-t-elle seulement dans une quête expirée du membre ? (message plus précis)
    private function activiteExpiree($idUtilisateur, $idActivite) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT COUNT(*) FROM activite_quete a
                 JOIN programmation p ON p.id_quete = a.id_quete
                 WHERE a.id_activite = :a AND p.id_utilisateur = :u AND p.date_fin < CURDATE()"
            );
            $query->execute(['a' => (int) $idActivite, 'u' => (int) $idUtilisateur]);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    private function getRealisation($idUtilisateur, $idActivite) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM realiser WHERE id_utilisateur = :u AND id_activite = :a");
            $query->execute(['u' => (int) $idUtilisateur, 'a' => (int) $idActivite]);
            return $query->fetch();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    private static function dansPeriode($realisation, $contexte) {
        $date = $realisation['date_validation'] ?? null;
        return $date !== null && $date >= $contexte['date_debut'] && $date <= $contexte['date_fin'];
    }

    // Contrôle de saisie : ressenti parmi RESSENTIS (ou vide), note de 255 caractères au plus.
    public static function verifierSaisie(array $data) {
        $errors = [];
        $ressenti = (string) ($data['ressenti'] ?? '');
        $note = trim((string) ($data['note_preuve'] ?? ''));
        if ($ressenti !== '' && !array_key_exists($ressenti, self::RESSENTIS)) {
            $errors['ressenti'] = "Choisis un ressenti dans la liste.";
        }
        if (mb_strlen($note) > 255) {
            $errors['note_preuve'] = "La note ne doit pas dépasser 255 caractères.";
        }
        return $errors;
    }

    // CREATE : marquer une activité comme terminée (date du jour fixée par le serveur).
    public function ajouterRealisation(Realisation $realisation) {
        $u = $realisation->getIdUtilisateur();
        $a = $realisation->getIdActivite();
        $contexte = $this->contexteActivite($u, $a);
        if (!$contexte) {
            return $this->activiteExpiree($u, $a) ? 'expiree' : 'introuvable';
        }
        if ($contexte['statut'] === 'validee') {
            return 'deja_validee';
        }

        $db = config::getConnexion();
        $existante = $this->getRealisation($u, $a);
        try {
            if ($existante) {
                if (self::dansPeriode($existante, $contexte)) {
                    return 'doublon';
                }
                // La clé primaire (membre, activité) n'autorise qu'une ligne : la réalisation
                // d'une ancienne programmation (terminée) est renouvelée pour la nouvelle.
                $query = $db->prepare(
                    "UPDATE realiser SET ressenti = :ressenti, note_preuve = :note, date_validation = CURDATE()
                     WHERE id_utilisateur = :u AND id_activite = :a"
                );
            } else {
                $query = $db->prepare(
                    "INSERT INTO realiser (id_utilisateur, id_activite, ressenti, date_validation, note_preuve)
                     VALUES (:u, :a, :ressenti, CURDATE(), :note)"
                );
            }
            $query->execute([
                'u' => $u,
                'a' => $a,
                'ressenti' => $realisation->getRessenti(),
                'note' => $realisation->getNotePreuve(),
            ]);
        } catch (PDOException $e) {
            // Code 23000 : clé primaire (membre, activité) déjà présente (double envoi du formulaire).
            if ($e->getCode() == 23000) {
                return 'doublon';
            }
            self::erreurSql($e);
        }
        return 'ajoutee';
    }

    // UPDATE : modifier le ressenti et la note. Autorisé tant que la quête n'est pas expirée,
    // même après validation (cela ne change pas la progression).
    public function modifierRealisation(Realisation $realisation) {
        $u = $realisation->getIdUtilisateur();
        $a = $realisation->getIdActivite();
        $contexte = $this->contexteActivite($u, $a);
        if (!$contexte) {
            return $this->activiteExpiree($u, $a) ? 'expiree' : 'introuvable';
        }
        $existante = $this->getRealisation($u, $a);
        if (!$existante || !self::dansPeriode($existante, $contexte)) {
            return 'pas_realisee';
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "UPDATE realiser SET ressenti = :ressenti, note_preuve = :note
                 WHERE id_utilisateur = :u AND id_activite = :a"
            );
            $query->execute([
                'u' => $u,
                'a' => $a,
                'ressenti' => $realisation->getRessenti(),
                'note' => $realisation->getNotePreuve(),
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        return 'modifiee';
    }

    // DELETE : annuler une réalisation (l'activité revient « en attente »).
    // Refusé si la quête est expirée ou déjà validée (la validation serait faussée).
    public function supprimerRealisation($idUtilisateur, $idActivite) {
        $contexte = $this->contexteActivite($idUtilisateur, $idActivite);
        if (!$contexte) {
            return $this->activiteExpiree($idUtilisateur, $idActivite) ? 'expiree' : 'introuvable';
        }
        if ($contexte['statut'] === 'validee') {
            return 'verrouillee';
        }
        $existante = $this->getRealisation($idUtilisateur, $idActivite);
        if (!$existante || !self::dansPeriode($existante, $contexte)) {
            return 'pas_realisee';
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("DELETE FROM realiser WHERE id_utilisateur = :u AND id_activite = :a");
            $query->execute(['u' => (int) $idUtilisateur, 'a' => (int) $idActivite]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        return 'supprimee';
    }

    // ==============================================================
    // VALIDATION D'UNE QUÊTE (bouton « Valider la quête » du journal)
    // ==============================================================
    // 1. La programmation appartient au membre et n'est pas expirée.
    // 2. Toutes les activités de la quête ont une réalisation du membre dans la période.
    // 3. UPDATE ... AND statut <> 'validee' : une seule validation possible, même en recliquant.
    // 4. Seulement si l'UPDATE a modifié la ligne : XP de la quête ajoutée à sa compétence
    //    avec CompetenceC::ajouterXp() du module Compétences (Darine).
    public function validerQuete($idUtilisateur, $idProgrammation) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT p.id_programmation, p.id_quete, p.date_debut, p.date_fin, p.statut,
                        q.xp, q.id_competence, (p.date_fin < CURDATE()) AS expiree,
                        (SELECT COUNT(*) FROM activite_quete a WHERE a.id_quete = p.id_quete) AS total,
                        (SELECT COUNT(*) FROM realiser r
                           JOIN activite_quete a ON a.id_activite = r.id_activite
                          WHERE a.id_quete = p.id_quete AND r.id_utilisateur = p.id_utilisateur
                            AND " . self::DANS_PERIODE . ") AS terminees
                 FROM programmation p
                 JOIN quete q ON q.id_quete = p.id_quete
                 WHERE p.id_programmation = :id AND p.id_utilisateur = :u"
            );
            $query->execute(['id' => (int) $idProgrammation, 'u' => (int) $idUtilisateur]);
            $prog = $query->fetch();
        } catch (Exception $e) {
            self::erreurSql($e);
        }

        if (!$prog) {
            return 'quete_introuvable';
        }
        if ($prog['statut'] === 'validee') {
            return 'deja_validee';
        }
        if ((int) $prog['expiree'] === 1) {
            return 'expiree';
        }
        if ((int) $prog['total'] === 0) {
            return 'sans_activite';
        }
        if ((int) $prog['terminees'] < (int) $prog['total']) {
            return 'incomplete';
        }

        try {
            // Une seule validation possible (AND statut <> 'validee'), et jamais après la date de fin.
            $req = $db->prepare(
                "UPDATE programmation SET statut = 'validee'
                 WHERE id_programmation = :id AND id_utilisateur = :u
                   AND statut <> 'validee' AND date_fin >= CURDATE()"
            );
            $req->execute(['id' => (int) $idProgrammation, 'u' => (int) $idUtilisateur]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        if ($req->rowCount() !== 1) {
            return 'deja_validee';   // un autre clic a validé la quête juste avant
        }

        // XP : fonction de Darine (Controllers/competenceC.php), présente après l'intégration du module 3.
        $fichierCompetence = __DIR__ . '/competenceC.php';
        if (is_file($fichierCompetence) && is_file(__DIR__ . '/../Models/competence.php')) {
            require_once $fichierCompetence;
            $competenceC = new CompetenceC();
            if ($competenceC->ajouterXp($idUtilisateur, $prog['id_competence'], $prog['xp'])) {
                return 'validee_xp';
            }
            error_log("Journal : XP non ajoutée pour la programmation $idProgrammation.");
        } else {
            error_log("Journal : competenceC.php absent, XP non ajoutée pour la programmation $idProgrammation.");
        }
        return 'validee';
    }

    // ==============================================================
    // BACK-OFFICE : dernières activités terminées (consultation)
    // ==============================================================
    public function compterRealisations() {
        $db = config::getConnexion();
        try {
            return (int) $db->query("SELECT COUNT(*) FROM realiser WHERE date_validation IS NOT NULL")->fetchColumn();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function dernieresRealisations($limite, $decalage) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT u.nom, u.prenom, u.pseudo, a.nom AS nom_activite, a.quantite,
                        q.titre AS titre_quete, t.nom AS nom_type, t.unite_mesure,
                        r.date_validation, r.ressenti, r.note_preuve
                 FROM realiser r
                 JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                 JOIN activite_quete a ON a.id_activite = r.id_activite
                 JOIN quete q ON q.id_quete = a.id_quete
                 JOIN type_act t ON t.id_type_act = a.id_type_act
                 WHERE r.date_validation IS NOT NULL
                 ORDER BY r.date_validation DESC, u.nom ASC, a.id_activite DESC
                 LIMIT :limite OFFSET :decalage"
            );
            $query->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $query->bindValue(':decalage', (int) $decalage, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // ==============================================================
    // BACK-OFFICE : avancement des membres (consultation)
    // ==============================================================
    // etat : 'validee', 'expiree' (date de fin dépassée sans validation), 'a_valider' (100 %), 'en_cours'.
    const ETATS = [
        'en_cours'  => 'En cours',
        'a_valider' => 'À valider',
        'validee'   => 'Validée',
        'expiree'   => 'Expirée',
    ];

    private function requeteAvancement($recherche, $etat, &$params) {
        $sql = "SELECT * FROM (
                    SELECT x.*,
                           CASE
                               WHEN x.statut = 'validee' THEN 'validee'
                               WHEN x.date_fin < CURDATE() THEN 'expiree'
                               WHEN x.total > 0 AND x.terminees >= x.total THEN 'a_valider'
                               ELSE 'en_cours'
                           END AS etat
                    FROM (
                        SELECT p.id_programmation, p.date_debut, p.date_fin, p.statut,
                               u.id_utilisateur, u.nom, u.prenom, u.pseudo, q.titre,
                               (SELECT COUNT(*) FROM activite_quete a WHERE a.id_quete = p.id_quete) AS total,
                               (SELECT COUNT(*) FROM realiser r
                                  JOIN activite_quete a ON a.id_activite = r.id_activite
                                 WHERE a.id_quete = p.id_quete AND r.id_utilisateur = p.id_utilisateur
                                   AND " . self::DANS_PERIODE . ") AS terminees
                        FROM programmation p
                        JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur
                        JOIN quete q ON q.id_quete = p.id_quete
                    ) x
                ) y WHERE 1 = 1";
        $params = [];
        if ($recherche !== '') {
            $sql .= " AND (y.nom LIKE :r1 OR y.prenom LIKE :r2 OR y.pseudo LIKE :r3 OR CONCAT(y.prenom, ' ', y.nom) LIKE :r4)";
            for ($i = 1; $i <= 4; $i++) {
                $params["r$i"] = '%' . $recherche . '%';
            }
        }
        if ($etat !== '' && array_key_exists($etat, self::ETATS)) {
            $sql .= " AND y.etat = :etat";
            $params['etat'] = $etat;
        }
        return $sql;
    }

    public function compterAvancement($recherche = '', $etat = '') {
        $params = [];
        $sql = "SELECT COUNT(*) FROM (" . $this->requeteAvancement($recherche, $etat, $params) . ") z";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function avancementMembres($recherche, $etat, $limite, $decalage) {
        $params = [];
        // Les quêtes en cours d'abord, les expirées à la fin (historique).
        $sql = $this->requeteAvancement($recherche, $etat, $params)
             . " ORDER BY (y.etat = 'expiree') ASC, y.date_fin DESC, y.nom ASC, y.prenom ASC
                 LIMIT :limite OFFSET :decalage";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            foreach ($params as $cle => $valeur) {
                $query->bindValue(':' . $cle, $valeur, PDO::PARAM_STR);
            }
            $query->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $query->bindValue(':decalage', (int) $decalage, PDO::PARAM_INT);
            $query->execute();
            $lignes = $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        foreach ($lignes as &$ligne) {
            $ligne['pourcentage'] = $ligne['etat'] === 'validee' ? 100 : self::progression((int) $ligne['terminees'], (int) $ligne['total']);
        }
        unset($ligne);
        return $lignes;
    }
}
