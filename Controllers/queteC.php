<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/quete.php';

class QueteC
{
    // Guildes : une quête proposée n'est disponible qu'une fois adoptée (vote clos, pour > contre).
    // Une quête sans proposition (créée par un admin) l'est toujours. Même règle que GuildeC::statutProposition.
    const DISPONIBLE = "(NOT EXISTS (SELECT 1 FROM proposition p WHERE p.id_quete = q.id_quete)
        OR EXISTS (SELECT 1 FROM proposition p WHERE p.id_quete = q.id_quete AND p.date_limite_vote < CURDATE()
            AND (SELECT COUNT(*) FROM voter v WHERE v.id_proposition = p.id_proposition AND v.reponse_vote = 'pour')
              > (SELECT COUNT(*) FROM voter v WHERE v.id_proposition = p.id_proposition AND v.reponse_vote = 'contre')))";

    function listquetes(bool $disponiblesSeulement = false)
    {
        $sql = "SELECT q.id_quete, q.titre, q.difficulte, q.xp,
                       q.id_categorie, q.id_competence,
                       c.nom AS categorie, co.nom AS competence, 
                       (
                       SELECT COUNT(*)
                       FROM programmation AS p 
                       WHERE p.id_quete = q.id_quete
                       ) AS nb_programmations
                FROM quete AS q
                JOIN categorie AS c ON q.id_categorie = c.id_categorie
                JOIN competence AS co ON q.id_competence = co.id_competence"
            . ($disponiblesSeulement ? ' WHERE ' . self::DISPONIBLE : '');
        $db = config::getConnexion();

        try {
            $list = $db->query($sql);
            return $list->fetchAll();
        } catch (Exception $e) {
            die("Error: " . $e->getMessage());
        }
    }

    function rechercherQuetes(string $titre, ?int $id_competence, string $difficulte)
    {
        $sql = "SELECT q.id_quete, q.titre, q.difficulte, q.xp, 
                q.id_categorie, q.id_competence, 
                c.nom AS categorie, co.nom AS competence, 
                (
                       SELECT COUNT(*)
                       FROM programmation AS p 
                       WHERE p.id_quete = q.id_quete
                       ) AS nb_programmations
                FROM quete AS q
                JOIN categorie AS c ON q.id_categorie = c.id_categorie
                JOIN competence AS co ON q.id_competence =  co.id_competence
                WHERE 1=1
        ";

        $parametres = [];

        if ($titre !== "") {
            $sql .= " AND q.titre LIKE :titre";
            $parametres['titre'] = '%' . $titre . "%";
        };

        if ($id_competence !== null) {
            $sql .= " AND q.id_competence = :id_competence";
            $parametres['id_competence'] = $id_competence;
        };

        if ($difficulte !== "") {
            $sql .= " AND q.difficulte = :difficulte";
            $parametres['difficulte'] = $difficulte;
        };

        $db = config::getConnexion();

        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);

            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            throw new RuntimeException("Impossible de rechercher les quêtes.", 0, $e);
        };
    }

    function addQuete(Quete $quete)
    {
        $sql = "INSERT INTO quete (titre, difficulte, xp, id_categorie, id_competence)
                VALUES (:titre, :difficulte, :xp, :id_categorie, :id_competence)";

        $db = config::getConnexion();

        try {
            $query = $db->prepare($sql);
            $query->execute(
                [
                    'titre' => $quete->getTitre(),
                    'difficulte' => $quete->getDifficulte(),
                    'xp' => $quete->getXp(),
                    'id_categorie' => $quete->getIdCat(),
                    'id_competence' => $quete->getIdComp()
                ]
            );
        } catch (Exception $e) {
            die("Erreur: " . $e->getMessage());
        }
    }

    function updateQuete(Quete $quete, int $id)
    {
        try {
            $db = config::getConnexion();
            $query = $db->prepare('UPDATE quete
                SET titre = :titre, difficulte = :difficulte, xp = :xp,
                    id_categorie = :id_cat, id_competence = :id_comp
                WHERE id_quete = :id');
            $query->execute([
                'titre' => $quete->getTitre(),
                'difficulte' => $quete->getDifficulte(),
                'xp' => $quete->getXp(),
                'id_cat' => $quete->getIdCat(),
                'id_comp' => $quete->getIdComp(),
                'id' => $id
            ]);
            echo $query->rowCount() . " records UPDATED";
        } catch (PDOException $e) {
            $e->getMessage();
        }
    }

    function deleteQuete(int $id)
    {
        $sql = 'DELETE FROM quete WHERE id_quete = :id';
        $db = config::getConnexion();
        try {

            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            echo $query->rowCount() . " record(s) DELETED";
        } catch (PDOException $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function chargerQuete(int $id_quete)
    {

        $sql = 'SELECT * FROM quete WHERE id_quete = :id';
        $db = config::getConnexion();
        try {

            $query = $db->prepare($sql);
            $query->execute(['id' => $id_quete]);
            return $query->fetch();
        } catch (PDOException $e) {
            echo 'Error: ' . $e->getMessage();
        };
    }
}
