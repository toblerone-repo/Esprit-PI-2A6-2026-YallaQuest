<?php
// Darine : CRUD des compétences. Sécurité reprise de Houssem (requêtes préparées, erreurs SQL journalisées).
/* =====================================================================
   [DARINE · MVC COMPÉTENCE] Contrôleur Compétence
   Même forme que CategorieC / ProduitC du cours (gestion_produit/controller) :
   une méthode par opération du CRUD, chacune avec sa requête préparée.

   $competenceC = new CompetenceC();
   $competenceC->listCompetences()               -> liste (avec le nom du totem, jointure)
   $competenceC->getCompetence($id)              -> tableau ou false
   $competenceC->addCompetence($competence)      -> ajoute un objet Competence
   $competenceC->updateCompetence($competence)   -> modifie un objet Competence
   $competenceC->deleteCompetence($id)           -> 1 supprimée, 0 introuvable, -1 encore utilisée
   $competenceC->verifierCompetence($_POST, $id) -> tableau d'erreurs (vide = valide)
   $competenceC->progressionUtilisateur($idUser) -> XP du membre par compétence + totem (front-office)
   $competenceC->ajouterXp($idUser, $idComp, $xp) -> XP d'une quête terminée (voir plus bas)

   XP : une quête terminée donne son XP directement à SA compétence
   (quete.id_competence) et au total du membre (utilisateur.total_xp).
   Le pourcentage d'une compétence n'est PAS un calcul : c'est l'objectif
   d'équilibre conseillé (ex. « vise 30 % de ton XP en Force »). Le membre
   voit sa part réelle (xp_c / total_xp) à côté de cet objectif.
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/competence.php';

class CompetenceC {

    // Formats d'image acceptés pour les visuels et taille maximale (2 Mo).
    const EXTENSIONS_VISUEL = ['jpg', 'jpeg', 'png', 'webp'];
    const TAILLE_MAX_VISUEL = 2 * 1024 * 1024;

    // jointure : on récupère aussi le nom du totem de chaque compétence
    public function listCompetences() {
        $sql = "SELECT competence.*, totem.nom AS nom_totem
                FROM competence
                LEFT JOIN totem ON totem.id_competence = competence.id_competence
                ORDER BY competence.id_competence ASC";
        $db = config::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll();
        }
        catch (Exception $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function addCompetence($competence) {
        $sql = "INSERT INTO competence (id_competence, nom, description, visuel, pourcentage)
                VALUES (NULL, :nom, :description, :visuel, :pourcentage)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $competence->getNom(),
                'description' => $competence->getDescription(),
                'visuel' => $competence->getVisuel(),
                'pourcentage' => $competence->getPourcentage()
            ]);
        }
        catch (Exception $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function getCompetence($id) {
        $sql = "SELECT * FROM competence WHERE id_competence = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch(); //false si introuvable
        }
        catch (Exception $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    public function updateCompetence($competence) {
        $sql = "UPDATE competence SET nom = :nom, description = :description, visuel = :visuel,
                pourcentage = :pourcentage
                WHERE id_competence = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $competence->getId(),
                'nom' => $competence->getNom(),
                'description' => $competence->getDescription(),
                'visuel' => $competence->getVisuel(),
                'pourcentage' => $competence->getPourcentage()
            ]);
        }
        catch (Exception $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // Renvoie 1 si la compétence est supprimée, 0 si elle n'existe pas,
    // -1 si elle est encore utilisée (totem, quêtes, objectifs ou XP des membres).
    public function deleteCompetence($id) {
        $competence = $this->getCompetence($id);
        if (!$competence) {
            return 0;
        }
        $sql = "DELETE FROM competence WHERE id_competence = :id";
        $db = config::getConnexion();
        $req = $db->prepare($sql);
        $req->bindValue(':id', $id, PDO::PARAM_INT);
        try {
            $req->execute();
        } catch (PDOException $e) {
            // Code 23000 : clé étrangère, MySQL refuse le DELETE.
            if ($e->getCode() == 23000) {
                return -1;
            }
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        self::supprimerVisuel($competence['visuel'], 'competences');
        return $req->rowCount();
    }

    // liste des compétences pour les listes déroulantes (formulaire des totems)
    public function afficheCompetences() {
        try {
            $pdo = config::getConnexion();
            $query = $pdo->prepare("SELECT id_competence, nom FROM competence ORDER BY nom ASC");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // Somme des parts d'XP de toutes les compétences, sauf celle qu'on modifie.
    public function totalPourcentages($exclureId = null) {
        $sql = "SELECT COALESCE(SUM(pourcentage), 0) FROM competence";
        $params = [];
        if ($exclureId !== null) {
            $sql .= " WHERE id_competence != :id";
            $params['id'] = $exclureId;
        }
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return (float) $query->fetchColumn();
    }

    public function nomExiste($nom, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM competence WHERE LOWER(nom) = LOWER(:nom)";
        $params = ['nom' => $nom];
        if ($exclureId !== null) {
            $sql .= " AND id_competence != :id";
            $params['id'] = $exclureId;
        }
        $db = config::getConnexion();
        $query = $db->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    // Contrôle de saisie côté serveur (le JavaScript de regex.js peut être contourné).
    // Mêmes motifs que « libelle » et « pourcentage » de Views/js/regex.js.
    // Tableau vide = valide ; sinon une erreur par champ.
    public function verifierCompetence(array $data, $id = null) {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $pourcentage = trim((string) ($data['pourcentage'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));

        if ($nom === '') {
            $errors['nom'] = "Le nom est obligatoire.";
        } elseif (!preg_match("/^(?=.{2,50}$)\p{L}[\p{L}\p{M}]*(?:[ '’-]\p{L}[\p{L}\p{M}]*)*$/u", $nom)) {
            $errors['nom'] = "Utilise 2 à 50 lettres (espaces, tirets et apostrophes acceptés), sans chiffre.";
        } elseif ($this->nomExiste($nom, $id)) {
            $errors['nom'] = "Une compétence porte déjà ce nom.";
        }

        // Objectifs d'équilibre : ensemble, ils ne peuvent pas dépasser 100 % de l'XP.
        if ($pourcentage === '') {
            $errors['pourcentage'] = "L'objectif est obligatoire.";
        } elseif (!preg_match('/^(?:100|[1-9]?\d)$/', $pourcentage)) {
            $errors['pourcentage'] = "L'objectif doit être un nombre entier entre 0 et 100.";
        } else {
            $reste = 100 - $this->totalPourcentages($id);
            if ((int) $pourcentage > $reste) {
                $errors['pourcentage'] = "Le total des objectifs ne peut pas dépasser 100 % : il reste " . self::formatPourcentage($reste) . " % disponibles.";
            }
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = "La description ne doit pas dépasser 255 caractères.";
        }

        return $errors;
    }

    // ==============================================================
    // FRONT-OFFICE : progression d'un membre (jointure, chapitre 7)
    // ==============================================================

    // Toutes les compétences avec l'XP du membre (0 s'il n'en a pas encore)
    // et le totem de la compétence (NULL s'il n'y en a pas).
    public function progressionUtilisateur($idUtilisateur) {
        $sql = "SELECT c.id_competence, c.nom, c.description, c.visuel, c.pourcentage,
                       COALESCE(e.xp_c, 0) AS xp_c,
                       t.id_totem, t.nom AS nom_totem, t.visuel AS visuel_totem,
                       t.description AS description_totem, t.seuil
                FROM competence c
                LEFT JOIN exp_competence e ON e.id_competence = c.id_competence AND e.id_utilisateur = :id
                LEFT JOIN totem t ON t.id_competence = c.id_competence
                ORDER BY c.id_competence ASC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idUtilisateur]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // ==============================================================
    // XP D'UNE QUÊTE TERMINÉE (appelée par le module Quêtes)
    // --------------------------------------------------------------
    // Au moment où une programmation passe à « terminée » :
    //   require_once __DIR__ . '/competenceC.php';
    //   $competenceC = new CompetenceC();
    //   $competenceC->ajouterXp($idUtilisateur, $quete['id_competence'], $quete['xp']);
    //
    // L'XP est ajoutée au total du membre ET à la compétence de la quête
    // (la ligne exp_competence est créée la première fois), dans une
    // transaction : les deux ou aucun. Le totem du membre est ensuite
    // mis à jour s'il vient d'atteindre un seuil.
    // Renvoie true si l'XP a été ajoutée.
    // ==============================================================
    public function ajouterXp($idUtilisateur, $idCompetence, $xp) {
        $idUtilisateur = (int) $idUtilisateur;
        $idCompetence = (int) $idCompetence;
        $xp = (int) $xp;
        if ($idUtilisateur < 1 || $idCompetence < 1 || $xp < 1 || !$this->getCompetence($idCompetence)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $query = $db->prepare("UPDATE utilisateur SET total_xp = total_xp + :xp WHERE id_utilisateur = :id");
            $query->execute(['xp' => $xp, 'id' => $idUtilisateur]);
            if ($query->rowCount() !== 1) {   // membre introuvable
                $db->rollBack();
                return false;
            }
            $query = $db->prepare(
                "INSERT INTO exp_competence (id_utilisateur, id_competence, xp_c)
                 VALUES (:id_utilisateur, :id_competence, :xp)
                 ON DUPLICATE KEY UPDATE xp_c = xp_c + :xp_ajout"
            );
            $query->execute([
                'id_utilisateur' => $idUtilisateur,
                'id_competence' => $idCompetence,
                'xp' => $xp,
                'xp_ajout' => $xp
            ]);
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('SQL XP compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }

        // Nouveau seuil atteint ? Le totem porté est mis à jour tout de suite.
        require_once __DIR__ . '/totemC.php';
        (new TotemC())->actualiserTotemUtilisateur($idUtilisateur);
        return true;
    }

    // Part réelle de l'XP du membre dans une compétence, en % (0 si aucune XP).
    public static function partReelle($xpCompetence, $totalXp) {
        return $totalXp > 0 ? round($xpCompetence * 100 / $totalXp, 1) : 0;
    }

    // ==============================================================
    // VISUELS : envoi d'image partagé par les compétences et les totems
    // ==============================================================

    // Enregistre l'image envoyée par <input type="file" name="visuel"> dans Views/img/$dossier/.
    // Renvoie ['fichier' => nom du fichier ou null si aucun envoi, 'erreur' => message ou ''].
    public static function enregistrerVisuel($fichier, $dossier) {
        if (!is_array($fichier) || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['fichier' => null, 'erreur' => ''];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return ['fichier' => null, 'erreur' => "L'envoi de l'image a échoué."];
        }
        if ($fichier['size'] > self::TAILLE_MAX_VISUEL) {
            return ['fichier' => null, 'erreur' => "L'image ne doit pas dépasser 2 Mo."];
        }
        $extension = strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION));
        // getimagesize : vérifie que le fichier est vraiment une image, pas seulement son nom.
        if (!in_array($extension, self::EXTENSIONS_VISUEL, true) || @getimagesize($fichier['tmp_name']) === false) {
            return ['fichier' => null, 'erreur' => "Le visuel doit être une image JPG, PNG ou WEBP."];
        }
        // Nom aléatoire : évite d'écraser une image existante et les noms de fichiers dangereux.
        $nom = 'up_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = __DIR__ . '/../Views/img/' . $dossier . '/' . $nom;
        if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
            return ['fichier' => null, 'erreur' => "L'image n'a pas pu être enregistrée."];
        }
        return ['fichier' => $nom, 'erreur' => ''];
    }

    // Supprime une image envoyée depuis le back-office (préfixe up_).
    // Les images d'origine du projet (force.jpg, belier.jpg...) ne sont jamais supprimées.
    public static function supprimerVisuel($nom, $dossier) {
        if (is_string($nom) && preg_match('/^up_[a-f0-9]{16}\.(?:jpg|jpeg|png|webp)$/', $nom)) {
            $chemin = __DIR__ . '/../Views/img/' . $dossier . '/' . $nom;
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }

    // 30.00 -> "30", 12.50 -> "12.5"
    public static function formatPourcentage($valeur) {
        return rtrim(rtrim(number_format((float) $valeur, 2, '.', ''), '0'), '.');
    }
}
