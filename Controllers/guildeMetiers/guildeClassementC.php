<?php
// Guildes · MÉTIER 3 : classement (semaine, depuis le début) calculé par la tâche planifiée, et statistiques.
require_once __DIR__ . '/guildeMetierC.php';

class GuildeClassementC extends GuildeMetierC
{
    public const DEBUT = '2000-01-01';   // date_ref du classement « depuis le début »
    private const JOURS = 30;

    private function lundi(): string
    {
        return (string) $this->val('SELECT DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)');
    }

    public function executerTache(): int
    {
        foreach (['semaine' => $this->lundi(), 'total' => self::DEBUT] as $periode => $ref) {
            $this->transaction(function () use ($periode, $ref) {
                $this->calculer($periode, $ref);
            });
        }
        return (int) $this->val('SELECT COUNT(*) FROM guilde');
    }

    // Le résultat calculé est rangé en JSON dans guilde.classement et adherer.classement, par période.
    private function calculer(string $periode, string $ref): void
    {
        $xp = 'x.type IN ' . self::TYPES_XP . ' AND x.date_journal >= ?';
        $rows = $this->q(
            "SELECT g.id_guilde,
                    (SELECT COALESCE(SUM(x.xp), 0) FROM guilde_journal x WHERE x.id_guilde = g.id_guilde AND $xp) AS xp,
                    (SELECT COUNT(*) FROM guilde_journal x WHERE x.id_guilde = g.id_guilde AND $xp) AS activite,
                    (SELECT COUNT(*) FROM guilde_evenement e WHERE e.id_vainqueur = g.id_guilde AND e.date_fin >= ?) AS victoires
             FROM guilde g ORDER BY xp DESC, victoires DESC, activite DESC, g.id_guilde", [$ref, $ref, $ref]
        )->fetchAll();
        foreach (self::rangs($rows, ['xp', 'victoires', 'activite']) as $r) {
            $this->ranger('guilde', 'id_guilde = ?', [$r['id_guilde']], $periode, $ref,
                ['rang' => $r['rang'], 'xp' => (int) $r['xp'], 'activite' => (int) $r['activite'], 'victoires' => (int) $r['victoires']]);
        }
        $membres = $this->q(
            "SELECT a.id_guilde, a.id_utilisateur, COALESCE(SUM(x.xp), 0) AS xp, COUNT(x.id_journal) AS activite
             FROM adherer a LEFT JOIN guilde_journal x ON x.id_guilde = a.id_guilde AND x.id_utilisateur = a.id_utilisateur AND $xp
             GROUP BY a.id_guilde, a.id_utilisateur ORDER BY a.id_guilde, xp DESC, activite DESC, a.id_utilisateur", [$ref]
        )->fetchAll();
        $parGuilde = [];
        foreach ($membres as $m) {
            $parGuilde[$m['id_guilde']][] = $m;
        }
        foreach ($parGuilde as $liste) {
            foreach (self::rangs($liste, ['xp', 'activite']) as $m) {
                $this->ranger('adherer', 'id_guilde = ? AND id_utilisateur = ?', [$m['id_guilde'], $m['id_utilisateur']], $periode, $ref,
                    ['rang' => $m['rang'], 'xp' => (int) $m['xp'], 'activite' => (int) $m['activite']]);
            }
        }
    }

    // $table et $cond viennent du code, jamais d'un formulaire.
    private function ranger(string $table, string $cond, array $cle, string $periode, string $ref, array $valeurs): void
    {
        $c = self::lireJson($this->val("SELECT classement FROM $table WHERE $cond", $cle));
        $c[$periode] = ['ref' => $ref] + $valeurs;
        $this->q("UPDATE $table SET classement = ? WHERE $cond", array_merge([self::json($c)], $cle));
    }

    // Lignes d'une période, triées par rang ; celles d'une semaine passée sont ignorées.
    private function lire(array $rows, string $periode): array
    {
        $ref = $periode === 'total' ? self::DEBUT : $this->lundi();
        $res = [];
        foreach ($rows as $r) {
            $c = self::lireJson($r['classement'])[$periode] ?? null;
            if ($c !== null && $c['ref'] === $ref) {
                unset($r['classement']);
                $res[] = $r + $c;
            }
        }
        usort($res, static fn ($a, $b) => $a['rang'] <=> $b['rang']);
        return $res;
    }

    // Mêmes valeurs = même rang (1, 2, 2, 4).
    public static function rangs(array $lignes, array $cles): array
    {
        $prec = null;
        $rang = 0;
        foreach ($lignes as $i => &$l) {
            $val = array_map(static fn ($c) => (int) $l[$c], $cles);
            if ($val !== $prec) {
                $rang = $i + 1;
                $prec = $val;
            }
            $l['rang'] = $rang;
        }
        return $lignes;
    }

    public function guildes(string $periode): array
    {
        return $this->lire($this->q('SELECT id_guilde, nom, classement FROM guilde ORDER BY nom')->fetchAll(), $periode);
    }

    public function membresClasses(string $periode, int $idGuilde): array
    {
        $rows = $this->lire($this->q('SELECT a.id_utilisateur, a.classement, u.pseudo, u.prenom, u.nom FROM adherer a
            JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur WHERE a.id_guilde = ? ORDER BY u.id_utilisateur', [$idGuilde])->fetchAll(), $periode);
        foreach ($rows as &$r) {
            $r['nom_affiche'] = GuildeC::nomAffiche($r['pseudo'], $r['prenom'], $r['nom']);
        }
        return $rows;
    }

    // XP et membres actifs des 30 derniers jours, relus directement dans le journal.
    private function parJour(int $idGuilde): array
    {
        $debut = (string) $this->val('SELECT DATE_SUB(CURDATE(), INTERVAL ' . (self::JOURS - 1) . ' DAY)');
        $types = self::TYPES_XP;
        $total = (int) $this->val("SELECT COALESCE(SUM(xp), 0) FROM guilde_journal WHERE id_guilde = ? AND type IN $types AND date_journal < ?", [$idGuilde, $debut]);
        $jours = $this->q("SELECT DATE(date_journal) AS jour, SUM(xp) AS xp, COUNT(DISTINCT id_utilisateur) AS actifs FROM guilde_journal
                           WHERE id_guilde = ? AND type IN $types AND date_journal >= ? GROUP BY DATE(date_journal)", [$idGuilde, $debut])->fetchAll(PDO::FETCH_UNIQUE);
        $res = [];
        for ($i = 0, $d = new DateTimeImmutable($debut); $i < self::JOURS; $i++, $d = $d->modify('+1 day')) {
            $j = $jours[$d->format('Y-m-d')] ?? ['xp' => 0, 'actifs' => 0];
            $total += (int) $j['xp'];
            $res[] = ['jour' => $d->format('d/m'), 'actifs' => (int) $j['actifs'], 'xp' => $total];
        }
        return $res;
    }

    // Données des graphiques : 30 derniers jours et cinq meilleurs contributeurs.
    public function graphiques(int $idGuilde): array
    {
        $s = $this->parJour($idGuilde);
        $top = array_slice(array_filter($this->membresClasses('total', $idGuilde), static fn ($m) => $m['xp'] > 0), 0, 5);
        return ['jours' => array_column($s, 'jour'), 'actifs' => array_column($s, 'actifs'), 'xp' => array_column($s, 'xp'),
            'noms' => array_column($top, 'nom_affiche'), 'contributions' => array_column($top, 'xp')];
    }
}
