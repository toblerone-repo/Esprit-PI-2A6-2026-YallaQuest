<?php
// Guildes · MÉTIER 5 : membres inactifs. Tâche planifiée : avertissement par e-mail, puis après un délai,
// rétrogradation ou retrait. Chef inactif : le rôle passe à l'officier actif qui a le plus d'XP sur 30 jours.
// Désactivé par défaut : le chef l'active dans les réglages de sa guilde.
require_once __DIR__ . '/guildeMetierC.php';
require_once __DIR__ . '/guildeEmailC.php';

class GuildeInactiviteC extends GuildeMetierC
{
    public const ACTIONS = ['retrograder' => 'Rétrograder', 'retirer' => 'Retirer de la guilde'];

    public function regles(int $idGuilde): array
    {
        return $this->q('SELECT inactivite_active AS actif, jours_inactif, jours_delai, action_inactif AS action FROM guilde WHERE id_guilde = ?', [$idGuilde])->fetch()
            ?: ['actif' => 0, 'jours_inactif' => 14, 'jours_delai' => 7, 'action' => 'retrograder'];
    }

    // Membres avec leur dernière activité (guilde, journal, votes, publications) et le badge « inactif ».
    public function membresAvecActivite(int $idGuilde): array
    {
        $seuil = (int) $this->regles($idGuilde)['jours_inactif'];
        $membres = $this->membres($idGuilde);
        foreach ($membres as &$m) {
            $u = $m['id_utilisateur'];
            $r = $this->q(
                'SELECT MAX(d) AS derniere, DATEDIFF(CURDATE(), DATE(MAX(d))) AS jours FROM (
                    SELECT CAST(date_adhesion AS DATETIME) AS d FROM adherer WHERE id_utilisateur = ? AND id_guilde = ?
                    UNION ALL SELECT guilde_derniere_visite FROM utilisateur WHERE id_utilisateur = ?
                    UNION ALL SELECT MAX(date_journal) FROM guilde_journal WHERE id_utilisateur = ? AND type IN ' . self::TYPES_XP . '
                    UNION ALL SELECT CAST(MAX(date_validation) AS DATETIME) FROM realiser WHERE id_utilisateur = ?
                    UNION ALL SELECT CAST(MAX(date_vote) AS DATETIME) FROM voter WHERE id_utilisateur = ?
                    UNION ALL SELECT CAST(MAX(date_publication) AS DATETIME) FROM publication WHERE id_utilisateur = ?
                 ) t', [$u, $idGuilde, $u, $u, $u, $u, $u]
            )->fetch();
            $m['derniere_activite'] = $r['derniere'];
            $m['jours'] = max(0, (int) $r['jours']);
            $m['inactif'] = $m['jours'] >= $seuil;
        }
        return $membres;
    }

    public function historique(int $idGuilde): array
    {
        return $this->q("SELECT titre AS type, contenu AS detail, date_journal AS date_action FROM guilde_journal WHERE id_guilde = ? AND type = 'historique' ORDER BY id_journal DESC LIMIT 30", [$idGuilde])->fetchAll();
    }

    private function updateRegles(Guilde $guilde, int $id): void
    {
        $this->q(
            'UPDATE guilde SET inactivite_active = :actif, jours_inactif = :jours_inactif, jours_delai = :jours_delai, action_inactif = :action WHERE id_guilde = :id',
            [
                'actif' => (int) $guilde->getInactiviteActive(),
                'jours_inactif' => $guilde->getJoursInactif(),
                'jours_delai' => $guilde->getJoursDelai(),
                'action' => $guilde->getActionInactif(),
                'id' => $id,
            ]
        );
    }

    public function executerTache(): int
    {
        $n = 0;
        foreach ($this->q('SELECT id_guilde FROM guilde WHERE inactivite_active = 1')->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $n += $this->transaction(fn () => $this->traiterGuilde((int) $id));
        }
        return $n;
    }

    private function traiterGuilde(int $idGuilde): int
    {
        $this->q('SELECT id_guilde FROM guilde WHERE id_guilde = ? FOR UPDATE', [$idGuilde]);
        $regles = $this->regles($idGuilde);
        $guilde = $this->nomGuilde($idGuilde);
        $emails = new GuildeEmailC();
        $n = 0;
        foreach ($this->membresAvecActivite($idGuilde) as $m) {
            $u = (int) $m['id_utilisateur'];
            if (!$m['inactif']) {
                if ($m['date_avertissement'] !== null) {   // redevenu actif : le compteur repart de zéro
                    $this->q('UPDATE adherer SET date_avertissement = NULL WHERE id_guilde = ? AND id_utilisateur = ?', [$idGuilde, $u]);
                }
                continue;
            }
            if ($m['date_avertissement'] === null) {
                $this->q('UPDATE adherer SET date_avertissement = NOW() WHERE id_utilisateur = ? AND id_guilde = ?', [$u, $idGuilde]);
                $emails->ajouter($u, "Vous êtes inactif dans « $guilde »",
                    "Bonjour,\n\nVous êtes inactif depuis {$m['jours']} jours dans la guilde « $guilde ».\nSans activité sous {$regles['jours_delai']} jours, une action automatique sera appliquée.\n\nL’équipe YallaQuest");
                $this->historiser($idGuilde, $u, 'avertissement', "{$m['nom_affiche']} a été averti : inactif depuis {$m['jours']} jours.");
                $n++;
                continue;
            }
            $attente = (int) $this->val('SELECT TIMESTAMPDIFF(DAY, ?, NOW())', [$m['date_avertissement']]);
            if ($attente < (int) $regles['jours_delai']) {
                continue;
            }
            $n += $this->sanctionner($idGuilde, $guilde, $m, $regles['action'], $emails);
        }
        return $n;
    }

    private function sanctionner(int $idGuilde, string $guilde, array $m, string $action, GuildeEmailC $emails): int
    {
        $u = (int) $m['id_utilisateur'];
        if ($m['role'] === 'chef') {
            $nouveau = $this->successeur($idGuilde, $u);
            if ($nouveau === null) {
                return 0;   // aucun officier actif : le chef garde son rôle
            }
            $this->changerChef($idGuilde, $u, (int) $nouveau['id_utilisateur']);
            $this->q('UPDATE adherer SET date_avertissement = NULL WHERE id_guilde = ? AND id_utilisateur = ?', [$idGuilde, $u]);
            $this->historiser($idGuilde, (int) $nouveau['id_utilisateur'], 'succession', "{$m['nom_affiche']} est inactif : {$nouveau['nom_affiche']} devient chef de la guilde.");
            $emails->ajouter((int) $nouveau['id_utilisateur'], "Vous êtes chef de « $guilde »", "Bonjour,\n\nLe chef étant inactif, vous devenez chef de la guilde « $guilde ».\n\nL’équipe YallaQuest");
            $emails->ajouter($u, "Changement de chef dans « $guilde »", "Bonjour,\n\nÀ cause de votre inactivité, {$nouveau['nom_affiche']} est maintenant chef de « $guilde ».\n\nL’équipe YallaQuest");
            return 1;
        }
        if ($action === 'retirer') {
            $this->q('DELETE FROM adherer WHERE id_utilisateur = ? AND id_guilde = ?', [$u, $idGuilde]);
            $this->q('UPDATE utilisateur SET id_guilde = NULL WHERE id_utilisateur = ? AND id_guilde = ?', [$u, $idGuilde]);
            $this->historiser($idGuilde, $u, 'retrait', "{$m['nom_affiche']} a été retiré : inactif depuis {$m['jours']} jours.");
            $emails->ajouter($u, "Vous avez quitté « $guilde »", "Bonjour,\n\nVous avez été retiré de la guilde « $guilde » pour inactivité.\n\nL’équipe YallaQuest");
            return 1;
        }
        if ($m['role'] !== 'officier') {
            return 0;   // un simple membre ne peut pas être rétrogradé plus bas : il garde le badge « inactif »
        }
        $this->definirRole($idGuilde, $u, 'membre');
        $this->historiser($idGuilde, $u, 'retrogradation', "{$m['nom_affiche']} redevient membre : inactif depuis {$m['jours']} jours.");
        $emails->ajouter($u, "Changement de rôle dans « $guilde »", "Bonjour,\n\nÀ cause de votre inactivité, vous n’êtes plus officier de « $guilde ».\n\nL’équipe YallaQuest");
        return 1;
    }

    private function successeur(int $idGuilde, int $chef): ?array
    {
        $candidats = array_filter($this->membresAvecActivite($idGuilde), static fn ($m) => $m['role'] === 'officier' && !$m['inactif']);
        foreach ($candidats as &$c) {
            $c['xp30'] = (int) $this->val('SELECT COALESCE(SUM(xp), 0) FROM guilde_journal WHERE id_guilde = ? AND id_utilisateur = ? AND date_journal >= NOW() - INTERVAL 30 DAY', [$idGuilde, $c['id_utilisateur']]);
        }
        unset($c);
        usort($candidats, static fn ($a, $b) => [$b['xp30'], $b['derniere_activite']] <=> [$a['xp30'], $a['derniere_activite']]);
        return $candidats[0] ?? null;
    }

    // Le nouveau chef est écrit en premier : la guilde n'a jamais zéro chef.
    private function changerChef(int $idGuilde, int $ancien, int $nouveau): void
    {
        $this->definirRole($idGuilde, $nouveau, 'chef');
        $this->definirRole($idGuilde, $ancien, 'membre');
    }

    private function nommer(array $post, int $idGuilde, int $idU): array
    {
        $cible = self::entier($post, 'id_utilisateur', 1, PHP_INT_MAX) ?? 0;
        $role = self::champ($post, 'role');
        $actuel = $this->role($idGuilde, $cible);
        if ($actuel === null || $actuel === 'chef' || !in_array($role, ['officier', 'membre'], true)) {
            return self::ko('Ce changement de rôle est impossible.', 'membres');
        }
        $this->definirRole($idGuilde, $cible, $role);
        $this->historiser($idGuilde, $cible, 'role', $this->nomJoueur($cible) . " devient $role (décision du chef).");
        return self::ok('Le rôle est modifié.', 'membres');
    }

    public function traiter(array $post, int $idGuilde, int $idU): array
    {
        if ($this->role($idGuilde, $idU) !== 'chef') {
            return self::ko('Seul le chef de la guilde peut faire cette action.', 'guildes');
        }
        if (self::champ($post, 'action') === 'role') {
            return $this->transaction(fn () => $this->nommer($post, $idGuilde, $idU));
        }
        $x = self::entier($post, 'jours_inactif', 3, 365);
        $delai = self::entier($post, 'jours_delai', 1, 90);
        $action = self::champ($post, 'mesure');
        if ($x === null || $delai === null || !isset(self::ACTIONS[$action])) {
            return self::ko('Inactivité de 3 à 365 jours, délai de 1 à 90 jours.', 'reglages');
        }
        $guilde = new Guilde();
        $guilde->setInactiviteActive(isset($post['actif']));
        $guilde->setJoursInactif($x);
        $guilde->setJoursDelai($delai);
        $guilde->setActionInactif($action);
        $this->updateRegles($guilde, $idGuilde);
        return self::ok('Les règles d’inactivité sont enregistrées.', 'reglages');
    }
}
