<?php
// Guildes · MÉTIER 10 : événements guilde contre guilde (ou internes), RSVP, rappels, résultat automatique.
// Score d'une guilde = XP de base (quêtes et messages) gagnée du jour de début au jour de fin par ses participants « oui ».
require_once __DIR__ . '/guildeNiveauXpC.php';
require_once __DIR__ . '/guildeEmailC.php';
require_once __DIR__ . '/../../Models/guildeEvenement.php';
require_once __DIR__ . '/../../Models/guildeParticipation.php';

class GuildeEvenementC extends GuildeMetierC
{
    public const REPONSES = ['oui' => 'Je participe', 'peut_etre' => 'Peut-être'];
    public const STATUTS = ['propose' => 'En attente de l’adversaire', 'accepte' => 'Confirmé', 'refuse' => 'Refusé', 'annule' => 'Annulé', 'termine' => 'Terminé'];
    public const XP_PARTICIPATION = 20;
    public const XP_VICTOIRE = 50;
    private const DUREE_MAX_JOURS = 14;

    public function lister(int $idGuilde, int $idU): array
    {
        return $this->q(
            "SELECT e.*, g.nom AS guilde, a.nom AS adversaire, v.nom AS vainqueur, p.reponse AS ma_reponse, (e.date_debut > NOW()) AS a_venir,
                    (SELECT COUNT(*) FROM guilde_participation x WHERE x.id_evenement = e.id_evenement AND x.reponse = 'oui') AS nb_oui,
                    (SELECT COUNT(*) FROM guilde_participation x WHERE x.id_evenement = e.id_evenement AND x.reponse = 'peut_etre') AS nb_peut_etre
             FROM guilde_evenement e JOIN guilde g ON g.id_guilde = e.id_guilde
             LEFT JOIN guilde a ON a.id_guilde = e.id_adversaire
             LEFT JOIN guilde v ON v.id_guilde = e.id_vainqueur
             LEFT JOIN guilde_participation p ON p.id_evenement = e.id_evenement AND p.id_utilisateur = ?
             WHERE e.id_guilde = ? OR e.id_adversaire = ?
             ORDER BY (e.statut IN ('propose', 'accepte')) DESC, e.date_debut", [$idU, $idGuilde, $idGuilde]
        )->fetchAll();
    }

    public function adversaires(int $idGuilde): array
    {
        return $this->q('SELECT id_guilde, nom FROM guilde WHERE id_guilde <> ? ORDER BY nom', [$idGuilde])->fetchAll();
    }

    // « 2026-12-24T18:30 » (champ datetime-local) -> « 2026-12-24 18:30:00 », ou null
    public static function dateHeure(string $s): ?string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $s);
        return $d && $d->format('Y-m-d\TH:i') === $s ? $d->format('Y-m-d H:i:s') : null;
    }

    private function addEvenement(GuildeEvenement $evenement): void
    {
        $this->q(
            'INSERT INTO guilde_evenement (id_guilde, id_adversaire, id_createur, titre, description, date_debut, date_fin, statut)
             VALUES (:id_guilde, :id_adversaire, :id_createur, :titre, :description, :date_debut, :date_fin, :statut)',
            [
                'id_guilde' => $evenement->getIdGuilde(),
                'id_adversaire' => $evenement->getIdAdversaire(),
                'id_createur' => $evenement->getIdCreateur(),
                'titre' => $evenement->getTitre(),
                'description' => $evenement->getDescription(),
                'date_debut' => $evenement->getDateDebut(),
                'date_fin' => $evenement->getDateFin(),
                'statut' => $evenement->getStatut(),
            ]
        );
        $evenement->setId((int) $this->db->lastInsertId());
    }

    // Create ou Update : une seule réponse par membre et par événement, seulement s'il est ouvert à sa guilde.
    private function saveParticipation(GuildeParticipation $participation): int
    {
        $g = $participation->getIdGuilde();
        return $this->q(
            "INSERT INTO guilde_participation (id_evenement, id_utilisateur, id_guilde, reponse)
             SELECT id_evenement, :id_utilisateur, :id_guilde, :reponse FROM guilde_evenement
             WHERE id_evenement = :id_evenement AND (id_guilde = :organisatrice OR (id_adversaire = :adversaire AND statut = 'accepte'))
               AND statut IN ('propose', 'accepte') AND date_debut > NOW()
             ON DUPLICATE KEY UPDATE reponse = VALUES(reponse), id_guilde = VALUES(id_guilde)",
            [
                'id_utilisateur' => $participation->getIdUtilisateur(),
                'id_guilde' => $g,
                'reponse' => $participation->getReponse(),
                'id_evenement' => $participation->getIdEvenement(),
                'organisatrice' => $g,
                'adversaire' => $g,
            ]
        )->rowCount();
    }

    private function creer(array $post, int $idGuilde, int $idU): array
    {
        $titre = GuildeC::espaces(self::champ($post, 'titre'));
        $desc = self::champ($post, 'description');
        $debut = self::dateHeure(self::champ($post, 'date_debut'));
        $fin = self::dateHeure(self::champ($post, 'date_fin'));
        $adv = self::champ($post, 'id_adversaire') === '' ? null : (self::entier($post, 'id_adversaire', 1, PHP_INT_MAX) ?? 0);
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150 || mb_strlen($desc) > 500) {
            return self::ko('Titre de 3 à 150 caractères, description de 500 au plus.', 'evenements');
        }
        if ($adv !== null && ($adv === $idGuilde || !$this->val('SELECT 1 FROM guilde WHERE id_guilde = ?', [$adv]))) {
            return self::ko('Choisissez une autre guilde comme adversaire.', 'evenements');
        }
        if ($debut === null || $fin === null || $debut <= (string) $this->val('SELECT NOW()') || $fin < date('Y-m-d H:i:s', strtotime($debut . ' +30 minutes'))
            || $fin > date('Y-m-d H:i:s', strtotime($debut . ' +' . self::DUREE_MAX_JOURS . ' days'))) {
            return self::ko('L’événement doit commencer dans le futur et durer de 30 minutes à ' . self::DUREE_MAX_JOURS . ' jours.', 'evenements');
        }
        $this->addEvenement(new GuildeEvenement($idGuilde, $titre, $debut, $fin, $desc, $adv, $idU, $adv === null ? 'accepte' : 'propose'));
        if ($adv !== null) {
            $nom = $this->nomGuilde($idGuilde);
            foreach ($this->officiers($adv) as $o) {
                (new GuildeEmailC())->ajouter((int) $o['id_utilisateur'], "Défi de « $nom »", "Bonjour,\n\nLa guilde « $nom » vous défie : « $titre », le " . substr($debut, 0, 16) . ".\nAcceptez ou refusez depuis la page Guildes.\n\nL’équipe YallaQuest");
            }
        }
        return self::ok($adv === null ? 'L’événement est créé.' : 'Le défi est envoyé aux officiers adverses.', 'evenements');
    }

    public function traiter(array $post, int $idGuilde, int $idU): array
    {
        if ($this->role($idGuilde, $idU) === null) {
            return self::ko('Rejoignez d’abord une guilde.', 'guildes');
        }
        $action = self::champ($post, 'action');
        $officier = $this->estOfficier($idGuilde, $idU);
        if ($action === 'creer') {
            return $officier ? $this->creer($post, $idGuilde, $idU) : self::ko('Seuls le chef et les officiers créent des événements.', 'evenements');
        }
        $id = self::entier($post, 'id_evenement', 1, PHP_INT_MAX) ?? 0;
        $a = [$id, $idGuilde];
        switch ($action) {
            case 'rsvp':
                $rep = self::champ($post, 'reponse');
                if (!isset(self::REPONSES[$rep])) {
                    return self::ko('Choisissez une réponse.', 'evenements');
                }
                $this->saveParticipation(new GuildeParticipation($id, $idU, $idGuilde, $rep));
                $inscrit = $this->val('SELECT 1 FROM guilde_participation p JOIN guilde_evenement e ON e.id_evenement = p.id_evenement
                                       WHERE p.id_evenement = ? AND p.id_utilisateur = ? AND p.reponse = ? AND e.date_debut > NOW()', [$id, $idU, $rep]);
                return $inscrit ? self::ok('Votre réponse est enregistrée.', 'evenements') : self::ko('Les réponses sont closes pour cet événement.', 'evenements');
            case 'accepter':
            case 'refuser':
                $n = $officier ? $this->q("UPDATE guilde_evenement SET statut = ? WHERE id_evenement = ? AND id_adversaire = ? AND statut = 'propose' AND date_debut > NOW()",
                    array_merge([$action === 'accepter' ? 'accepte' : 'refuse'], $a))->rowCount() : 0;
                return $n ? self::ok($action === 'accepter' ? 'Défi accepté.' : 'Défi refusé.', 'evenements') : self::ko('Vous ne pouvez pas répondre à ce défi.', 'evenements');
            case 'annuler':
                $n = $officier ? $this->q("UPDATE guilde_evenement SET statut = 'annule' WHERE id_evenement = ? AND id_guilde = ? AND statut IN ('propose', 'accepte') AND date_debut > NOW()", $a)->rowCount() : 0;
                return $n ? self::ok('L’événement est annulé.', 'evenements') : self::ko('Cet événement ne peut plus être annulé.', 'evenements');
        }
        return self::ko('Action inconnue.', 'evenements');
    }

    // Tâche planifiée : rappels 24 h avant, défis sans réponse annulés, événements finis clôturés.
    public function executerTache(): int
    {
        $n = $this->q("UPDATE guilde_evenement SET statut = 'annule' WHERE statut = 'propose' AND date_debut <= NOW()")->rowCount();
        $rappels = $this->q("SELECT p.*, e.titre, e.date_debut FROM guilde_participation p JOIN guilde_evenement e ON e.id_evenement = p.id_evenement
                             WHERE p.rappel_envoye = 0 AND e.statut = 'accepte' AND e.date_debut > NOW() AND e.date_debut <= NOW() + INTERVAL 24 HOUR")->fetchAll();
        foreach ($rappels as $r) {
            $this->transaction(function () use ($r) {
                $this->q('UPDATE guilde_participation SET rappel_envoye = 1 WHERE id_evenement = ? AND id_utilisateur = ?', [$r['id_evenement'], $r['id_utilisateur']]);
                (new GuildeEmailC())->ajouter((int) $r['id_utilisateur'], "Rappel : {$r['titre']}", "Bonjour,\n\nL’événement « {$r['titre']} » commence le " . substr($r['date_debut'], 0, 16) . ".\n\nL’équipe YallaQuest");
            });
            $n++;
        }
        $finis = $this->q("SELECT * FROM guilde_evenement WHERE statut = 'accepte' AND date_fin <= NOW()")->fetchAll();
        foreach ($finis as $e) {
            $this->transaction(fn () => $this->cloturer($e));
            $n++;
        }
        return $n;
    }

    private function score(array $e, int $idGuilde): int
    {
        return (int) $this->val(
            "SELECT COALESCE(SUM(x.xp_base), 0) FROM guilde_journal x
             JOIN guilde_participation p ON p.id_utilisateur = x.id_utilisateur AND p.id_guilde = x.id_guilde
             WHERE p.id_evenement = ? AND p.reponse = 'oui' AND x.id_guilde = ? AND x.type IN ('quete', 'message')
               AND DATE(x.date_journal) BETWEEN DATE(?) AND DATE(?)", [$e['id_evenement'], $idGuilde, $e['date_debut'], $e['date_fin']]);
    }

    private function cloturer(array $e): void
    {
        // Les deux guildes sont verrouillées d'abord, toujours dans le même ordre (pas d'interblocage).
        $this->q('SELECT id_guilde FROM guilde WHERE id_guilde IN (?, ?) ORDER BY id_guilde FOR UPDATE', [$e['id_guilde'], $e['id_adversaire'] ?? 0]);
        if ($this->q("UPDATE guilde_evenement SET statut = 'termine' WHERE id_evenement = ? AND statut = 'accepte'", [$e['id_evenement']])->rowCount() !== 1) {
            return;
        }
        $xp = new GuildeNiveauXpC();
        if ($e['id_adversaire'] !== null) {
            $s1 = $this->score($e, (int) $e['id_guilde']);
            $s2 = $this->score($e, (int) $e['id_adversaire']);
            $v = $s1 === $s2 ? null : (int) ($s1 > $s2 ? $e['id_guilde'] : $e['id_adversaire']);
            $this->q('UPDATE guilde_evenement SET score_guilde = ?, score_adversaire = ?, id_vainqueur = ? WHERE id_evenement = ?', [$s1, $s2, $v, $e['id_evenement']]);
            if ($v !== null) {
                $xp->ajouter($v, null, 'victoire', (string) $e['id_evenement'], self::XP_VICTOIRE);
                $this->historiser($v, null, 'victoire', "Victoire dans « {$e['titre']} ».");
            }
        }
        // Présents : « oui », et toujours membres de la guilde pour laquelle ils se sont inscrits.
        foreach ($this->q("SELECT p.id_utilisateur, p.id_guilde FROM guilde_participation p
                           JOIN adherer a ON a.id_utilisateur = p.id_utilisateur AND a.id_guilde = p.id_guilde
                           WHERE p.id_evenement = ? AND p.reponse = 'oui'", [$e['id_evenement']])->fetchAll() as $p) {
            $xp->ajouter((int) $p['id_guilde'], (int) $p['id_utilisateur'], 'evenement', (string) $e['id_evenement'], self::XP_PARTICIPATION);
        }
    }
}
