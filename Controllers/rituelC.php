<?php
// Darine : CRUD des rituels d'éveil des totems. Sécurité reprise de Houssem.
/* =====================================================================
   Un rituel = une épreuve webcam (un exercice + un objectif) qui éveille un totem.
   L'exercice est vérifié dans le navigateur par MoveNet (TensorFlow.js) :
   Views/js/rituel-regles.js compte les répétitions (ou les secondes).
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/rituel.php';
require_once __DIR__ . '/../Models/tentativeRituel.php';

class RituelC {

    // Exercices reconnus par la webcam. 'unite' : ce que compte l'objectif.
    // Chaque exercice a sa règle de détection dans Views/js/rituel-regles.js :
    //   squats        : angle du genou (hanche-genou-cheville) descend sous ~100°, puis remonte au-dessus de ~160°
    //   jumping_jacks : bras au-dessus de la tête + pieds écartés, puis bras baissés + pieds joints
    //   posture_t     : bras tendus à l'horizontale (jambes ignorées), chronomètre tant que la posture tient
    // Ajouter un exercice = écrire sa règle en JS + une ligne ici.
    const EXERCICES = [
        'squats'        => ['libelle' => 'Squats',             'unite' => 'répétitions', 'max' => 100],
        'jumping_jacks' => ['libelle' => 'Jumping jacks',      'unite' => 'répétitions', 'max' => 100],
        'posture_t'     => ['libelle' => 'Posture en T (bras tendus)', 'unite' => 'secondes', 'max' => 300],
    ];

    private static function erreurSql(Exception $e) {
        error_log('SQL rituel : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    // [DARINE · RECHERCHE] Recherche facultative dans le nom du totem ou de la compétence.
    // $filtres['competence'] : id de la compétence du totem ; $filtres['exercice'] : clé de EXERCICES ; vide = tous.
    public function listRituels($recherche = '', array $filtres = []) {
        $params = [];
        $conditions = [];
        $recherche = trim((string) $recherche);
        if ($recherche !== '') {
            $condition = "t.nom LIKE :q1 OR c.nom LIKE :q2 OR r.consigne LIKE :q3";
            $motif = '%' . addcslashes($recherche, '%_\\') . '%';
            $params = ['q1' => $motif, 'q2' => $motif, 'q3' => $motif];
            if (ctype_digit($recherche)) {
                $condition .= " OR r.id_rituel = :id";
                $params['id'] = (int) $recherche;
            }
            $conditions[] = "($condition)";
        }
        if ((int) ($filtres['competence'] ?? 0) > 0) {
            $conditions[] = "c.id_competence = :competence";
            $params['competence'] = (int) $filtres['competence'];
        }
        if (isset(self::EXERCICES[$filtres['exercice'] ?? ''])) {
            $conditions[] = "r.exercice = :exercice";
            $params['exercice'] = $filtres['exercice'];
        }
        $where = $conditions ? " WHERE " . implode(" AND ", $conditions) : '';
        $sql = "SELECT r.*, t.nom AS nom_totem, t.visuel AS visuel_totem, t.seuil, c.nom AS nom_competence
                FROM rituel r
                JOIN totem t ON t.id_totem = r.id_totem
                LEFT JOIN competence c ON c.id_competence = t.id_competence"
             . $where
             . " ORDER BY r.id_rituel ASC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function getRituel($id) {
        try {
            $query = config::getConnexion()->prepare("SELECT * FROM rituel WHERE id_rituel = :id");
            $query->execute(['id' => $id]);
            return $query->fetch(); //false si introuvable
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Paramètres communs à l'ajout et à la modification.
    private static function parametres(Rituel $rituel): array {
        return [
            'id_totem' => $rituel->getIdTotem(),
            'consigne' => $rituel->getConsigne(),
            'exercice' => $rituel->getExercice(),
            'objectif' => $rituel->getObjectif(),
        ];
    }

    public function addRituel(Rituel $rituel) {
        $sql = "INSERT INTO rituel (id_rituel, id_totem, consigne, exercice, objectif)
                VALUES (NULL, :id_totem, :consigne, :exercice, :objectif)";
        try {
            config::getConnexion()->prepare($sql)->execute(self::parametres($rituel));
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function updateRituel(Rituel $rituel) {
        $sql = "UPDATE rituel SET id_totem = :id_totem, consigne = :consigne,
                exercice = :exercice, objectif = :objectif
                WHERE id_rituel = :id";
        try {
            config::getConnexion()->prepare($sql)->execute(self::parametres($rituel) + ['id' => $rituel->getId()]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Les tentatives du rituel sont supprimées avec lui (ON DELETE CASCADE).
    public function deleteRituel($id) {
        try {
            $query = config::getConnexion()->prepare("DELETE FROM rituel WHERE id_rituel = :id");
            $query->bindValue(':id', $id, PDO::PARAM_INT);
            $query->execute();
            return $query->rowCount();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Totems qui n'ont pas encore de rituel (un seul rituel par totem),
    // plus le totem du rituel en cours de modification.
    public function totemsDisponibles($idRituel = null) {
        $sql = "SELECT t.id_totem, t.nom, c.nom AS nom_competence
                FROM totem t
                LEFT JOIN competence c ON c.id_competence = t.id_competence
                LEFT JOIN rituel r ON r.id_totem = t.id_totem
                WHERE r.id_rituel IS NULL";
        $params = [];
        if ($idRituel !== null) {
            $sql .= " OR r.id_rituel = :id";
            $params['id'] = $idRituel;
        }
        $sql .= " ORDER BY t.nom ASC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Contrôle de saisie côté serveur.
    public function verifierRituel(array $data, $id = null) {
        $errors = [];
        $idTotem = (string) ($data['id_totem'] ?? '');
        $consigne = trim((string) ($data['consigne'] ?? ''));
        $exercice = (string) ($data['exercice'] ?? '');
        $objectif = trim((string) ($data['objectif'] ?? ''));

        $disponibles = array_map('intval', array_column($this->totemsDisponibles($id), 'id_totem'));
        if ($idTotem === '' || !ctype_digit($idTotem)) {
            $errors['id_totem'] = "Choisis un totem.";
        } elseif (!in_array((int) $idTotem, $disponibles, true)) {
            $errors['id_totem'] = "Ce totem n'existe pas ou a déjà un rituel.";
        }

        if ($consigne === '') {
            $errors['consigne'] = "La consigne est obligatoire.";
        } elseif (mb_strlen($consigne) < 10 || mb_strlen($consigne) > 255) {
            $errors['consigne'] = "La consigne doit faire entre 10 et 255 caractères.";
        }

        if (!isset(self::EXERCICES[$exercice])) {
            $errors['exercice'] = "Choisis un exercice.";
        }
        if ($objectif === '' || !ctype_digit($objectif) || (int) $objectif < 1) {
            $errors['objectif'] = "L'objectif doit être un nombre entier positif.";
        } elseif (isset(self::EXERCICES[$exercice]) && (int) $objectif > self::EXERCICES[$exercice]['max']) {
            $errors['objectif'] = "L'objectif ne doit pas dépasser " . self::EXERCICES[$exercice]['max'] . ' '
                . self::EXERCICES[$exercice]['unite'] . '.';
        }

        return $errors;
    }

    // [DARINE · STATISTIQUES] En haut de la liste des rituels (back-office) :
    // taux de réussite de toutes les tentatives, et le rituel le plus difficile
    // (taux de réussite le plus bas parmi les rituels déjà tentés).
    public function statistiques() {
        $sql = "SELECT t.nom AS nom_totem,
                       COUNT(tr.id_tentative) AS nb,
                       SUM(tr.statut = 'reussie') AS nb_reussies
                FROM rituel r
                JOIN totem t ON t.id_totem = r.id_totem
                JOIN tentative_rituel tr ON tr.id_rituel = r.id_rituel
                GROUP BY r.id_rituel, t.nom
                ORDER BY SUM(tr.statut = 'reussie') / COUNT(tr.id_tentative) ASC, nb DESC";
        try {
            $lignes = config::getConnexion()->query($sql)->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        $nb = array_sum(array_column($lignes, 'nb'));
        return [
            'taux' => $nb > 0 ? (int) round(array_sum(array_column($lignes, 'nb_reussies')) * 100 / $nb) : null,
            'plus_dur' => $lignes[0]['nom_totem'] ?? null,         // la liste commence par le taux le plus bas
        ];
    }

    // Construit l'objet Rituel depuis un formulaire déjà vérifié.
    public static function rituelDepuisPost(array $data, $id = null): Rituel {
        return new Rituel(
            $id,
            (int) $data['id_totem'],
            trim((string) $data['consigne']),
            (string) $data['exercice'],
            (int) $data['objectif']
        );
    }

    // ==============================================================
    // FRONT-OFFICE : état des totems du membre et tentatives
    // ==============================================================

    // États possibles d'un totem pour un membre.
    const VERROUILLE = 'verrouille';   // seuil pas encore atteint
    const PRET = 'pret';               // seuil atteint, rituel à réussir
    const EVEILLE = 'eveille';         // totem obtenu

    // Pour chaque totem : son rituel éventuel et si le membre l'a déjà réussi.
    // Renvoie [id_totem => ['id_rituel' => ... ou null, 'reussi' => bool]].
    public function rituelsUtilisateur($idUtilisateur) {
        $sql = "SELECT t.id_totem, r.id_rituel, MAX(tr.statut = 'reussie') AS reussi,
                       MIN(CASE WHEN tr.statut = 'reussie' THEN tr.date_tentative END) AS date_eveil
                FROM totem t
                LEFT JOIN rituel r ON r.id_totem = t.id_totem
                LEFT JOIN tentative_rituel tr ON tr.id_rituel = r.id_rituel AND tr.id_utilisateur = :id
                GROUP BY t.id_totem, r.id_rituel";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id' => $idUtilisateur]);
            $infos = [];
            foreach ($query->fetchAll() as $ligne) {
                $infos[(int) $ligne['id_totem']] = [
                    'id_rituel' => $ligne['id_rituel'] === null ? null : (int) $ligne['id_rituel'],
                    'reussi' => (bool) $ligne['reussi'],
                    'date_eveil' => $ligne['date_eveil'],   // premier rituel réussi (null si aucun)
                ];
            }
            return $infos;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // État d'un totem à partir de l'XP du membre, du seuil et des infos de rituelsUtilisateur() :
    // seuil pas atteint -> verrouillé ; pas de rituel ou rituel réussi -> éveillé ; sinon -> prêt.
    public static function etatTotem($xp, $seuil, ?array $info) {
        if ((int) $xp < (int) $seuil) {
            return self::VERROUILLE;
        }
        if ($info === null || $info['id_rituel'] === null || $info['reussi']) {
            return self::EVEILLE;
        }
        return self::PRET;
    }

    // Rituel d'un totem tel que le membre le voit : rituel + totem + XP du membre + état.
    // false si le totem n'existe pas ou n'a pas de rituel.
    public function rituelPourMembre($idTotem, $idUtilisateur) {
        $sql = "SELECT r.*, t.nom AS nom_totem, t.visuel AS visuel_totem, t.description AS description_totem,
                       t.seuil, c.nom AS nom_competence, COALESCE(e.xp_c, 0) AS xp_c
                FROM rituel r
                JOIN totem t ON t.id_totem = r.id_totem
                LEFT JOIN competence c ON c.id_competence = t.id_competence
                LEFT JOIN exp_competence e ON e.id_competence = t.id_competence AND e.id_utilisateur = :id_utilisateur
                WHERE r.id_totem = :id_totem";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id_totem' => $idTotem, 'id_utilisateur' => $idUtilisateur]);
            $rituel = $query->fetch();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        if (!$rituel) {
            return false;
        }
        $infos = $this->rituelsUtilisateur($idUtilisateur);
        $rituel['etat'] = self::etatTotem($rituel['xp_c'], $rituel['seuil'], $infos[(int) $idTotem] ?? null);
        return $rituel;
    }

    // Enregistre une tentative. Si elle est réussie, le totem porté est mis à jour tout de suite.
    public function enregistrerTentative(TentativeRituel $tentative) {
        $sql = "INSERT INTO tentative_rituel (id_utilisateur, id_rituel, statut, score)
                VALUES (:id_utilisateur, :id_rituel, :statut, :score)";
        try {
            config::getConnexion()->prepare($sql)->execute([
                'id_utilisateur' => $tentative->getIdUtilisateur(),
                'id_rituel' => $tentative->getIdRituel(),
                'statut' => $tentative->getStatut(),
                'score' => $tentative->getScore(),
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        if ($tentative->getStatut() === 'reussie') {
            require_once __DIR__ . '/totemC.php';
            (new TotemC())->actualiserTotemUtilisateur($tentative->getIdUtilisateur());
        }
    }
}
