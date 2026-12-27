<?php
// Accueil : chiffres réels de la base pour le tableau « Une progression pour chaque rythme ».
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/queteC.php';
require_once __DIR__ . '/../Models/programmation-quete.php';

class AccueilC
{
    // Niveaux proposés par le formulaire de quêtes, du plus doux au plus exigeant.
    private const NIVEAUX = ['Facile', 'Moyenne', 'Difficile'];

    /* Un élément par niveau : nom, quetes, xp_min, xp_max, xp_moyen, activites, competence, populaire,
       quetes_totem. Tableau vide si la base est indisponible ou sans quête : la page s'affiche quand même. */
    public function niveaux(?array $totem): array
    {
        try {
            $db = config::getConnexion(true);
            $quetes = $db->query(
                "SELECT q.difficulte, COUNT(*) AS quetes, MIN(q.xp) AS xp_min, MAX(q.xp) AS xp_max, ROUND(AVG(q.xp)) AS xp_moyen,
                        ROUND(AVG((SELECT COUNT(*) FROM activite_quete a WHERE a.id_quete = q.id_quete))) AS activites
                 FROM quete q WHERE " . QueteC::DISPONIBLE . ' GROUP BY q.difficulte'
            )->fetchAll(PDO::FETCH_UNIQUE);
            $competences = $db->query(
                "SELECT q.difficulte, c.nom, COUNT(*) AS nb
                 FROM quete q JOIN competence c ON c.id_competence = q.id_competence
                 WHERE " . QueteC::DISPONIBLE . ' GROUP BY q.difficulte, c.nom ORDER BY nb DESC, c.nom'
            )->fetchAll(PDO::FETCH_GROUP);
            $programmations = $db->query(
                'SELECT q.difficulte, COUNT(*) FROM programmation p JOIN quete q ON q.id_quete = p.id_quete GROUP BY q.difficulte'
            )->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            error_log('Accueil : ' . $e->getMessage());
            return [];
        }

        // « Populaire » : le niveau que les membres programment le plus.
        arsort($programmations);
        $populaire = array_key_first($programmations) ?? 'Moyenne';

        $niveaux = [];
        foreach (self::NIVEAUX as $nom) {
            if (!isset($quetes[$nom])) {
                continue;
            }
            $niveaux[] = [
                'nom' => $nom,
                'competence' => $competences[$nom][0]['nom'],
                'populaire' => $nom === $populaire,
                'quetes_totem' => $totem ? (int) ceil($totem['seuil'] / max(1, (int) $quetes[$nom]['xp_moyen'])) : null,
            ] + array_map('intval', $quetes[$nom]);
        }
        return $niveaux;
    }

    // Le totem le plus exigeant (nom, seuil), pour montrer combien de quêtes il demande.
    public function dernierTotem(): ?array
    {
        try {
            return config::getConnexion(true)
                ->query('SELECT nom, seuil FROM totem WHERE seuil > 0 ORDER BY seuil DESC, id_totem LIMIT 1')->fetch() ?: null;
        } catch (Throwable $e) {
            error_log('Accueil : ' . $e->getMessage());
            return null;
        }
    }

    // Jours laissés pour terminer une quête, tels que fixés par le modèle ProgrammationQuete.
    public function dureeQuete(): int
    {
        $programmation = new ProgrammationQuete(0, 0);
        return $programmation->getDateDebut()->diff($programmation->getDateFin())->days;
    }
}
