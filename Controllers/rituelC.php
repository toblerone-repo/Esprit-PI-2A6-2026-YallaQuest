<?php
// Darine : CRUD des rituels d'éveil des totems. Sécurité reprise de Houssem.
/* =====================================================================
   Rituel webcam : vérifié dans le navigateur par MoveNet (TensorFlow.js).
   Rituel photo  : vérifié dans le navigateur par COCO-SSD (TensorFlow.js).
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/rituel.php';
require_once __DIR__ . '/../Models/tentativeRituel.php';

class RituelC {

    const TYPES = ['webcam' => 'Webcam (exercice)', 'photo' => 'Photo (objets)'];

    // Exercices reconnus par la webcam. 'unite' : ce que compte l'objectif.
    // Chaque exercice a sa règle de détection dans le JavaScript du rituel (étape 3) :
    //   squats        : angle du genou (hanche-genou-cheville) descend sous ~100°, puis remonte au-dessus de ~160°
    //   jumping_jacks : bras au-dessus de la tête + pieds écartés, puis bras baissés + pieds joints
    //   posture_t     : bras tendus à l'horizontale (jambes ignorées), chronomètre tant que la posture tient
    // Ajouter un exercice = écrire sa règle en JS + une ligne ici.
    const EXERCICES = [
        'squats'        => ['libelle' => 'Squats',             'unite' => 'répétitions', 'max' => 100],
        'jumping_jacks' => ['libelle' => 'Jumping jacks',      'unite' => 'répétitions', 'max' => 100],
        'posture_t'     => ['libelle' => 'Posture en T (bras tendus)', 'unite' => 'secondes', 'max' => 300],
    ];

    // Objets reconnus par COCO-SSD (nom anglais du modèle => libellé affiché), groupés par thème.
    const OBJETS = [
        'Alimentation' => [
            'broccoli' => 'Brocoli', 'carrot' => 'Carotte', 'apple' => 'Pomme', 'banana' => 'Banane',
            'orange' => 'Orange', 'sandwich' => 'Sandwich', 'bowl' => 'Bol', 'bottle' => 'Bouteille',
            'cup' => 'Tasse', 'fork' => 'Fourchette', 'spoon' => 'Cuillère', 'dining table' => 'Table',
            'pizza' => 'Pizza', 'donut' => 'Donut', 'cake' => 'Gâteau', 'hot dog' => 'Hot-dog',
            'wine glass' => 'Verre à vin',
        ],
        'Concentration' => [
            'book' => 'Livre', 'laptop' => 'Ordinateur portable', 'keyboard' => 'Clavier', 'mouse' => 'Souris',
            'clock' => 'Horloge', 'potted plant' => 'Plante', 'chair' => 'Chaise',
            'cell phone' => 'Téléphone', 'tv' => 'Télévision', 'remote' => 'Télécommande',
        ],
        'Sport' => [
            'sports ball' => 'Ballon', 'bicycle' => 'Vélo', 'skateboard' => 'Skateboard',
            'tennis racket' => 'Raquette', 'frisbee' => 'Frisbee', 'person' => 'Personne',
        ],
    ];

    // Tous les objets à plat : nom anglais => libellé.
    public static function objets(): array {
        return array_merge(...array_values(self::OBJETS));
    }

    // Ligne de la base -> tableau prêt pour les vues (criteres JSON décodé).
    private static function decoder($ligne) {
        if ($ligne && isset($ligne['criteres'])) {
            $ligne['criteres'] = json_decode((string) $ligne['criteres'], true) ?: null;
        }
        return $ligne;
    }

    private static function erreurSql(Exception $e) {
        error_log('SQL rituel : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    // [DARINE · RECHERCHE] Recherche facultative : $recherche dans le nom du totem ou de la compétence,
    // $type ('webcam' ou 'photo').
    public function listRituels($recherche = '', $type = '') {
        $conditions = [];
        $params = [];
        $recherche = trim((string) $recherche);
        if ($recherche !== '') {
            $conditions[] = "(t.nom LIKE :q1 OR c.nom LIKE :q2)";
            $motif = '%' . addcslashes($recherche, '%_\\') . '%';
            $params += ['q1' => $motif, 'q2' => $motif];
        }
        if (isset(self::TYPES[$type])) {
            $conditions[] = "r.type = :type";
            $params['type'] = $type;
        }
        $sql = "SELECT r.*, t.nom AS nom_totem, t.visuel AS visuel_totem, t.seuil, c.nom AS nom_competence
                FROM rituel r
                JOIN totem t ON t.id_totem = r.id_totem
                LEFT JOIN competence c ON c.id_competence = t.id_competence"
             . ($conditions ? " WHERE " . implode(" AND ", $conditions) : "")
             . " ORDER BY r.id_rituel ASC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute($params);
            return array_map([self::class, 'decoder'], $query->fetchAll());
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function getRituel($id) {
        try {
            $query = config::getConnexion()->prepare("SELECT * FROM rituel WHERE id_rituel = :id");
            $query->execute(['id' => $id]);
            return self::decoder($query->fetch()); //false si introuvable
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Paramètres communs à l'ajout et à la modification.
    private static function parametres(Rituel $rituel): array {
        return [
            'id_totem' => $rituel->getIdTotem(),
            'type' => $rituel->getType(),
            'consigne' => $rituel->getConsigne(),
            'exercice' => $rituel->getExercice(),
            'objectif' => $rituel->getObjectif(),
            'criteres' => $rituel->getCriteres() === null ? null : json_encode($rituel->getCriteres(), JSON_UNESCAPED_UNICODE),
        ];
    }

    public function addRituel(Rituel $rituel) {
        $sql = "INSERT INTO rituel (id_rituel, id_totem, type, consigne, exercice, objectif, criteres)
                VALUES (NULL, :id_totem, :type, :consigne, :exercice, :objectif, :criteres)";
        try {
            config::getConnexion()->prepare($sql)->execute(self::parametres($rituel));
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function updateRituel(Rituel $rituel) {
        $sql = "UPDATE rituel SET id_totem = :id_totem, type = :type, consigne = :consigne,
                exercice = :exercice, objectif = :objectif, criteres = :criteres
                WHERE id_rituel = :id";
        try {
            config::getConnexion()->prepare($sql)->execute(self::parametres($rituel) + ['id' => $rituel->getId()]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Les tentatives du rituel sont supprimées avec lui (ON DELETE CASCADE).
    // Les photos encore en attente sont effacées du disque avant.
    public function deleteRituel($id) {
        self::supprimerPreuves("SELECT preuve FROM tentative_rituel WHERE id_rituel = :id AND preuve IS NOT NULL", $id);
        try {
            $query = config::getConnexion()->prepare("DELETE FROM rituel WHERE id_rituel = :id");
            $query->bindValue(':id', $id, PDO::PARAM_INT);
            $query->execute();
            return $query->rowCount();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Efface du disque les photos renvoyées par la requête $sql (paramètre :id).
    // Utilisé avant de supprimer un rituel ou un totem (les tentatives partent en cascade).
    public static function supprimerPreuves(string $sql, $id) {
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id' => $id]);
            foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $fichier) {
                self::supprimerPreuve($fichier);
            }
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Efface une photo de Views/img/rituels/ (nom vérifié : pas de chemin vers un autre dossier).
    public static function supprimerPreuve($fichier) {
        if (is_string($fichier) && preg_match('/^rituel_[a-f0-9]{16}\.(jpg|png|webp)$/', $fichier)) {
            $chemin = self::dossierPreuves() . '/' . $fichier;
            if (is_file($chemin)) {
                unlink($chemin);
            }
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

    // Liste de cases cochées envoyée par le formulaire : garde seulement les objets connus, sans doublon.
    private static function listeObjets($valeur): array {
        if (!is_array($valeur)) {
            return [];
        }
        $connus = self::objets();
        return array_values(array_unique(array_filter($valeur, fn($o) => is_string($o) && isset($connus[$o]))));
    }

    // Contrôle de saisie côté serveur.
    public function verifierRituel(array $data, $id = null) {
        $errors = [];
        $idTotem = (string) ($data['id_totem'] ?? '');
        $type = (string) ($data['type'] ?? '');
        $consigne = trim((string) ($data['consigne'] ?? ''));

        $disponibles = array_map('intval', array_column($this->totemsDisponibles($id), 'id_totem'));
        if ($idTotem === '' || !ctype_digit($idTotem)) {
            $errors['id_totem'] = "Choisis un totem.";
        } elseif (!in_array((int) $idTotem, $disponibles, true)) {
            $errors['id_totem'] = "Ce totem n'existe pas ou a déjà un rituel.";
        }

        if (!isset(self::TYPES[$type])) {
            $errors['type'] = "Choisis le type de rituel.";
        }

        if ($consigne === '') {
            $errors['consigne'] = "La consigne est obligatoire.";
        } elseif (mb_strlen($consigne) < 10 || mb_strlen($consigne) > 255) {
            $errors['consigne'] = "La consigne doit faire entre 10 et 255 caractères.";
        }

        if ($type === 'webcam') {
            $exercice = (string) ($data['exercice'] ?? '');
            $objectif = trim((string) ($data['objectif'] ?? ''));
            if (!isset(self::EXERCICES[$exercice])) {
                $errors['exercice'] = "Choisis un exercice.";
            }
            if ($objectif === '' || !ctype_digit($objectif) || (int) $objectif < 1) {
                $errors['objectif'] = "L'objectif doit être un nombre entier positif.";
            } elseif (isset(self::EXERCICES[$exercice]) && (int) $objectif > self::EXERCICES[$exercice]['max']) {
                $errors['objectif'] = "L'objectif ne doit pas dépasser " . self::EXERCICES[$exercice]['max'] . ' '
                    . self::EXERCICES[$exercice]['unite'] . '.';
            }
        }

        if ($type === 'photo') {
            $requis = self::listeObjets($data['requis'] ?? null);
            $interdits = self::listeObjets($data['interdits'] ?? null);
            $min = trim((string) ($data['min_requis'] ?? ''));
            $min = $min === '' ? '1' : $min; // champ vide : au moins 1 objet
            if (empty($requis)) {
                $errors['requis'] = "Coche au moins un objet requis.";
            }
            if (array_intersect($requis, $interdits)) {
                $errors['interdits'] = "Un objet ne peut pas être à la fois requis et interdit.";
            }
            if ($min === '' || !ctype_digit($min) || (int) $min < 1) {
                $errors['min_requis'] = "Le minimum doit être un nombre entier positif.";
            } elseif (!empty($requis) && (int) $min > count($requis)) {
                $errors['min_requis'] = "Le minimum ne peut pas dépasser le nombre d'objets requis cochés (" . count($requis) . ").";
            }
        }

        return $errors;
    }

    // ==============================================================
    // FRONT-OFFICE : état des totems du membre et tentatives
    // ==============================================================

    // États possibles d'un totem pour un membre.
    const VERROUILLE = 'verrouille';   // seuil pas encore atteint
    const PRET = 'pret';               // seuil atteint, rituel à réussir
    const EN_ATTENTE = 'en_attente';   // photo envoyée, en attente de l'admin
    const EVEILLE = 'eveille';         // totem obtenu

    // Pour chaque totem : son rituel éventuel et ce que le membre en a fait.
    // Renvoie [id_totem => ['id_rituel' => ..., 'reussi' => bool, 'en_attente' => bool]].
    public function rituelsUtilisateur($idUtilisateur) {
        $sql = "SELECT t.id_totem, r.id_rituel,
                       MAX(tr.statut IN ('reussie', 'validee')) AS reussi,
                       MAX(tr.statut = 'en_attente') AS en_attente,
                       -- motif de l'admin si la dernière tentative a été rejetée (sinon NULL)
                       (SELECT IF(d.statut = 'rejetee', COALESCE(d.commentaire_admin, ''), NULL)
                        FROM tentative_rituel d
                        WHERE d.id_rituel = r.id_rituel AND d.id_utilisateur = :id_refus
                        ORDER BY d.id_tentative DESC LIMIT 1) AS dernier_refus
                FROM totem t
                LEFT JOIN rituel r ON r.id_totem = t.id_totem
                LEFT JOIN tentative_rituel tr ON tr.id_rituel = r.id_rituel AND tr.id_utilisateur = :id
                GROUP BY t.id_totem, r.id_rituel";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->execute(['id' => $idUtilisateur, 'id_refus' => $idUtilisateur]);
            $infos = [];
            foreach ($query->fetchAll() as $ligne) {
                $infos[(int) $ligne['id_totem']] = [
                    'id_rituel' => $ligne['id_rituel'] === null ? null : (int) $ligne['id_rituel'],
                    'reussi' => (bool) $ligne['reussi'],
                    'en_attente' => (bool) $ligne['en_attente'],
                    'dernier_refus' => $ligne['dernier_refus'],
                ];
            }
            return $infos;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // État d'un totem à partir de l'XP du membre, du seuil et des infos de rituelsUtilisateur().
    public static function etatTotem($xp, $seuil, ?array $info) {
        if ((int) $xp < (int) $seuil) {
            return self::VERROUILLE;
        }
        if ($info === null || $info['id_rituel'] === null || $info['reussi']) {
            return self::EVEILLE;
        }
        return $info['en_attente'] ? self::EN_ATTENTE : self::PRET;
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
            $rituel = self::decoder($query->fetch());
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        if (!$rituel) {
            return false;
        }
        $infos = $this->rituelsUtilisateur($idUtilisateur);
        $rituel['etat'] = self::etatTotem($rituel['xp_c'], $rituel['seuil'], $infos[(int) $idTotem] ?? null);
        $rituel['dernier_refus'] = $infos[(int) $idTotem]['dernier_refus'] ?? null; // motif de l'admin, ou null
        return $rituel;
    }

    // Enregistre une tentative. Si elle est réussie, le totem porté est mis à jour tout de suite.
    public function enregistrerTentative(TentativeRituel $tentative) {
        $sql = "INSERT INTO tentative_rituel (id_utilisateur, id_rituel, statut, preuve, score, objets_detectes)
                VALUES (:id_utilisateur, :id_rituel, :statut, :preuve, :score, :objets)";
        try {
            config::getConnexion()->prepare($sql)->execute([
                'id_utilisateur' => $tentative->getIdUtilisateur(),
                'id_rituel' => $tentative->getIdRituel(),
                'statut' => $tentative->getStatut(),
                'preuve' => $tentative->getPreuve(),
                'score' => $tentative->getScore(),
                'objets' => $tentative->getObjetsDetectes() === null ? null : json_encode($tentative->getObjetsDetectes()),
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        if (in_array($tentative->getStatut(), ['reussie', 'validee'], true)) {
            require_once __DIR__ . '/totemC.php';
            (new TotemC())->actualiserTotemUtilisateur($tentative->getIdUtilisateur());
        }
    }

    // ==============================================================
    // RITUEL PHOTO
    // ==============================================================

    const SEUIL_REUSSITE = 70;   // score >= 70 : rituel réussi automatiquement
    const SEUIL_ECHEC = 40;      // score < 40  : rituel échoué ; entre les deux : envoyé à l'admin
    const PENALITE_INTERDIT = 50;
    const TAILLE_MAX_PHOTO = 8 * 1024 * 1024;
    const TYPES_PHOTO = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    // Dossier des photos en attente : à côté des images des autres modules (Views/img/),
    // mais fermé au navigateur par Views/img/rituels/.htaccess, car ce sont des photos personnelles.
    // Seul l'admin les voit, par le back-office (Views/back-office/pages/photoRituel.php).
    public static function dossierPreuves(): string {
        return __DIR__ . '/../Views/img/rituels';
    }

    // Liste d'objets envoyée par la page (JSON) : garde seulement les objets connus, sans doublon.
    public static function objetsDepuisJson($json): array {
        $liste = is_string($json) ? json_decode($json, true) : null;
        return self::listeObjets(is_array($liste) ? $liste : []);
    }

    // Score de la photo à partir des objets détectés par COCO-SSD et des critères du rituel :
    //   chaque objet requis trouvé rapporte 100 / minimum (100 au maximum),
    //   chaque objet interdit trouvé retire 50 points.
    // Renvoie score, statut (reussie / en_attente / echouee) et les objets trouvés.
    public static function evaluerPhoto(array $criteres, array $detectes): array {
        $requis = array_values(array_intersect($criteres['requis'] ?? [], $detectes));
        $interdits = array_values(array_intersect($criteres['interdits'] ?? [], $detectes));
        $minimum = max(1, (int) ($criteres['min'] ?? 1));
        $score = min(100, (int) round(count($requis) * 100 / $minimum));
        $score = max(0, $score - self::PENALITE_INTERDIT * count($interdits));
        $statut = $score >= self::SEUIL_REUSSITE ? 'reussie' : ($score < self::SEUIL_ECHEC ? 'echouee' : 'en_attente');
        return ['score' => $score, 'statut' => $statut, 'requis' => $requis, 'interdits' => $interdits, 'minimum' => $minimum];
    }

    // Vérifie et range la photo envoyée. Renvoie ['fichier' => nom|null, 'erreur' => ''].
    public static function enregistrerPreuve($fichier) {
        if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['fichier' => null, 'erreur' => 'Choisis une photo.'];
        }
        if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($fichier['size'] ?? 0) > self::TAILLE_MAX_PHOTO) {
            return ['fichier' => null, 'erreur' => 'La photo ne doit pas dépasser 8 Mo.'];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return ['fichier' => null, 'erreur' => "L'envoi de la photo a échoué."];
        }
        // Le contenu doit être une vraie image JPEG, PNG ou WebP (pas seulement l'extension).
        $infos = @getimagesize($fichier['tmp_name']);
        if ($infos === false || !isset(self::TYPES_PHOTO[$infos[2]])) {
            return ['fichier' => null, 'erreur' => 'La photo doit être une image JPEG, PNG ou WebP.'];
        }
        $dossier = self::dossierPreuves();
        if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
            return ['fichier' => null, 'erreur' => "La photo n'a pas pu être enregistrée."];
        }
        $nom = 'rituel_' . bin2hex(random_bytes(8)) . '.' . self::TYPES_PHOTO[$infos[2]];
        if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
            return ['fichier' => null, 'erreur' => "La photo n'a pas pu être enregistrée."];
        }
        return ['fichier' => $nom, 'erreur' => ''];
    }

    // ==============================================================
    // MODÉRATION DES PHOTOS 
    // ==============================================================

    const MOTIF_MAX = 255;

    // Photos en attente, les plus anciennes d'abord, avec le membre, le totem et les critères du rituel.
    public function listTentativesEnAttente() {
        $sql = "SELECT tr.*, u.prenom, u.nom, u.pseudo, r.consigne, r.criteres,
                       t.nom AS nom_totem, t.seuil, c.nom AS nom_competence
                FROM tentative_rituel tr
                JOIN utilisateur u ON u.id_utilisateur = tr.id_utilisateur
                JOIN rituel r ON r.id_rituel = tr.id_rituel
                JOIN totem t ON t.id_totem = r.id_totem
                LEFT JOIN competence c ON c.id_competence = t.id_competence
                WHERE tr.statut = 'en_attente'
                ORDER BY tr.date_tentative ASC, tr.id_tentative ASC";
        try {
            $lignes = config::getConnexion()->query($sql)->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        foreach ($lignes as &$ligne) {
            $ligne = self::decoder($ligne);
            $ligne['objets_detectes'] = json_decode((string) $ligne['objets_detectes'], true) ?: [];
        }
        return $lignes;
    }

    // Dernières décisions de l'admin (validées ou rejetées).
    public function listDernieresDecisions($nombre = 10) {
        $sql = "SELECT tr.id_tentative, tr.statut, tr.score, tr.commentaire_admin, tr.date_tentative,
                       u.prenom, u.nom, u.pseudo, t.nom AS nom_totem
                FROM tentative_rituel tr
                JOIN utilisateur u ON u.id_utilisateur = tr.id_utilisateur
                JOIN rituel r ON r.id_rituel = tr.id_rituel
                JOIN totem t ON t.id_totem = r.id_totem
                WHERE tr.statut IN ('validee', 'rejetee')
                ORDER BY tr.id_tentative DESC
                LIMIT :nombre";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->bindValue(':nombre', (int) $nombre, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function getTentative($id) {
        try {
            $query = config::getConnexion()->prepare("SELECT * FROM tentative_rituel WHERE id_tentative = :id");
            $query->execute(['id' => $id]);
            return $query->fetch(); //false si introuvable
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Décision de l'admin sur une photo en attente : 'validee' ou 'rejetee' (motif obligatoire).
    // La photo est effacée une fois la décision prise ; si elle est validée, le totem s'éveille.
    // Renvoie '' si tout va bien, sinon le message d'erreur.
    public function deciderTentative($id, $decision, $motif) {
        $motif = trim((string) $motif);
        if (!in_array($decision, ['validee', 'rejetee'], true)) {
            return 'Décision inconnue.';
        }
        if ($decision === 'rejetee' && $motif === '') {
            return 'Indique le motif du refus : le membre le verra.';
        }
        if (mb_strlen($motif) > self::MOTIF_MAX) {
            return 'Le motif ne doit pas dépasser ' . self::MOTIF_MAX . ' caractères.';
        }
        $tentative = $this->getTentative($id);
        if (!$tentative || $tentative['statut'] !== 'en_attente') {
            return "Cette photo n'est plus en attente (déjà traitée ou supprimée).";
        }
        try {
            // La condition sur le statut évite de traiter deux fois la même photo (deux admins en même temps).
            $query = config::getConnexion()->prepare(
                "UPDATE tentative_rituel SET statut = :statut, commentaire_admin = :motif, preuve = NULL
                 WHERE id_tentative = :id AND statut = 'en_attente'"
            );
            $query->execute(['statut' => $decision, 'motif' => $motif === '' ? null : $motif, 'id' => $id]);
            if ($query->rowCount() !== 1) {
                return "Cette photo n'est plus en attente (déjà traitée ou supprimée).";
            }
        } catch (Exception $e) {
            self::erreurSql($e);
        }
        self::supprimerPreuve($tentative['preuve']);
        if ($decision === 'validee') {
            require_once __DIR__ . '/totemC.php';
            (new TotemC())->actualiserTotemUtilisateur((int) $tentative['id_utilisateur']);
        }
        return '';
    }

    // Construit l'objet Rituel depuis un formulaire déjà vérifié :
    // seuls les champs du type choisi sont gardés, les autres restent NULL.
    public static function rituelDepuisPost(array $data, $id = null): Rituel {
        $type = (string) $data['type'];
        $webcam = $type === 'webcam';
        return new Rituel(
            $id,
            (int) $data['id_totem'],
            $type,
            trim((string) $data['consigne']),
            $webcam ? (string) $data['exercice'] : null,
            $webcam ? (int) $data['objectif'] : null,
            $webcam ? null : [
                'requis' => self::listeObjets($data['requis'] ?? null),
                'min' => max(1, (int) ($data['min_requis'] ?? 1)),
                'interdits' => self::listeObjets($data['interdits'] ?? null),
            ]
        );
    }
}
