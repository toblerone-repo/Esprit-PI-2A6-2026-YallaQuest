<?php
// Eya : CRUD des activités des quêtes (table activite_quete), back-office.
/* =====================================================================
   Même forme que ProduitC du cours (gestion_produit/controller).

   $activiteC = new ActiviteQueteC();
   $activiteC->listActivites($idQuete, $recherche) -> activités + quête + type + unité (jointures)
   $activiteC->getActivite($id)                    -> tableau ou false
   $activiteC->addActivite($activite)              -> ajoute un objet ActiviteQuete
   $activiteC->updateActivite($activite)           -> modifie un objet ActiviteQuete
   $activiteC->deleteActivite($id)                 -> 1 supprimée, 0 introuvable, -1 historique existant
   $activiteC->verifierActivite($_POST, $id)       -> tableau d'erreurs (vide = valide)
   $activiteC->afficheQuetes()                     -> quêtes existantes (lecture seule de la table quete)

   La table quete appartient au module Quêtes (Dorra) : elle est seulement LUE ici.
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/activiteQuete.php';

class ActiviteQueteC {

    private static function erreurSql(Exception $e) {
        error_log('SQL activité : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    // Liste filtrée (quête et/ou recherche dans le nom ou la description).
    public function listActivites($idQuete = null, $recherche = '') {
        $sql = "SELECT a.id_activite, a.nom, a.quantite, a.description, a.id_quete, a.id_type_act,
                       q.titre AS titre_quete, t.nom AS nom_type, t.unite_mesure,
                       (SELECT COUNT(*) FROM realiser r WHERE r.id_activite = a.id_activite) AS nb_realisations
                FROM activite_quete a
                JOIN quete q ON q.id_quete = a.id_quete
                JOIN type_act t ON t.id_type_act = a.id_type_act
                WHERE 1 = 1";
        $params = [];
        if ($idQuete !== null) {
            $sql .= " AND a.id_quete = :id_quete";
            $params['id_quete'] = (int) $idQuete;
        }
        if ($recherche !== '') {
            $sql .= " AND (a.nom LIKE :r1 OR a.description LIKE :r2)";
            $params['r1'] = '%' . $recherche . '%';
            $params['r2'] = '%' . $recherche . '%';
        }
        $sql .= " ORDER BY q.titre ASC, a.id_activite ASC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function getActivite($id) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM activite_quete WHERE id_activite = :id");
            $query->execute(['id' => (int) $id]);
            return $query->fetch(); // false si introuvable
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function addActivite($activite) {
        $sql = "INSERT INTO activite_quete (id_activite, nom, quantite, description, id_quete, id_type_act)
                VALUES (NULL, :nom, :quantite, :description, :id_quete, :id_type_act)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $activite->getNom(),
                'quantite' => $activite->getQuantite(),
                'description' => $activite->getDescription(),
                'id_quete' => $activite->getIdQuete(),
                'id_type_act' => $activite->getIdTypeAct()
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function updateActivite($activite) {
        $sql = "UPDATE activite_quete
                SET nom = :nom, quantite = :quantite, description = :description,
                    id_quete = :id_quete, id_type_act = :id_type_act
                WHERE id_activite = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $activite->getId(),
                'nom' => $activite->getNom(),
                'quantite' => $activite->getQuantite(),
                'description' => $activite->getDescription(),
                'id_quete' => $activite->getIdQuete(),
                'id_type_act' => $activite->getIdTypeAct()
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function nbRealisations($id) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM realiser WHERE id_activite = :id");
            $query->execute(['id' => (int) $id]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // 1 supprimée, 0 introuvable, -1 déjà réalisée par des membres :
    // l'historique (table realiser) est conservé, rien n'est supprimé.
    public function deleteActivite($id) {
        if (!$this->getActivite($id)) {
            return 0;
        }
        if ($this->nbRealisations($id) > 0) {
            return -1;
        }
        $db = config::getConnexion();
        $req = $db->prepare("DELETE FROM activite_quete WHERE id_activite = :id");
        $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
        try {
            $req->execute();
        } catch (PDOException $e) {
            // Code 23000 : une réalisation a été enregistrée entre-temps, la clé étrangère refuse.
            if ($e->getCode() == 23000) {
                return -1;
            }
            self::erreurSql($e);
        }
        return $req->rowCount();
    }

    // Quêtes existantes pour la liste déroulante (lecture seule).
    public function afficheQuetes() {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT id_quete, titre, difficulte FROM quete ORDER BY titre ASC");
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    private function existe($table, $colonne, $id) {
        // $table et $colonne viennent du code, jamais du formulaire.
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM $table WHERE $colonne = :id");
            $query->execute(['id' => (int) $id]);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Une même quête ne peut pas contenir deux activités du même nom.
    public function nomExisteDansQuete($nom, $idQuete, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM activite_quete WHERE LOWER(nom) = LOWER(:nom) AND id_quete = :id_quete";
        $params = ['nom' => $nom, 'id_quete' => (int) $idQuete];
        if ($exclureId !== null) {
            $sql .= " AND id_activite != :id";
            $params['id'] = (int) $exclureId;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // Contrôle de saisie côté serveur (le JavaScript peut être contourné).
    public function verifierActivite(array $data, $id = null) {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $quantite = str_replace(',', '.', trim((string) ($data['quantite'] ?? '')));
        $description = trim((string) ($data['description'] ?? ''));
        $idQuete = (string) ($data['id_quete'] ?? '');
        $idType = (string) ($data['id_type_act'] ?? '');

        if (!ctype_digit($idQuete) || !$this->existe('quete', 'id_quete', $idQuete)) {
            $errors['id_quete'] = "Choisis une quête existante.";
        }
        if (!ctype_digit($idType) || !$this->existe('type_act', 'id_type_act', $idType)) {
            $errors['id_type_act'] = "Choisis un type d'activité existant.";
        }

        if ($nom === '') {
            $errors['nom'] = "Le nom est obligatoire.";
        } elseif (mb_strlen($nom) < 2 || mb_strlen($nom) > 150) {
            $errors['nom'] = "Le nom doit contenir entre 2 et 150 caractères.";
        } elseif (!isset($errors['id_quete']) && $this->nomExisteDansQuete($nom, $idQuete, $id)) {
            $errors['nom'] = "Cette quête contient déjà une activité portant ce nom.";
        }

        // Même motif que « quantite » de Views/js/regex.js, mais strictement positive.
        if ($quantite === '') {
            $errors['quantite'] = "La quantité est obligatoire.";
        } elseif (!preg_match('/^(?:0|[1-9]\d{0,5})(?:\.\d)?$/', $quantite) || (float) $quantite <= 0) {
            $errors['quantite'] = "La quantité doit être un nombre supérieur à 0 avec au plus une décimale (ex. 2.5).";
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = "La description ne doit pas dépasser 255 caractères.";
        }
        return $errors;
    }
}
