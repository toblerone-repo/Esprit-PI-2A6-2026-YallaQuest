<?php
// Guildes · MÉTIER 4 : candidature avec acceptation automatique.
// Règles respectées = acceptée tout de suite ; sinon en attente d'un officier. Un e-mail part à chaque décision.
require_once __DIR__ . '/guildeNiveauXpC.php';
require_once __DIR__ . '/guildeEmailC.php';
require_once __DIR__ . '/../../Models/guildeCandidature.php';

class GuildeCandidatureC extends GuildeMetierC
{
    public const QUESTIONS_MAX = 5;

    public function regles(int $idGuilde): array
    {
        return $this->q('SELECT sur_candidature, niveau_min, anciennete_min FROM guilde WHERE id_guilde = ?', [$idGuilde])->fetch()
            ?: ['sur_candidature' => 0, 'niveau_min' => 1, 'anciennete_min' => 0];
    }

    public function questions(int $idGuilde): array
    {
        // Clé = empreinte du libellé : une réponse reste liée à SA question si le chef modifie la liste entre-temps.
        $res = [];
        foreach (self::lireJson($this->val('SELECT questions FROM guilde WHERE id_guilde = ?', [$idGuilde])) as $qst) {
            $res['q' . substr(md5($qst['libelle']), 0, 10)] = $qst;
        }
        return $res;
    }

    // Utilisé par GuildeC : l'adhésion directe est fermée quand la guilde recrute sur candidature.
    public static function surCandidature(int $idGuilde): bool
    {
        return self::installe() && (bool) (new self())->regles($idGuilde)['sur_candidature'];
    }

    // utilisateur n'a pas de date de création : on prend la plus ancienne trace datée du compte.
    public function anciennete(int $idU): int
    {
        return max(0, (int) $this->val(
            'SELECT DATEDIFF(CURDATE(), MIN(d)) FROM (
                SELECT DATE(guilde_premiere_visite) AS d FROM utilisateur WHERE id_utilisateur = ?
                UNION ALL SELECT MIN(date_debut) FROM programmation WHERE id_utilisateur = ?
                UNION ALL SELECT MIN(date_validation) FROM realiser WHERE id_utilisateur = ?
                UNION ALL SELECT MIN(date_publication) FROM publication WHERE id_utilisateur = ?
                UNION ALL SELECT DATE(MIN(date_creation)) FROM objectif WHERE id_utilisateur = ?
                UNION ALL SELECT MIN(date_creation) FROM guilde WHERE id_utilisateur_createur = ?
             ) t WHERE d IS NOT NULL', [$idU, $idU, $idU, $idU, $idU, $idU]
        ));
    }

    public function enAttente(int $idGuilde): array
    {
        $rows = $this->q("SELECT c.*, u.pseudo, u.prenom, u.nom, u.total_xp FROM guilde_candidature c JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
                          WHERE c.id_guilde = ? AND c.statut = 'en_attente' ORDER BY c.id_candidature", [$idGuilde])->fetchAll();
        foreach ($rows as &$r) {
            $r['nom_affiche'] = GuildeC::nomAffiche($r['pseudo'], $r['prenom'], $r['nom']);
            $r['niveau'] = self::niveauJoueur((int) $r['total_xp']);
            $r['reponses'] = self::lireJson($r['reponses']);
        }
        return $rows;
    }

    public function mesCandidatures(int $idU): array
    {
        return $this->q('SELECT c.*, g.nom FROM guilde_candidature c JOIN guilde g ON g.id_guilde = c.id_guilde
                         WHERE c.id_utilisateur = ? ORDER BY c.id_candidature DESC LIMIT 10', [$idU])->fetchAll();
    }

    private function email(int $idU, string $sujet, string $corps): void
    {
        (new GuildeEmailC())->ajouter($idU, $sujet, "Bonjour,\n\n$corps\n\nL’équipe YallaQuest");
    }

    private function addCandidature(GuildeCandidature $candidature): int
    {
        $this->q(
            'INSERT INTO guilde_candidature (id_guilde, id_utilisateur, motif, reponses, statut)
             VALUES (:id_guilde, :id_utilisateur, :motif, :reponses, :statut)',
            [
                'id_guilde' => $candidature->getIdGuilde(),
                'id_utilisateur' => $candidature->getIdUtilisateur(),
                'motif' => $candidature->getMotif(),
                'reponses' => self::json($candidature->getReponses()),
                'statut' => $candidature->getStatut(),
            ]
        );
        $candidature->setId((int) $this->db->lastInsertId());
        return $candidature->getId();
    }

    private function updateRegles(Guilde $guilde, int $id): void
    {
        $this->q(
            'UPDATE guilde SET sur_candidature = :sur_candidature, niveau_min = :niveau_min, anciennete_min = :anciennete_min, questions = :questions WHERE id_guilde = :id',
            [
                'sur_candidature' => (int) $guilde->getSurCandidature(),
                'niveau_min' => $guilde->getNiveauMin(),
                'anciennete_min' => $guilde->getAncienneteMin(),
                'questions' => self::json($guilde->getQuestions()),
                'id' => $id,
            ]
        );
    }

    public function postuler(int $idGuilde, int $idU, array $reponses): array
    {
        $vue = 'postuler-' . $idGuilde;
        $guilde = $this->nomGuilde($idGuilde);
        if ($guilde === '' || !self::surCandidature($idGuilde)) {
            return self::ko('Cette guilde ne recrute pas sur candidature.', 'guildes');
        }
        if ((new GuildeC())->getIdGuildeDuMembre($idU) !== null) {
            return self::ko('Vous êtes déjà membre d’une guilde.', 'guildes');
        }
        $lignes = [];
        $manque = false;
        foreach ($this->questions($idGuilde) as $i => $qst) {
            $r = $reponses[$i] ?? '';
            $r = is_string($r) ? trim($r) : '';
            if (mb_strlen($r) > 500) {
                return self::ko('Une réponse ne doit pas dépasser 500 caractères.', $vue);
            }
            $manque = $manque || ($qst['obligatoire'] && $r === '');
            $lignes[] = ['question' => $qst['libelle'], 'reponse' => $r];
        }
        $regles = $this->regles($idGuilde);
        $motifs = [];
        $niveau = self::niveauJoueur((int) $this->val('SELECT total_xp FROM utilisateur WHERE id_utilisateur = ?', [$idU]));
        if ($niveau < (int) $regles['niveau_min']) {
            $motifs[] = "niveau $niveau, minimum {$regles['niveau_min']}";
        }
        $jours = $this->anciennete($idU);
        if ($jours < (int) $regles['anciennete_min']) {
            $motifs[] = "compte de $jours jour(s), minimum {$regles['anciennete_min']}";
        }
        if ($manque) {
            $motifs[] = 'réponse obligatoire manquante';
        }

        $id = $this->transaction(function () use ($idGuilde, $idU, $lignes, $motifs) {
            $this->q('SELECT id_utilisateur FROM utilisateur WHERE id_utilisateur = ? FOR UPDATE', [$idU]);   // un seul envoi à la fois
            if ($this->val("SELECT 1 FROM guilde_candidature WHERE id_guilde = ? AND id_utilisateur = ? AND statut = 'en_attente'", [$idGuilde, $idU])) {
                return 0;
            }
            // Un refus ne doit pas être contourné en postulant aussitôt une deuxième fois.
            if ($this->val("SELECT 1 FROM guilde_candidature WHERE id_guilde = ? AND id_utilisateur = ? AND statut = 'refusee' AND date_traitement > NOW() - INTERVAL 7 DAY", [$idGuilde, $idU])) {
                return -1;
            }
            return $this->addCandidature(new GuildeCandidature($idGuilde, $idU, mb_substr(implode(' ; ', $motifs), 0, 255), $lignes));
        });
        if ($id <= 0) {
            return self::ko($id === 0 ? 'Votre candidature est déjà en attente.' : 'Votre candidature a été refusée il y a moins de 7 jours.', $vue);
        }
        if (!$motifs) {
            if ($this->accepter($id, $idGuilde, $idU, null)) {
                return self::ok('Candidature acceptée automatiquement. Bienvenue dans la guilde !', 'g' . $idGuilde);
            }
            $this->q("UPDATE guilde_candidature SET motif = 'guilde complète' WHERE id_candidature = ?", [$id]);
        }
        $this->email($idU, "Candidature reçue : $guilde", "Votre candidature à la guilde « $guilde » est en attente de validation par un officier.");
        foreach ($this->officiers($idGuilde) as $o) {
            $this->email((int) $o['id_utilisateur'], "Nouvelle candidature : $guilde", $this->nomJoueur($idU) . " a postulé à « $guilde ». La candidature attend votre décision.");
        }
        return self::ok('Candidature envoyée : un officier doit la valider.', 'recommandations');
    }

    // La candidature est réservée d'abord : deux officiers ne peuvent pas la traiter en même temps.
    private function accepter(int $id, int $idGuilde, int $idU, ?int $officier): bool
    {
        if ($this->q("UPDATE guilde_candidature SET statut = 'acceptee', automatique = ?, traitee_par = ?, date_traitement = NOW()
                      WHERE id_candidature = ? AND id_guilde = ? AND statut = 'en_attente'", [$officier === null ? 1 : 0, $officier, $id, $idGuilde])->rowCount() !== 1) {
            return false;
        }
        if (!(new GuildeC())->rejoindreGuilde($idGuilde, $idU)) {
            $this->q("UPDATE guilde_candidature SET statut = 'en_attente', automatique = 0, traitee_par = NULL, date_traitement = NULL WHERE id_candidature = ?", [$id]);
            return false;
        }
        $this->annulerAutres($idU);
        $guilde = $this->nomGuilde($idGuilde);
        $this->historiser($idGuilde, $idU, 'candidature', 'Candidature de ' . $this->nomJoueur($idU) . ' acceptée' . ($officier === null ? ' automatiquement.' : ' par ' . $this->nomJoueur($officier) . '.'));
        $this->email($idU, "Candidature acceptée : $guilde", "Bonne nouvelle : vous êtes maintenant membre de la guilde « $guilde ».");
        return true;
    }

    // Le joueur a rejoint une guilde : ses autres candidatures n'ont plus lieu d'être.
    public function annulerAutres(int $idU): void
    {
        $this->q("UPDATE guilde_candidature SET statut = 'annulee', date_traitement = NOW() WHERE id_utilisateur = ? AND statut = 'en_attente'", [$idU]);
    }

    private function decider(array $post, int $idGuilde, int $idU): array
    {
        $id = self::entier($post, 'id_candidature', 1, PHP_INT_MAX) ?? 0;
        $c = $this->q("SELECT * FROM guilde_candidature WHERE id_candidature = ? AND id_guilde = ? AND statut = 'en_attente'", [$id, $idGuilde])->fetch();
        if (!$c) {
            return self::ko('Cette candidature a déjà été traitée.', 'candidatures');
        }
        $candidat = (int) $c['id_utilisateur'];
        if (self::champ($post, 'decision') === 'accepter') {
            return $this->accepter($id, $idGuilde, $candidat, $idU)
                ? self::ok('Candidature acceptée.', 'candidatures')
                : self::ko('Impossible d’accepter : la guilde est complète ou le candidat a déjà une guilde.', 'candidatures');
        }
        if (self::champ($post, 'decision') !== 'refuser') {
            return self::ko('Choisissez accepter ou refuser.', 'candidatures');
        }
        if ($this->q("UPDATE guilde_candidature SET statut = 'refusee', traitee_par = ?, date_traitement = NOW() WHERE id_candidature = ? AND statut = 'en_attente'", [$idU, $id])->rowCount() === 1) {
            $guilde = $this->nomGuilde($idGuilde);
            $this->email($candidat, "Candidature refusée : $guilde", "Votre candidature à la guilde « $guilde » n’a pas été retenue.");
        }
        return self::ok('Candidature refusée.', 'candidatures');
    }

    private function enregistrerRegles(array $post, int $idGuilde): array
    {
        $niveau = self::entier($post, 'niveau_min', 1, 50);
        $jours = self::entier($post, 'anciennete_min', 0, 365);
        if ($niveau === null || $jours === null) {
            return self::ko('Niveau minimum de 1 à 50 ; ancienneté de 0 à 365 jours.', 'reglages');
        }
        $textes = is_array($post['questions'] ?? null) ? array_values($post['questions']) : [];
        $oblig = is_array($post['obligatoires'] ?? null) ? $post['obligatoires'] : [];
        $questions = [];
        foreach (array_slice($textes, 0, self::QUESTIONS_MAX) as $i => $t) {
            $t = is_string($t) ? trim($t) : '';
            if (mb_strlen($t) > 200) {
                return self::ko('Une question ne doit pas dépasser 200 caractères.', 'reglages');
            }
            if ($t !== '') {
                $questions[] = ['libelle' => $t, 'obligatoire' => isset($oblig[$i]) ? 1 : 0];
            }
        }
        $guilde = new Guilde();
        $guilde->setSurCandidature(isset($post['sur_candidature']));
        $guilde->setNiveauMin($niveau);
        $guilde->setAncienneteMin($jours);
        $guilde->setQuestions($questions);
        $this->updateRegles($guilde, $idGuilde);
        return self::ok('Les règles de candidature sont enregistrées.', 'reglages');
    }

    public function traiter(array $post, int $idGuilde, int $idU): array
    {
        switch (self::champ($post, 'action')) {
            case 'postuler':
                return $this->postuler(self::entier($post, 'id_guilde', 1, PHP_INT_MAX) ?? 0, $idU, is_array($post['reponses'] ?? null) ? $post['reponses'] : []);
            case 'decider':
                return $this->estOfficier($idGuilde, $idU) ? $this->decider($post, $idGuilde, $idU)
                    : self::ko('Seuls le chef et les officiers traitent les candidatures.', 'guildes');
            case 'regles':
                return $this->role($idGuilde, $idU) === 'chef' ? $this->enregistrerRegles($post, $idGuilde)
                    : self::ko('Seul le chef définit les règles de candidature.', 'guildes');
        }
        return self::ko('Action inconnue.', 'guildes');
    }
}
