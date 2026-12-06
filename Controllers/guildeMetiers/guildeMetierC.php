<?php
// Guildes · socle commun des métiers : accès SQL, rôles (chef, officier, membre), joueurs, historique.
// Les métiers en héritent. Aucune règle métier ici.
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../guildeC.php';
require_once __DIR__ . '/../../Models/guildeMembre.php';
require_once __DIR__ . '/../../Models/guildeJournal.php';

class GuildeMetierC
{
    // guilde_journal contient aussi l'historique et les e-mails : seules ces lignes sont des actions des membres.
    protected const TYPES_XP = "('quete', 'message', 'don', 'evenement', 'victoire')";

    protected PDO $db;

    public function __construct()
    {
        $this->db = config::getConnexion();
    }

    protected function q(string $sql, array $p = []): PDOStatement
    {
        try {
            $query = $this->db->prepare($sql);
            foreach ($p as $cle => $valeur) {
                // Marqueur positionnel (?, à partir de 1) ou nommé (:nom).
                $query->bindValue(is_int($cle) ? $cle + 1 : ':' . $cle, $valeur, self::typePdo($valeur));
            }
            $query->execute();
            return $query;
        } catch (PDOException $e) {
            // Journalisée ici, puis relancée : la transaction est annulée et la page affiche un message générique.
            error_log('SQL guilde (' . static::class . ') : ' . $e->getMessage());
            throw $e;
        }
    }

    private static function typePdo($valeur): int
    {
        if ($valeur === null) {
            return PDO::PARAM_NULL;
        }
        return is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR;
    }

    // Create : ajoute une ligne au journal (gain d'XP, message, historique ou e-mail).
    protected function addJournal(GuildeJournal $journal): int
    {
        $this->q(
            'INSERT INTO guilde_journal (id_guilde, id_utilisateur, type, reference, titre, contenu, xp_base, xp, statut, date_journal)
             VALUES (:id_guilde, :id_utilisateur, :type, :reference, :titre, :contenu, :xp_base, :xp, :statut, COALESCE(:date_journal, NOW()))',
            [
                'id_guilde' => $journal->getIdGuilde(),
                'id_utilisateur' => $journal->getIdUtilisateur(),
                'type' => $journal->getType(),
                'reference' => $journal->getReference(),
                'titre' => $journal->getTitre(),
                'contenu' => $journal->getContenu(),
                'xp_base' => $journal->getXpBase(),
                'xp' => $journal->getXp(),
                'statut' => $journal->getStatut(),
                'date_journal' => $journal->getDate(),
            ]
        );
        $journal->setId((int) $this->db->lastInsertId());
        return $journal->getId();
    }

    protected function val(string $sql, array $p = [])
    {
        return $this->q($sql, $p)->fetchColumn();
    }

    // Exécute dans une transaction, ou dans celle qui est déjà ouverte.
    protected function transaction(callable $f)
    {
        if ($this->db->inTransaction()) {
            return $f();
        }
        $this->db->beginTransaction();
        try {
            $r = $f();
            $this->db->commit();
            return $r;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // La migration guilde_metiers.sql est-elle importée ? Sinon, la page Guildes marche comme avant.
    public static function installe(): bool
    {
        static $ok = null;
        if ($ok === null) {
            $ok = (int) config::getConnexion()->query(
                "SELECT (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
                           AND table_name IN ('guilde_journal', 'guilde_candidature', 'guilde_evenement', 'guilde_participation'))
                      + (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                           AND ((table_name IN ('guilde', 'adherer') AND column_name = 'classement') OR (table_name = 'utilisateur' AND column_name = 'guilde_derniere_visite')))"
            )->fetchColumn() === 7;
        }
        return $ok;
    }

    // Le fondateur est chef tant qu'aucun autre chef n'est désigné.
    public function role(int $idGuilde, int $idU): ?string
    {
        $r = $this->q(
            "SELECT g.id_utilisateur_createur AS createur, a.role,
                    (SELECT COUNT(*) FROM adherer c WHERE c.id_guilde = g.id_guilde AND c.role = 'chef') AS chefs
             FROM adherer a JOIN guilde g ON g.id_guilde = a.id_guilde
             WHERE a.id_guilde = ? AND a.id_utilisateur = ?",
            [$idGuilde, $idU]
        )->fetch();
        if (!$r) {
            return null;
        }
        if ((int) $r['chefs'] === 0 && (int) $r['createur'] === $idU) {
            return 'chef';
        }
        return $r['role'];
    }

    public function estOfficier(int $idGuilde, int $idU): bool
    {
        return in_array($this->role($idGuilde, $idU), ['chef', 'officier'], true);
    }

    protected function definirRole(int $idGuilde, int $idU, string $role): void
    {
        $membre = new GuildeMembre($idU, $idGuilde, '', $role);
        $this->q('UPDATE adherer SET role = :role WHERE id_utilisateur = :id_utilisateur AND id_guilde = :id_guilde',
            ['role' => $membre->getRole(), 'id_utilisateur' => $membre->getIdUtilisateur(), 'id_guilde' => $membre->getIdGuilde()]);
    }

    // Membres d'une guilde avec leur rôle, l'ordre : chef, officiers, membres.
    public function membres(int $idGuilde): array
    {
        $rows = $this->q(
            'SELECT u.id_utilisateur, u.pseudo, u.prenom, u.nom, u.total_xp, a.date_adhesion, a.date_avertissement
             FROM adherer a JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
             WHERE a.id_guilde = ? ORDER BY a.date_adhesion, u.id_utilisateur', [$idGuilde]
        )->fetchAll();
        foreach ($rows as &$r) {
            $r['nom_affiche'] = GuildeC::nomAffiche($r['pseudo'], $r['prenom'], $r['nom']);
            $r['role'] = $this->role($idGuilde, (int) $r['id_utilisateur']);
        }
        unset($r);
        $ordre = ['chef' => 0, 'officier' => 1, 'membre' => 2];
        usort($rows, static fn ($a, $b) => $ordre[$a['role']] <=> $ordre[$b['role']]);
        return $rows;
    }

    protected function officiers(int $idGuilde): array
    {
        return array_values(array_filter($this->membres($idGuilde), static fn ($m) => $m['role'] !== 'membre'));
    }

    protected function historiser(int $idGuilde, ?int $idU, string $type, string $detail): void
    {
        $this->addJournal(new GuildeJournal('historique', $idGuilde, $idU, null, $type, mb_substr($detail, 0, 255)));
    }

    protected function nomGuilde(int $idGuilde): string
    {
        return (string) $this->val('SELECT nom FROM guilde WHERE id_guilde = ?', [$idGuilde]);
    }

    protected function nomJoueur(int $idU): string
    {
        $u = $this->q('SELECT pseudo, prenom, nom FROM utilisateur WHERE id_utilisateur = ?', [$idU])->fetch();
        return $u ? GuildeC::nomAffiche($u['pseudo'], $u['prenom'], $u['nom']) : 'membre';
    }

    // Visite de la page Guildes : sert à l'ancienneté (compte sans date de création) et à l'inactivité.
    public function noterVisite(int $idU): void
    {
        // Au plus une écriture par minute et par compte.
        $this->q('UPDATE utilisateur SET guilde_premiere_visite = COALESCE(guilde_premiere_visite, NOW()), guilde_derniere_visite = NOW()
                  WHERE id_utilisateur = ? AND (guilde_derniere_visite IS NULL OR guilde_derniere_visite < NOW() - INTERVAL 1 MINUTE)', [$idU]);
    }

    protected static function json($valeur): string
    {
        return json_encode($valeur, JSON_UNESCAPED_UNICODE);
    }

    // Tableau lu dans une colonne JSON ; vide si elle est NULL ou illisible.
    protected static function lireJson($texte): array
    {
        $v = is_string($texte) ? json_decode($texte, true) : null;
        return is_array($v) ? $v : [];
    }

    // Niveau du joueur : même formule que les guildes, appliquée à son XP total (utilisateur.niveau n'évolue pas).
    public static function niveauJoueur(int $xp): int
    {
        for ($n = 1; $n < 100 && $xp >= round(100 * $n ** 1.5); $n++) {
            $xp -= (int) round(100 * $n ** 1.5);
        }
        return $n;
    }

    // Lecture sûre d'un champ de formulaire (texte, jamais un tableau).
    protected static function champ(array $post, string $cle): string
    {
        return is_string($post[$cle] ?? null) ? trim($post[$cle]) : '';
    }

    protected static function entier(array $post, string $cle, int $min, int $max): ?int
    {
        $v = filter_var(self::champ($post, $cle), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $v === false ? null : $v;
    }

    // Réponse d'une action : [succès, message, vue à afficher].
    protected static function ok(string $message, string $vue): array
    {
        return ['ok' => true, 'message' => $message, 'vue' => $vue];
    }

    protected static function ko(string $message, string $vue): array
    {
        return ['ok' => false, 'message' => $message, 'vue' => $vue];
    }
}
