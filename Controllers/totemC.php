<?php
// Darine : CRUD des totems et attribution au membre. Sécurité reprise de Houssem.
/* =====================================================================
   Le visuel d'un totem est un modèle 3D (.glb), rangé dans Views/models/totems/.
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/totem.php';
require_once __DIR__ . '/competenceC.php';

class TotemC {

    // Visuel du totem : modèle 3D .glb (glTF 2.0 binaire), 10 Mo au maximum.
    const TAILLE_MAX_MODELE = 10 * 1024 * 1024;

    // [DARINE · RECHERCHE] Recherche facultative : par nom (contient le texte) ou par id (nombre exact).
    // $filtres['competence'] : id de la compétence du totem ; vide = toutes.
    public function listTotems($recherche = '', array $filtres = []) {
        $conditions = [];
        $params = [];
        $recherche = trim((string) $recherche);
        if ($recherche !== '') {
            $condition = "totem.nom LIKE :q OR totem.description LIKE :q2";
            $params['q'] = $params['q2'] = '%' . addcslashes($recherche, '%_\\') . '%';
            if (ctype_digit($recherche)) {
                $condition .= " OR totem.id_totem = :id";
                $params['id'] = (int) $recherche;
            }
            $conditions[] = "($condition)";
        }
        if ((int) ($filtres['competence'] ?? 0) > 0) {
            $conditions[] = "totem.id_competence = :competence";
            $params['competence'] = (int) $filtres['competence'];
        }
        // jointure : on récupère aussi le nom de la compétence de chaque totem
        $sql = "SELECT totem.*, competence.nom AS nom_competence
                FROM totem
                LEFT JOIN competence ON totem.id_competence = competence.id_competence"
             . ($conditions ? " WHERE " . implode(" AND ", $conditions) : "")
             . " ORDER BY totem.id_totem ASC";
        $db = config::getConnexion();
        try {
            $liste = $db->prepare($sql);
            $liste->execute($params);
            return $liste->fetchAll();
        }
        catch (Exception $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function addTotem($totem) {
        $sql = "INSERT INTO totem (id_totem, nom, visuel, description, histoire, seuil, id_competence)
                VALUES (NULL, :nom, :visuel, :description, :histoire, :seuil, :id_competence)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $totem->getNom(),
                'visuel' => $totem->getVisuel(),
                'description' => $totem->getDescription(),
                'histoire' => $totem->getHistoire(),
                'seuil' => $totem->getSeuil(),
                'id_competence' => $totem->getIdCompetence()
            ]);
        }
        catch (Exception $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function getTotem($id) {
        $sql = "SELECT * FROM totem WHERE id_totem = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch(); //false si introuvable
        }
        catch (Exception $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function updateTotem($totem) {
        $sql = "UPDATE totem SET nom = :nom, visuel = :visuel, description = :description, histoire = :histoire, seuil = :seuil,
                id_competence = :id_competence
                WHERE id_totem = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $totem->getId(),
                'nom' => $totem->getNom(),
                'visuel' => $totem->getVisuel(),
                'description' => $totem->getDescription(),
                'histoire' => $totem->getHistoire(),
                'seuil' => $totem->getSeuil(),
                'id_competence' => $totem->getIdCompetence()
            ]);
        }
        catch (Exception $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // Les membres qui portaient ce totem le perdent (utilisateur.id_totem est une clé étrangère) :
    // les deux requêtes sont faites dans une transaction, tout ou rien.
    public function deleteTotem($id) {
        $totem = $this->getTotem($id);
        if (!$totem) {
            return 0;
        }
        // [DARINE · RITUELS] Le rituel du totem et ses tentatives partent en cascade (ON DELETE CASCADE).
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $req = $db->prepare("UPDATE utilisateur SET id_totem = NULL, date_obtention_totem = NULL WHERE id_totem = :id");
            $req->bindValue(':id', $id, PDO::PARAM_INT);
            $req->execute();

            $req = $db->prepare("DELETE FROM totem WHERE id_totem = :id");
            $req->bindValue(':id', $id, PDO::PARAM_INT);
            $req->execute();
            $db->commit();
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        self::supprimerModele3d($totem['visuel']);
        return $req->rowCount();
    }

    // Enregistre le modèle 3D envoyé par le formulaire dans Views/models/totems/.
    // Même principe que CompetenceC::enregistrerVisuel : pas de fichier = 'fichier' null, sans erreur
    // (la page d'ajout exige un fichier, la page de modification garde l'ancien).
    public static function enregistrerModele3d($fichier) {
        if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['fichier' => null, 'erreur' => ''];
        }
        if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($fichier['size'] ?? 0) > self::TAILLE_MAX_MODELE) {
            return ['fichier' => null, 'erreur' => "Le modèle 3D ne doit pas dépasser 10 Mo."];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return ['fichier' => null, 'erreur' => "L'envoi du modèle 3D a échoué."];
        }
        $extension = strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION));
        // Un vrai fichier .glb commence par « glTF » suivi de la version 2 (vérifie le contenu, pas seulement le nom).
        $entete = (string) @file_get_contents($fichier['tmp_name'], false, null, 0, 8);
        if ($extension !== 'glb' || strlen($entete) !== 8 || substr($entete, 0, 4) !== 'glTF' || unpack('V', substr($entete, 4, 4))[1] !== 2) {
            return ['fichier' => null, 'erreur' => "Le modèle 3D doit être un fichier .glb (glTF 2.0)."];
        }
        $dossier = __DIR__ . '/../Views/models/totems';
        if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
            return ['fichier' => null, 'erreur' => "Le modèle 3D n'a pas pu être enregistré."];
        }
        $nom = 'up_' . bin2hex(random_bytes(8)) . '.glb';
        if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
            return ['fichier' => null, 'erreur' => "Le modèle 3D n'a pas pu être enregistré."];
        }
        return ['fichier' => $nom, 'erreur' => ''];
    }

    // Supprime un modèle 3D envoyé depuis le back-office (préfixe up_ uniquement).
    // Les modèles d'origine du projet (duck_the_knight.glb, cat_the_hunter.glb...) ne sont jamais supprimés.
    public static function supprimerModele3d($nom) {
        if (is_string($nom) && preg_match('/^up_[a-f0-9]{16}\.glb$/', $nom)) {
            $chemin = __DIR__ . '/../Views/models/totems/' . $nom;
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }

    // Compétences qui n'ont pas encore de totem (un seul totem par compétence),
    // plus la compétence du totem en cours de modification.
    public function competencesDisponibles($idTotem = null) {
        $sql = "SELECT c.id_competence, c.nom
                FROM competence c
                LEFT JOIN totem t ON t.id_competence = c.id_competence
                WHERE t.id_totem IS NULL";
        $params = [];
        if ($idTotem !== null) {
            $sql .= " OR t.id_totem = :id";
            $params['id'] = $idTotem;
        }
        $sql .= " ORDER BY c.nom ASC";
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function nomExiste($nom, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM totem WHERE LOWER(nom) = LOWER(:nom)";
        $params = ['nom' => $nom];
        if ($exclureId !== null) {
            $sql .= " AND id_totem != :id";
            $params['id'] = $exclureId;
        }
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // Contrôle de saisie côté serveur. Mêmes motifs que « libelle » et « seuil » de Views/js/regex.js.
    // Le visuel est vérifié à part (TotemC::enregistrerModele3d), car il vient de $_FILES.
    public function verifierTotem(array $data, $id = null) {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $seuil = trim((string) ($data['seuil'] ?? ''));
        $idCompetence = (string) ($data['id_competence'] ?? '');
        $description = trim((string) ($data['description'] ?? ''));

        if ($nom === '') {
            $errors['nom'] = "Le nom du totem est obligatoire.";
        } elseif (!preg_match("/^(?=.{2,50}$)\p{L}[\p{L}\p{M}]*(?:[ '’-]\p{L}[\p{L}\p{M}]*)*$/u", $nom)) {
            $errors['nom'] = "Utilise 2 à 50 lettres (espaces, tirets et apostrophes acceptés), sans chiffre.";
        } elseif ($this->nomExiste($nom, $id)) {
            $errors['nom'] = "Un totem porte déjà ce nom.";
        }

        // La compétence doit exister et ne pas avoir déjà un autre totem.
        $disponibles = array_column($this->competencesDisponibles($id), 'id_competence');
        if ($idCompetence === '' || !ctype_digit($idCompetence)) {
            $errors['id_competence'] = "Choisis une compétence.";
        } elseif (!in_array((int) $idCompetence, array_map('intval', $disponibles), true)) {
            $errors['id_competence'] = "Cette compétence n'existe pas ou a déjà un totem.";
        }

        if ($seuil === '') {
            $errors['seuil'] = "Le seuil d'XP est obligatoire.";
        } elseif (!preg_match('/^(?:0|[1-9]\d{0,5}0)$/', $seuil)) {
            $errors['seuil'] = "Le seuil doit être un nombre entier multiple de 10 (ex. 300).";
        }

        if ($description === '') {
            $errors['description'] = "La description est obligatoire.";
        } elseif (mb_strlen($description) > 255) {
            $errors['description'] = "La description ne doit pas dépasser 255 caractères.";
        }

        // Histoire : facultative, mais bornée (quelques paragraphes).
        if (mb_strlen(trim((string) ($data['histoire'] ?? ''))) > 3000) {
            $errors['histoire'] = "L'histoire ne doit pas dépasser 3000 caractères.";
        }

        return $errors;
    }

    // ==============================================================
    // FRONT-OFFICE : totem porté par le membre
    // ==============================================================

    // Le membre porte un seul totem : le plus élevé (seuil le plus grand) parmi ceux
    // qu'il a éveillés. Si son totem change, la date d'obtention devient aujourd'hui ;
    // s'il n'en a éveillé aucun, il n'en porte pas.
    // [DARINE · RITUELS] Un totem est éveillé quand le seuil est atteint ET que :
    //   - le totem n'a pas de rituel, ou
    //   - le membre a réussi son rituel (au moins une tentative 'reussie').
    public function actualiserTotemUtilisateur($idUtilisateur) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT t.id_totem
                 FROM totem t
                 JOIN exp_competence e ON e.id_competence = t.id_competence AND e.id_utilisateur = :id
                 LEFT JOIN rituel r ON r.id_totem = t.id_totem
                 WHERE e.xp_c >= t.seuil
                   AND (r.id_rituel IS NULL OR EXISTS (
                        SELECT 1 FROM tentative_rituel tr
                        WHERE tr.id_rituel = r.id_rituel AND tr.id_utilisateur = :id_tentative
                          AND tr.statut = 'reussie'))
                 ORDER BY t.seuil DESC, t.id_totem ASC
                 LIMIT 1"
            );
            $query->execute(['id' => $idUtilisateur, 'id_tentative' => $idUtilisateur]);
            $meilleur = $query->fetchColumn();
            $meilleur = $meilleur === false ? null : (int) $meilleur;

            $query = $db->prepare("SELECT id_totem FROM utilisateur WHERE id_utilisateur = :id");
            $query->execute(['id' => $idUtilisateur]);
            $actuel = $query->fetchColumn();
            $actuel = ($actuel === false || $actuel === null) ? null : (int) $actuel;

            if ($meilleur !== $actuel) {
                $query = $db->prepare(
                    "UPDATE utilisateur SET id_totem = :totem, date_obtention_totem = :date_obtention
                     WHERE id_utilisateur = :id"
                );
                $query->execute([
                    'totem' => $meilleur,
                    'date_obtention' => $meilleur === null ? null : date('Y-m-d'),
                    'id' => $idUtilisateur
                ]);
            }
        } catch (PDOException $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // Totem porté par le membre, avec sa date d'obtention et le nom de sa compétence (jointure).
    public function getTotemUtilisateur($idUtilisateur) {
        $sql = "SELECT t.*, u.date_obtention_totem, c.nom AS nom_competence
                FROM utilisateur u
                JOIN totem t ON t.id_totem = u.id_totem
                LEFT JOIN competence c ON c.id_competence = t.id_competence
                WHERE u.id_utilisateur = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idUtilisateur]);
            return $query->fetch(); //false si le membre n'a pas de totem
        } catch (PDOException $e) {
            error_log('SQL totem : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // [DARINE · STATISTIQUES] En haut de la liste des totems (back-office) :
    // nombre de membres qui portent un totem, et le totem le plus porté.
    public function statistiques() {
        $sql = "SELECT t.nom, COUNT(u.id_utilisateur) AS nb
                FROM totem t
                LEFT JOIN utilisateur u ON u.id_totem = t.id_totem
                GROUP BY t.id_totem, t.nom
                ORDER BY nb DESC, t.nom ASC";
        try {
            $lignes = config::getConnexion()->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL statistiques totems : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        $plus = $lignes[0] ?? null;                                 // la liste est triée par porteurs
        return [
            'nb_porteurs' => array_sum(array_column($lignes, 'nb')),
            'plus' => ($plus && $plus['nb'] > 0) ? $plus['nom'] : null,
        ];
    }
}
