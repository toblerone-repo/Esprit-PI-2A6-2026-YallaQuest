<?php
// Eya : CRUD des types d'activité (table type_act).
/* =====================================================================
   Même forme que CategorieC du cours (gestion_produit/controller) :
   une méthode par opération, chacune avec sa requête préparée.

   $typeActC = new TypeActC();
   $typeActC->listTypes()                 -> types + nombre d'activités et de quêtes qui les utilisent
   $typeActC->afficheTypes()              -> liste courte pour les listes déroulantes
   $typeActC->getType($id)                -> tableau ou false
   $typeActC->addType($type)              -> ajoute un objet TypeAct
   $typeActC->updateType($type)           -> modifie un objet TypeAct
   $typeActC->deleteType($id)             -> 1 supprimé, 0 introuvable, -1 encore utilisé
   $typeActC->verifierType($_POST, $id)   -> tableau d'erreurs (vide = valide)

   Un type = un nom ET une unité (ex. « Activité physique » en minutes et en
   répétitions sont deux types). Le doublon est donc contrôlé sur la paire.
   ===================================================================== */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/typeAct.php';

class TypeActC {

    private static function erreurSql(Exception $e) {
        error_log('SQL type d\'activité : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    // jointure : nombre d'activités et de quêtes qui utilisent chaque type
    public function listTypes() {
        $sql = "SELECT t.id_type_act, t.nom, t.unite_mesure,
                       COUNT(a.id_activite) AS nb_activites,
                       COUNT(DISTINCT a.id_quete) AS nb_quetes
                FROM type_act t
                LEFT JOIN activite_quete a ON a.id_type_act = t.id_type_act
                GROUP BY t.id_type_act, t.nom, t.unite_mesure
                ORDER BY t.nom ASC, t.unite_mesure ASC";
        $db = config::getConnexion();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function afficheTypes() {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT id_type_act, nom, unite_mesure FROM type_act ORDER BY nom ASC, unite_mesure ASC");
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function getType($id) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM type_act WHERE id_type_act = :id");
            $query->execute(['id' => (int) $id]);
            return $query->fetch(); // false si introuvable
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function addType($type) {
        $sql = "INSERT INTO type_act (id_type_act, nom, unite_mesure) VALUES (NULL, :nom, :unite)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $type->getNom(),
                'unite' => $type->getUniteMesure()
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function updateType($type) {
        $sql = "UPDATE type_act SET nom = :nom, unite_mesure = :unite WHERE id_type_act = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $type->getId(),
                'nom' => $type->getNom(),
                'unite' => $type->getUniteMesure()
            ]);
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    public function nbActivites($id) {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT COUNT(*) FROM activite_quete WHERE id_type_act = :id");
            $query->execute(['id' => (int) $id]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            self::erreurSql($e);
        }
    }

    // 1 supprimé, 0 introuvable, -1 encore utilisé par des activités (rien n'est supprimé).
    public function deleteType($id) {
        if (!$this->getType($id)) {
            return 0;
        }
        if ($this->nbActivites($id) > 0) {
            return -1;
        }
        $db = config::getConnexion();
        $req = $db->prepare("DELETE FROM type_act WHERE id_type_act = :id");
        $req->bindValue(':id', (int) $id, PDO::PARAM_INT);
        try {
            $req->execute();
        } catch (PDOException $e) {
            // Code 23000 : une activité a été ajoutée entre-temps, la clé étrangère refuse.
            if ($e->getCode() == 23000) {
                return -1;
            }
            self::erreurSql($e);
        }
        return $req->rowCount();
    }

    // Même nom ET même unité (sans tenir compte des majuscules) = doublon.
    public function typeExiste($nom, $unite, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM type_act WHERE LOWER(nom) = LOWER(:nom) AND LOWER(COALESCE(unite_mesure, '')) = LOWER(:unite)";
        $params = ['nom' => $nom, 'unite' => $unite];
        if ($exclureId !== null) {
            $sql .= " AND id_type_act != :id";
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

    // Contrôle de saisie côté serveur : mêmes motifs que « libelle » et « unite » de Views/js/regex.js.
    public function verifierType(array $data, $id = null) {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $unite = trim((string) ($data['unite_mesure'] ?? ''));

        if ($nom === '') {
            $errors['nom'] = "Le nom est obligatoire.";
        } elseif (!preg_match("/^(?=.{2,50}$)\p{L}[\p{L}\p{M}]*(?:[ '’-]\p{L}[\p{L}\p{M}]*)*$/u", $nom)) {
            $errors['nom'] = "Utilise 2 à 50 lettres (espaces, tirets et apostrophes acceptés), sans chiffre.";
        }

        if ($unite === '') {
            $errors['unite_mesure'] = "L'unité de mesure est obligatoire.";
        } elseif (!preg_match('/^(?=.{1,20}$)[\p{L}%°\/]+(?: [\p{L}%°\/]+)*$/u', $unite)) {
            $errors['unite_mesure'] = "L'unité ne peut contenir que des lettres et % ° / (ex. grammes, km/h).";
        }

        if (empty($errors) && $this->typeExiste($nom, $unite, $id)) {
            $errors['nom'] = "Ce type existe déjà avec cette unité de mesure.";
        }
        return $errors;
    }
}
