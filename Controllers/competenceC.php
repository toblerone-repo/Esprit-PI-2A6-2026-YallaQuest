<?php
// Darine : CRUD des compétences. Sécurité reprise de Houssem (requêtes préparées, erreurs SQL journalisées).

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/competence.php';

class CompetenceC {

    // Formats d'image acceptés pour les visuels et taille maximale (2 Mo).
    const EXTENSIONS_VISUEL = ['jpg', 'jpeg', 'png', 'webp'];
    const TAILLE_MAX_VISUEL = 2 * 1024 * 1024;

    // jointure : on récupère aussi le nom du totem de chaque compétence.
    // [DARINE · RECHERCHE] Recherche facultative : par nom ou par id
    // $filtres['totem'] : 'avec' (compétences qui ont un totem) ou 'sans' (aucun totem) ; vide = toutes.
    public function listCompetences($recherche = '', array $filtres = []) {
        $conditions = [];
        $params = [];
        $recherche = trim((string) $recherche);
        if ($recherche !== '') {
            $condition = "competence.nom LIKE :q OR competence.description LIKE :q2";
            $params['q'] = $params['q2'] = '%' . addcslashes($recherche, '%_\\') . '%';   // % et _ cherchés comme du texte
            if (ctype_digit($recherche)) {
                $condition .= " OR competence.id_competence = :id";
                $params['id'] = (int) $recherche;
            }
            $conditions[] = "($condition)";
        }
        if (($filtres['totem'] ?? '') === 'avec') {
            $conditions[] = "totem.id_totem IS NOT NULL";
        } elseif (($filtres['totem'] ?? '') === 'sans') {
            $conditions[] = "totem.id_totem IS NULL";
        }
        $sql = "SELECT competence.*, totem.nom AS nom_totem
                FROM competence
                LEFT JOIN totem ON totem.id_competence = competence.id_competence"
             . ($conditions ? " WHERE " . implode(" AND ", $conditions) : "")
             . " ORDER BY competence.id_competence ASC";
        $db = config::getConnexion();
        try {
            $liste = $db->prepare($sql);
            $liste->execute($params);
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
        } elseif (!preg_match('/^(?:100|[1-9]\d?)$/', $pourcentage)) {
            $errors['pourcentage'] = "L'objectif doit être un nombre entier entre 1 et 100.";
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
    // FRONT-OFFICE : progression d'un membre 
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
    // [DARINE · STATISTIQUES] En haut de la liste des compétences (back-office)
    // ==============================================================

    // XP gagnée par tous les membres, et compétences la plus / la moins travaillée (en XP totale).
    public function statistiques() {
        $sql = "SELECT c.nom, COALESCE(SUM(e.xp_c), 0) AS xp
                FROM competence c
                LEFT JOIN exp_competence e ON e.id_competence = c.id_competence
                GROUP BY c.id_competence, c.nom
                ORDER BY xp DESC, c.nom ASC";
        try {
            $lignes = config::getConnexion()->query($sql)->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL statistiques compétences : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        return [
            'xp_totale' => array_sum(array_column($lignes, 'xp')),
            'plus' => $lignes[0]['nom'] ?? null,                                   // la liste est triée par XP
            'moins' => count($lignes) > 1 ? $lignes[count($lignes) - 1]['nom'] : null,
        ];
    }

    // ==============================================================
    // [DARINE · CLASSEMENT] Classement des membres dans une compétence
    // ==============================================================

    // Les $limite premiers membres (comptes actifs ayant de l'XP), plus la ligne du membre connecté
    // s'il est plus loin. RANK() donne le même rang aux ex aequo (deux membres à 50 XP = même rang).
    // Chaque ligne : rang, id_utilisateur, pseudo, xp_c, nom_totem (totem porté, ou NULL).
    public function classementCompetence($idCompetence, $idUtilisateur, $limite = 10) {
        $sql = "SELECT * FROM (
                    SELECT u.id_utilisateur, u.pseudo, e.xp_c, t.nom AS nom_totem,
                           RANK() OVER (ORDER BY e.xp_c DESC) AS rang
                    FROM exp_competence e
                    JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
                    LEFT JOIN totem t ON t.id_totem = u.id_totem
                    WHERE e.id_competence = :competence AND e.xp_c > 0 AND u.statut = 'actif'
                ) classement
                WHERE rang <= :limite OR id_utilisateur = :moi
                ORDER BY rang ASC, pseudo ASC";
        try {
            $query = config::getConnexion()->prepare($sql);
            $query->bindValue(':competence', (int) $idCompetence, PDO::PARAM_INT);
            $query->bindValue(':limite', (int) $limite, PDO::PARAM_INT);
            $query->bindValue(':moi', (int) $idUtilisateur, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL classement : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    // ==============================================================
    // XP D'UNE QUÊTE TERMINÉE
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

    // [DARINE · ÉQUILIBRE] Une compétence est « à rattraper » ou « au-dessus » quand l'écart avec l'objectif
    // atteint ECART_RELATIF de l'objectif (30 % : 4 % pour un objectif de 10 % est loin, 25 % pour 30 % ne l'est pas)
    // et au moins ECART_MINIMUM points (pour ignorer les petits écarts sur les petits objectifs).
    public const ECART_RELATIF = 0.3;
    public const ECART_MINIMUM = 2;

    // Position de la part réelle par rapport à l'objectif fixé par l'admin :
    // ['etat' => 'retard' | 'avance' | 'ok', 'ecart' => points d'écart (positif)].
    // Null tant que le membre n'a pas d'XP (tout serait en retard).
    public static function etatObjectif($objectif, $part, $totalXp) {
        if ($totalXp <= 0) {
            return null;
        }
        $ecart = (float) $part - (float) $objectif;
        $horsObjectif = abs($ecart) >= self::ECART_MINIMUM && abs($ecart) >= self::ECART_RELATIF * (float) $objectif;
        $etat = !$horsObjectif ? 'ok' : ($ecart < 0 ? 'retard' : 'avance');
        return ['etat' => $etat, 'ecart' => round(abs($ecart), 1)];
    }

    // [DARINE · ÉQUILIBRE] Score d'équilibre sur 100 : 100 = parts réelles identiques aux objectifs.
    // On retire la moitié de la somme des écarts (un point pris à une compétence est un point donné à une autre).
    // Null tant que le membre n'a pas d'XP.
    public const SEUIL_EQUILIBRE = 90;   // à partir de ce score : « Aventurier équilibré »

    public static function scoreEquilibre(array $progression, $totalXp) {
        if ($totalXp <= 0 || empty($progression)) {
            return null;
        }
        $ecarts = 0;
        foreach ($progression as $competence) {
            $ecarts += abs((float) ($competence['pourcentage'] ?? 0) - self::partReelle((int) $competence['xp_c'], $totalXp));
        }
        return max(0, min(100, (int) round(100 - $ecarts / 2)));
    }

    // Palier du score : titre affiché sous le chiffre.
    public static function palierEquilibre($score) {
        if ($score >= self::SEUIL_EQUILIBRE) {
            return 'Aventurier équilibré';
        }
        if ($score >= 75) {
            return 'Harmonieux';
        }
        return $score >= 50 ? 'En chemin' : 'Déséquilibré';
    }

    // Conseil : la compétence la plus en retard sur son objectif (null si aucune n'est à rattraper).
    public static function competenceAConseiller(array $progression, $totalXp) {
        $choix = null;
        $plusGrandRetard = 0;
        foreach ($progression as $competence) {
            $etat = self::etatObjectif($competence['pourcentage'] ?? 0, self::partReelle((int) $competence['xp_c'], $totalXp), $totalXp);
            if ($etat !== null && $etat['etat'] === 'retard' && $etat['ecart'] > $plusGrandRetard) {
                $plusGrandRetard = $etat['ecart'];
                $choix = $competence['nom'];
            }
        }
        return $choix;
    }

    // ==============================================================
    // [DARINE · ÉQUILIBRE] Back-office : compétences le plus souvent « à rattraper »
    // ==============================================================

    // Pour chaque compétence : nombre de membres (avec de l'XP) pour qui elle est « à rattraper »
    // (même règle que etatObjectif() : retard d'au moins ECART_MINIMUM points et ECART_RELATIF de l'objectif). Trié du plus fréquent au moins fréquent.
    public function competencesARattraper() {
        $sql = "SELECT c.nom, c.pourcentage,
                       SUM(c.pourcentage - COALESCE(e.xp_c, 0) * 100 / u.total_xp >= GREATEST(:minimum, :relatif * c.pourcentage)) AS membres,
                       COUNT(u.id_utilisateur) AS total_membres
                FROM competence c
                CROSS JOIN utilisateur u
                LEFT JOIN exp_competence e ON e.id_competence = c.id_competence AND e.id_utilisateur = u.id_utilisateur
                WHERE u.role = 'user' AND u.total_xp > 0
                GROUP BY c.id_competence, c.nom, c.pourcentage
                ORDER BY membres DESC, c.nom ASC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['minimum' => self::ECART_MINIMUM, 'relatif' => self::ECART_RELATIF]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL compétence : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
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
