<?php
// Guildes · MÉTIER 1 : niveaux et XP automatiques.
// XP pour passer du niveau n au suivant = 100 × n^1,5. Sources : quêtes validées, messages, dons, événements, victoires.
require_once __DIR__ . '/guildeMetierC.php';

class GuildeNiveauXpC extends GuildeMetierC
{
    // XP de base maximum comptée par membre, par jour et par source (contre l'abus).
    public const PLAFONDS = ['quete' => 300, 'message' => 10, 'don' => 100, 'evenement' => 40];
    public const XP_MESSAGE = 2;
    public const XP_QUETE_MAX = 100;
    public const LIBELLES = ['quete' => 'Quête validée', 'message' => 'Message', 'don' => 'Don', 'evenement' => 'Événement', 'victoire' => 'Victoire'];

    // Avantages gagnés À ce niveau (ils se cumulent).
    public const AVANTAGES = [
        2 => ['badge' => 'Bronze'],
        3 => ['places' => 2],
        4 => ['bonus' => 5],
        5 => ['badge' => 'Argent'],
        6 => ['places' => 3],
        8 => ['bonus' => 5],
        10 => ['badge' => 'Or', 'places' => 5],
    ];

    public static function xpRequise(int $niveau): int
    {
        return (int) round(100 * $niveau ** 1.5);
    }

    // [niveau, XP dans le niveau, XP requise pour le suivant, %]
    public static function calculer(int $xp): array
    {
        $n = 1;
        $reste = $xp;
        while ($reste >= self::xpRequise($n)) {
            $reste -= self::xpRequise($n);
            $n++;
        }
        return ['niveau' => $n, 'xp' => $xp, 'dans' => $reste, 'requise' => self::xpRequise($n),
            'pct' => (int) floor($reste * 100 / self::xpRequise($n))];
    }

    public static function avantages(int $niveau): array
    {
        $a = ['places' => 0, 'bonus' => 0, 'badge' => ''];
        foreach (self::AVANTAGES as $n => $gain) {
            if ($n <= $niveau) {
                $a['places'] += $gain['places'] ?? 0;
                $a['bonus'] += $gain['bonus'] ?? 0;
                $a['badge'] = $gain['badge'] ?? $a['badge'];
            }
        }
        return $a;
    }

    public static function texteAvantage(array $gain): string
    {
        $t = [];
        if (isset($gain['badge'])) {
            $t[] = 'badge ' . $gain['badge'];
        }
        if (isset($gain['places'])) {
            $t[] = '+' . $gain['places'] . ' places de membres';
        }
        if (isset($gain['bonus'])) {
            $t[] = '+' . $gain['bonus'] . ' % d’XP de guilde';
        }
        return implode(', ', $t);
    }

    public function progression(int $idGuilde): array
    {
        $p = self::calculer((int) $this->val('SELECT COALESCE(SUM(xp), 0) FROM guilde_journal WHERE id_guilde = ?', [$idGuilde]));
        return $p + self::avantages($p['niveau']);
    }

    // Places de la guilde ; 10 si la migration n'est pas importée. Utilisé par GuildeC.
    public static function capacite(int $idGuilde): int
    {
        return GuildeC::MEMBRES_MAX + (self::installe() ? (new self())->progression($idGuilde)['places'] : 0);
    }

    // Crédite l'XP une seule fois par (membre, source, référence), dans la limite du plafond du jour.
    public function ajouter(int $idGuilde, ?int $idU, string $type, string $reference, int $base, ?string $date = null, ?string $contenu = null): int
    {
        return $this->transaction(function () use ($idGuilde, $idU, $type, $reference, $base, $date, $contenu) {
            $this->q('SELECT id_guilde FROM guilde WHERE id_guilde = ? FOR UPDATE', [$idGuilde]);
            if ($idU !== null && $this->val('SELECT 1 FROM guilde_journal WHERE id_utilisateur = ? AND type = ? AND reference = ?', [$idU, $type, $reference])) {
                return 0;
            }
            $date = $date ?? (string) $this->val('SELECT NOW()');
            if (isset(self::PLAFONDS[$type])) {
                $deja = (int) $this->val('SELECT COALESCE(SUM(xp_base), 0) FROM guilde_journal WHERE id_utilisateur = ? AND type = ? AND DATE(date_journal) = DATE(?)', [$idU, $type, $date]);
                $base = max(0, min($base, self::PLAFONDS[$type] - $deja));
            }
            $avant = $this->progression($idGuilde);
            $xp = (int) round($base * (100 + $avant['bonus']) / 100);
            $this->addJournal(new GuildeJournal($type, $idGuilde, $idU, $reference, null, $contenu, $base, $xp, null, $date));
            $apres = self::calculer($avant['xp'] + $xp);
            for ($n = $avant['niveau'] + 1; $n <= $apres['niveau']; $n++) {
                $gain = isset(self::AVANTAGES[$n]) ? ' (' . self::texteAvantage(self::AVANTAGES[$n]) . ')' : '';
                $this->historiser($idGuilde, null, 'niveau', "La guilde passe au niveau $n$gain.");
            }
            return $xp;
        });
    }

    // Quêtes validées dans le journal (lecture seule de ses tables). La référence « quête + date de début »
    // empêche de recompter une quête déselectionnée, revalidée ou reprogrammée le même jour.
    public function synchroniserQuetes(): int
    {
        $lignes = $this->q(
            "SELECT p.id_utilisateur, a.id_guilde, CONCAT(p.id_quete, '@', p.date_debut) AS reference,
                    MAX(q.xp) AS xp, MAX(r.date_validation) AS jour
             FROM programmation p
             JOIN adherer a ON a.id_utilisateur = p.id_utilisateur
             JOIN quete q ON q.id_quete = p.id_quete
             JOIN activite_quete ac ON ac.id_quete = p.id_quete
             JOIN realiser r ON r.id_activite = ac.id_activite AND r.id_utilisateur = p.id_utilisateur
                            AND r.date_validation BETWEEN p.date_debut AND p.date_fin
             LEFT JOIN guilde_journal x ON x.id_utilisateur = p.id_utilisateur AND x.type = 'quete'
                            AND x.reference = CONCAT(p.id_quete, '@', p.date_debut)
             WHERE p.statut = 'validee' AND x.id_journal IS NULL
             GROUP BY p.id_utilisateur, a.id_guilde, p.id_quete, p.date_debut, a.date_adhesion
             HAVING MAX(r.date_validation) >= a.date_adhesion"
        )->fetchAll();
        $auj = (string) $this->val('SELECT CURDATE()');
        foreach ($lignes as $l) {
            $this->ajouter((int) $l['id_guilde'], (int) $l['id_utilisateur'], 'quete', $l['reference'],
                min(self::XP_QUETE_MAX, (int) ceil($l['xp'] / 2)), $l['jour'] === $auj ? null : $l['jour'] . ' 12:00:00');
        }
        return count($lignes);
    }

    public function executerTache(): int
    {
        return $this->synchroniserQuetes();
    }

    // XP personnelle encore donnable : total gagné moins dons déjà faits (utilisateur.total_xp n'est jamais modifié).
    public function soldeDon(int $idU): int
    {
        return max(0, (int) $this->val('SELECT total_xp FROM utilisateur WHERE id_utilisateur = ?', [$idU])
            - (int) $this->val("SELECT COALESCE(SUM(xp_base), 0) FROM guilde_journal WHERE id_utilisateur = ? AND type = 'don'", [$idU]));
    }

    public function donDuJour(int $idU): int
    {
        return max(0, self::PLAFONDS['don'] - (int) $this->val(
            "SELECT COALESCE(SUM(xp_base), 0) FROM guilde_journal WHERE id_utilisateur = ? AND type = 'don' AND DATE(date_journal) = CURDATE()", [$idU]));
    }

    public function messages(int $idGuilde): array
    {
        $rows = $this->q("SELECT m.id_utilisateur, m.contenu, m.date_journal AS date_message, u.pseudo, u.prenom, u.nom FROM guilde_journal m JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur
                          WHERE m.id_guilde = ? AND m.type = 'message' ORDER BY m.id_journal DESC LIMIT 30", [$idGuilde])->fetchAll();
        foreach ($rows as &$r) {
            $r['nom_affiche'] = GuildeC::nomAffiche($r['pseudo'], $r['prenom'], $r['nom']);
        }
        return $rows;
    }

    // Niveau à annoncer (« Level up ! »), une seule fois par membre ; null s'il n'y a rien de nouveau.
    public function levelUp(int $idGuilde, int $idU): ?int
    {
        if ($this->role($idGuilde, $idU) === null) {
            return null;
        }
        $niveau = $this->progression($idGuilde)['niveau'];
        $vu = $this->val('SELECT niveau_vu FROM adherer WHERE id_guilde = ? AND id_utilisateur = ?', [$idGuilde, $idU]);
        if ($vu === null) {   // première visite : on n'annonce pas les niveaux gagnés avant son arrivée
            $this->q('UPDATE adherer SET niveau_vu = ? WHERE id_guilde = ? AND id_utilisateur = ?', [$niveau, $idGuilde, $idU]);
            return null;
        }
        if ($niveau <= (int) $vu) {
            return null;
        }
        $this->q('UPDATE adherer SET niveau_vu = ? WHERE id_guilde = ? AND id_utilisateur = ?', [$niveau, $idGuilde, $idU]);
        return $niveau;
    }

    public function traiter(array $post, int $idGuilde, int $idU): array
    {
        if ($this->role($idGuilde, $idU) === null) {
            return self::ko('Rejoignez d’abord une guilde.', 'guildes');
        }
        if (self::champ($post, 'action') === 'don') {
            $montant = self::entier($post, 'montant', 1, self::PLAFONDS['don']);
            return $this->transaction(function () use ($montant, $idGuilde, $idU) {
                // Verrous dans le même ordre que rejoindreGuilde : la guilde, puis le compte.
                $this->q('SELECT id_guilde FROM guilde WHERE id_guilde = ? FOR UPDATE', [$idGuilde]);
                $this->q('SELECT id_utilisateur FROM utilisateur WHERE id_utilisateur = ? FOR UPDATE', [$idU]);
                $max = min($this->soldeDon($idU), $this->donDuJour($idU));
                if ($montant === null || $montant > $max) {
                    return self::ko("Le don doit être un nombre entier entre 1 et $max XP.", 'niveau');
                }
                $xp = $this->ajouter($idGuilde, $idU, 'don', bin2hex(random_bytes(8)), $montant);
                return self::ok("Merci ! Votre don rapporte $xp XP à la guilde.", 'niveau');
            });
        }
        $texte = self::champ($post, 'contenu');
        if (mb_strlen($texte) < 2 || mb_strlen($texte) > 500) {
            return self::ko('Le message doit contenir de 2 à 500 caractères.', 'niveau');
        }
        return $this->transaction(function () use ($texte, $idGuilde, $idU) {
            $xp = $this->ajouter($idGuilde, $idU, 'message', bin2hex(random_bytes(8)), self::XP_MESSAGE, null, $texte);
            return self::ok('Message publié' . ($xp > 0 ? " : +$xp XP pour la guilde." : '. Le plafond d’XP du jour est atteint.'), 'niveau');
        });
    }
}
