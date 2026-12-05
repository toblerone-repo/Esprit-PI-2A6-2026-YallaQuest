<?php
// Guildes · MÉTIER 2 : recommandation. Score sur 100 = langue 25 + niveau 20 + centres d'intérêt 25 + activité 20 + places 10.
// Une information non renseignée donne la moitié des points. Les guildes complètes sont exclues.
require_once __DIR__ . '/guildeNiveauXpC.php';

class GuildeRecommandationC extends GuildeMetierC
{
    public const LANGUES = ['fr' => 'Français', 'ar' => 'Arabe', 'tn' => 'Tunisien', 'en' => 'Anglais'];
    public const POIDS = ['langue' => 25, 'niveau' => 20, 'interets' => 25, 'activite' => 20, 'places' => 10];
    public const NB = 5;

    // Les cinq critères valent de 0 à 1 ; null = non renseigné.
    public static function score(array $criteres): int
    {
        $total = 0.0;
        foreach (self::POIDS as $cle => $poids) {
            $total += $poids * max(0, min(1, $criteres[$cle] ?? 0.5));
        }
        return (int) round($total);
    }

    private function ids(string $sql, array $p): array
    {
        return array_map('intval', $this->q($sql, $p)->fetchAll(PDO::FETCH_COLUMN));
    }

    public function preferences(int $idU): array
    {
        $u = $this->q('SELECT guilde_langue, guilde_interets FROM utilisateur WHERE id_utilisateur = ?', [$idU])->fetch() ?: [];
        return ['langue' => $u['guilde_langue'] ?? '', 'interets' => array_map('intval', self::lireJson($u['guilde_interets'] ?? null))];
    }

    public function profil(int $idGuilde): array
    {
        $g = $this->q('SELECT langue, interets FROM guilde WHERE id_guilde = ?', [$idGuilde])->fetch() ?: [];
        return ['langue' => $g['langue'] ?? '', 'interets' => array_map('intval', self::lireJson($g['interets'] ?? null))];
    }

    private function updateProfil(Guilde $guilde, int $id): void
    {
        $this->q('UPDATE guilde SET langue = :langue, interets = :interets WHERE id_guilde = :id',
            ['langue' => $guilde->getLangue(), 'interets' => self::json($guilde->getInterets()), 'id' => $id]);
    }

    public function recommander(int $idU): array
    {
        $pref = $this->preferences($idU);
        // Intérêts non déclarés : catégories des quêtes que le joueur a programmées.
        $interets = $pref['interets'] ?: $this->ids('SELECT DISTINCT q.id_categorie FROM programmation p JOIN quete q ON q.id_quete = p.id_quete WHERE p.id_utilisateur = ?', [$idU]);
        $niveau = self::niveauJoueur((int) $this->val('SELECT total_xp FROM utilisateur WHERE id_utilisateur = ?', [$idU]));
        $niveauxM = new GuildeNiveauXpC();
        $res = [];
        foreach ($this->q('SELECT id_guilde, nom, description FROM guilde')->fetchAll() as $g) {
            $id = (int) $g['id_guilde'];
            $xps = $this->ids('SELECT u.total_xp FROM adherer a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur WHERE a.id_guilde = ?', [$id]);
            $prog = $niveauxM->progression($id);
            $capacite = GuildeC::MEMBRES_MAX + $prog['places'];
            $nb = count($xps);
            if ($nb >= $capacite) {
                continue;
            }
            $profil = $this->profil($id);
            $gi = $profil['interets'] ?: $this->ids('SELECT DISTINCT q.id_categorie FROM proposition p JOIN quete q ON q.id_quete = p.id_quete WHERE p.id_guilde = ?', [$id]);
            $actifs = (int) $this->val('SELECT COUNT(DISTINCT x.id_utilisateur) FROM guilde_journal x JOIN adherer a ON a.id_utilisateur = x.id_utilisateur AND a.id_guilde = x.id_guilde
                                        WHERE x.id_guilde = ? AND x.type IN ' . self::TYPES_XP . ' AND x.date_journal >= NOW() - INTERVAL 14 DAY', [$id]);
            $moyen = $nb ? array_sum(array_map([self::class, 'niveauJoueur'], $xps)) / $nb : null;
            $c = [
                'langue' => $pref['langue'] === '' || $profil['langue'] === '' ? null : ($pref['langue'] === $profil['langue'] ? 1 : 0),
                'niveau' => $moyen === null ? null : 1 - min(1, abs($moyen - $niveau) / 5),
                'interets' => !$interets || !$gi ? null : count(array_intersect($interets, $gi)) / count($interets),
                'activite' => $nb ? $actifs / $nb : 0,
                'places' => ($capacite - $nb) / $capacite,
            ];
            $res[] = $g + ['score' => self::score($c), 'criteres' => $c, 'nb_membres' => $nb, 'capacite' => $capacite, 'niveau' => $prog['niveau']];
        }
        usort($res, static fn ($a, $b) => [$b['score'], $a['id_guilde']] <=> [$a['score'], $b['id_guilde']]);
        return array_slice($res, 0, self::NB);
    }

    public function traiter(array $post, int $idGuilde, int $idU): array
    {
        $guilde = self::champ($post, 'action') === 'guilde';
        $vue = $guilde ? 'reglages' : 'recommandations';
        if ($guilde && !$this->estOfficier($idGuilde, $idU)) {
            return self::ko('Seuls le chef et les officiers règlent le profil de la guilde.', 'guildes');
        }
        $langue = self::champ($post, 'langue');
        if ($langue !== '' && !isset(self::LANGUES[$langue])) {
            return self::ko('Choisissez une langue de la liste.', $vue);
        }
        $existants = $this->ids('SELECT id_categorie FROM categorie', []);
        $choix = array_filter(is_array($post['interets'] ?? null) ? $post['interets'] : [], 'is_scalar');
        $choix = array_values(array_unique(array_intersect(array_map('intval', $choix), $existants)));
        if ($guilde) {
            $profil = new Guilde();
            $profil->setLangue($langue ?: null);
            $profil->setInterets($choix);
            $this->updateProfil($profil, $idGuilde);
        } else {
            $this->q('UPDATE utilisateur SET guilde_langue = ?, guilde_interets = ? WHERE id_utilisateur = ?', [$langue ?: null, self::json($choix), $idU]);
        }
        return self::ok($guilde ? 'Le profil de la guilde est enregistré.' : 'Vos préférences sont enregistrées.', $vue);
    }
}
