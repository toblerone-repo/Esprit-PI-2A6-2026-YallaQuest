<?php
// Eya : détection des abandons (back-office, consultation seulement).
/* =====================================================================
   $abandonC->abandons($jours) -> membres qui ont commencé une quête mais n'ont validé aucune
                                  activité de cette quête depuis au moins $jours jours.

   Règles :
   - Quête commencée = programmation dont la date de début est passée (date_debut <= aujourd'hui)
     et qui n'est pas encore validée (statut <> 'validee').
   - Comme dans le journal, une réalisation compte pour une programmation si sa date de validation
     est comprise entre date_debut et date_fin.
   - Inactivité = nombre de jours depuis la dernière activité validée pour cette quête, ou depuis
     le début de la programmation si aucune activité n'a encore été validée.
   - Une quête dont toutes les activités sont terminées (il ne reste qu'à la valider) n'est pas un abandon.
   ===================================================================== */

require_once __DIR__ . '/../config.php';

class AbandonC {

    // Durées d'inactivité proposées dans le filtre (en jours).
    const DUREES = [3, 7, 15, 30];

    public function abandons($jours) {
        $jours = in_array((int) $jours, self::DUREES, true) ? (int) $jours : 7;
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT y.*, DATEDIFF(CURDATE(), y.reference) AS jours_inactivite
                 FROM (
                     SELECT x.*, COALESCE(x.derniere_activite, x.date_debut) AS reference
                     FROM (
                         SELECT p.id_programmation, p.date_debut, p.date_fin,
                                u.nom, u.prenom, u.pseudo, q.titre,
                                (SELECT COUNT(*) FROM activite_quete a WHERE a.id_quete = p.id_quete) AS total,
                                (SELECT COUNT(*) FROM realiser r
                                   JOIN activite_quete a ON a.id_activite = r.id_activite
                                  WHERE a.id_quete = p.id_quete AND r.id_utilisateur = p.id_utilisateur
                                    AND r.date_validation BETWEEN p.date_debut AND p.date_fin) AS terminees,
                                (SELECT MAX(r.date_validation) FROM realiser r
                                   JOIN activite_quete a ON a.id_activite = r.id_activite
                                  WHERE a.id_quete = p.id_quete AND r.id_utilisateur = p.id_utilisateur
                                    AND r.date_validation BETWEEN p.date_debut AND p.date_fin) AS derniere_activite
                         FROM programmation p
                         JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur
                         JOIN quete q ON q.id_quete = p.id_quete
                         WHERE p.statut <> 'validee' AND p.date_debut <= CURDATE()
                     ) x
                     WHERE NOT (x.total > 0 AND x.terminees >= x.total)
                 ) y
                 WHERE DATEDIFF(CURDATE(), y.reference) >= :jours
                 ORDER BY jours_inactivite DESC, y.nom ASC, y.prenom ASC"
            );
            $query->bindValue(':jours', $jours, PDO::PARAM_INT);
            $query->execute();
            $lignes = $query->fetchAll();
        } catch (Exception $e) {
            error_log('SQL abandons : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        foreach ($lignes as &$l) {
            $l['total'] = (int) $l['total'];
            $l['terminees'] = (int) $l['terminees'];
            $l['jours_inactivite'] = (int) $l['jours_inactivite'];
            $l['expiree'] = $l['date_fin'] < date('Y-m-d');
        }
        unset($l);
        return $lignes;
    }
}
