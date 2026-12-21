<?php
// Guildes : contrôleur des pages guildes.php et guilde_admin.php (cycle MVC du cours : la vue envoie la requête,
// le contrôleur la valide, appelle les contrôleurs des tables, puis transmet à la vue les données à afficher).
// Aucun SQL ici (il est dans GuildeC et guildeMetiers.php) et aucun HTML (il est dans les vues).

require_once __DIR__ . '/guildeC.php';
require_once __DIR__ . '/utilisateurC.php';
require_once __DIR__ . '/../Models/guilde.php';
require_once __DIR__ . '/../Models/quete.php';
require_once __DIR__ . '/../Models/proposition.php';
require_once __DIR__ . '/../Models/guildeVote.php';
require_once __DIR__ . '/guildeMetiers.php';

class GuildePageC
{
    private const METIERS = [
        'niveau' => GuildeNiveauXpC::class,
        'recommandation' => GuildeRecommandationC::class,
        'candidature' => GuildeCandidatureC::class,
        'inactivite' => GuildeInactiviteC::class,
        'evenement' => GuildeEvenementC::class,
    ];
    private const MESSAGES = [
        'guilde' => 'Votre guilde a été créée. Vous en êtes le premier membre.',
        'proposition' => 'Votre quête a été proposée à la guilde. Le vote est ouvert.',
        'adhesion' => 'Bienvenue dans la guilde ! Vous pouvez maintenant voter et proposer des quêtes.',
        'vote' => 'Votre vote est enregistré. Vous pouvez le modifier jusqu’à la clôture.',
    ];

    private GuildeC $guildeC;
    private int $idUser;
    private bool $metiersActifs;

    // État du formulaire reçu, réaffiché par la vue quand il contient une erreur.
    private array $erreursGuilde = [];
    private array $erreursQuete = [];
    private array $oldGuilde = ['nom' => '', 'description' => ''];
    private array $oldQuete = ['titre' => '', 'difficulte' => '', 'xp' => '50', 'id_categorie' => '', 'id_competence' => '', 'date_limite_vote' => ''];
    private ?string $vueFormulaire = null;
    private ?string $messageErreur = null;

    public function __construct(int $idUser)
    {
        $this->guildeC = new GuildeC();
        $this->idUser = $idUser;
        $this->metiersActifs = GuildeMetierC::installe();
    }

    // Page guildes.php : traite le formulaire reçu (redirection), sinon renvoie les données de la vue.
    public static function afficher(int $idUser): array
    {
        try {
            $page = new self($idUser);
            $page->recevoir();
            return $page->donnees();
        } catch (PDOException $e) {
            self::erreur($e);
        }
    }

    // Page guilde_admin.php.
    // Page guildes-decouvrir.php (publique) : seulement les chiffres et l'état « Ma guilde » de l'introduction.
    // Lecture seule : aucun formulaire n'est traité ici.
    public static function apercu(?int $idUser): array
    {
        try {
            $guildeC = new GuildeC();
            $apercu = [
                'nbGuildes' => count($guildeC->listGuildes()),
                'membresMax' => GuildeC::MEMBRES_MAX,
                'voteJoursMax' => GuildeC::VOTE_JOURS_MAX,
                'questionsMax' => GuildeCandidatureC::QUESTIONS_MAX,
                'sourcesXp' => array_values(GuildeNiveauXpC::LIBELLES),
                'xpParticipation' => GuildeEvenementC::XP_PARTICIPATION,
                'xpVictoire' => GuildeEvenementC::XP_VICTOIRE,
                'avantages' => GuildeNiveauXpC::avantages(max(array_keys(GuildeNiveauXpC::AVANTAGES))),
                'badges' => array_values(array_filter(array_column(GuildeNiveauXpC::AVANTAGES, 'badge'))),
                'metiersActifs' => GuildeMetierC::installe(),
                'connecte' => $idUser !== null,
                'maGuilde' => null,
                'aVoter' => 0,
            ];
            $idG = $idUser !== null ? $guildeC->getIdGuildeDuMembre($idUser) : null;
            $guilde = $idG !== null ? $guildeC->getGuilde($idG) : null;
            if ($guilde !== null) {
                $apercu['maGuilde'] = ['id' => $idG, 'nom' => (string) $guilde['nom'], 'image' => GuildeC::image(null, $idG)];
                $votes = $guildeC->listVotes();
                foreach ($guildeC->listPropositions($idG) as $p) {
                    $dejaVote = false;
                    foreach ($votes[(int) $p['id_proposition']] ?? [] as $v) {
                        $dejaVote = $dejaVote || (int) $v['id_utilisateur'] === $idUser;
                    }
                    if ($p['statut'] === 'en_vote' && !$dejaVote) {
                        $apercu['aVoter']++;
                    }
                }
            }
            return $apercu;
        } catch (PDOException $e) {
            self::erreur($e);
        }
    }

    public static function afficherAdmin(): array
    {
        try {
            self::recevoirAdmin();
            $guildeC = new GuildeC();
            $guildes = $guildeC->listGuildes();
            $propositions = $guildeC->listPropositions();
        } catch (PDOException $e) {
            self::erreur($e);
        }
        return [
            'guildes' => $guildes,
            'propositions' => $propositions,
            'nbMembres' => array_sum(array_map('intval', array_column($guildes, 'nb_membres'))),
            'nbEnVote' => self::compterStatut($propositions, 'en_vote'),
            'nbAdoptees' => self::compterStatut($propositions, 'adoptee'),
            'places' => array_sum(array_column($guildes, 'capacite')),
            'flashAdmin' => self::flashAdmin(),
        ];
    }

    // Back Office : modifier ou supprimer une guilde ou une proposition. La vue envoie un champ caché « form »,
    // le contrôleur valide, construit l'objet du modèle (setters / constructeur), appelle GuildeC, puis redirige.
    private static function recevoirAdmin(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        $guildeC = new GuildeC();
        $id = self::identifiant('id');
        switch (self::champ('form')) {
            case 'modifier_guilde':
                $data = ['nom' => GuildeC::espaces(self::champ('nom')), 'description' => self::champ('description')];
                $erreurs = $guildeC->verifierModificationGuilde($id, $data);
                if ($erreurs) {
                    $resultat = [false, implode(' ', $erreurs)];
                    break;
                }
                $guilde = new Guilde($data['nom'], $data['description'], 0, '', $id);
                $resultat = $guildeC->modifierGuilde($guilde)
                    ? [true, 'La guilde « ' . $guilde->getNom() . ' » est modifiée.']
                    : [false, 'La guilde n’a pas pu être modifiée. Réessayez.'];
                break;
            case 'supprimer_guilde':
                $g = $guildeC->getGuilde($id);
                $resultat = $g && $guildeC->supprimerGuilde($id)
                    ? [true, 'La guilde « ' . $g['nom'] . ' » est supprimée. Ses membres sont sans guilde.']
                    : [false, 'La guilde n’a pas pu être supprimée.'];
                break;
            case 'modifier_proposition':
                $data = ['titre' => GuildeC::espaces(self::champ('titre')), 'difficulte' => self::champ('difficulte'),
                         'xp' => self::champ('xp'), 'date_limite_vote' => self::champ('date_limite_vote')];
                $erreurs = $guildeC->verifierModificationProposition($id, $data);
                if ($erreurs) {
                    $resultat = [false, implode(' ', $erreurs)];
                    break;
                }
                $p = $guildeC->getPropositionAdmin($id);
                $quete = new Quete($data['titre'], $data['difficulte'], (int) $data['xp'], (int) $p['id_categorie'], (int) $p['id_competence'], (int) $p['id_quete']);
                $proposition = new Proposition((int) $p['id_guilde'], (int) $p['id_quete'], (string) $p['date_proposition'], $data['date_limite_vote'], $id);
                $resultat = $guildeC->modifierProposition($quete, $proposition)
                    ? [true, 'La proposition « ' . $quete->getTitre() . ' » est modifiée.']
                    : [false, 'La proposition n’a pas pu être modifiée. Réessayez.'];
                break;
            case 'supprimer_proposition':
                $p = $guildeC->getPropositionAdmin($id);
                $resultat = $p && $guildeC->supprimerProposition($id)
                    ? [true, 'La proposition « ' . $p['titre'] . ' » est supprimée (la quête reste au catalogue).']
                    : [false, 'La proposition n’a pas pu être supprimée.'];
                break;
            default:
                return;
        }
        $_SESSION['guilde_admin_flash'] = ['ok' => $resultat[0], 'message' => $resultat[1]];
        header('Location: guilde_admin.php', true, 303);
        exit;
    }

    private static function flashAdmin(): ?array
    {
        $flash = $_SESSION['guilde_admin_flash'] ?? null;
        unset($_SESSION['guilde_admin_flash']);
        return $flash;
    }

    private static function compterStatut(array $propositions, string $statut): int
    {
        return count(array_filter($propositions, static fn ($p) => $p['statut'] === $statut));
    }

    private static function erreur(PDOException $e): void
    {
        error_log('Page guildes : ' . $e->getMessage());
        http_response_code(500);
        die('Une erreur est survenue lors du traitement des données.');
    }

    private static function rediriger(string $adresse): void
    {
        header('Location: guildes.php' . $adresse, true, 303);
        exit;
    }

    private static function champ(string $cle): string
    {
        return is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }

    private static function identifiant(string $cle): int
    {
        return ctype_digit(self::champ($cle)) ? (int) self::champ($cle) : 0;
    }

    // ==============================================================
    // REQUÊTE
    // ==============================================================

    private function recevoir(): void
    {
        if ($this->metiersActifs) {
            (new GuildeMetierC())->noterVisite($this->idUser);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $formulaire = self::champ('form');
            if ($this->metiersActifs && isset(self::METIERS[$formulaire])) {
                $this->recevoirMetier($formulaire);
            }
            switch ($formulaire) {
                case 'guilde':
                    $this->recevoirGuilde();
                    break;
                case 'proposition':
                    $this->recevoirProposition();
                    break;
                case 'rejoindre':
                    $this->recevoirAdhesion();
                    break;
                case 'vote':
                    $this->recevoirVote();
                    break;
            }
        }
        if ($this->metiersActifs) {
            try {
                (new GuildeNiveauXpC())->synchroniserQuetes();
            } catch (PDOException $e) {
                error_log('Synchronisation XP : ' . $e->getMessage());   // la page s'affiche quand même
            }
        }
    }

    private function recevoirMetier(string $formulaire): void
    {
        $classe = self::METIERS[$formulaire];
        try {
            $resultat = (new $classe())->traiter($_POST, $this->guildeC->getIdGuildeDuMembre($this->idUser) ?? 0, $this->idUser);
        } catch (PDOException $e) {
            error_log('Métier ' . $formulaire . ' : ' . $e->getMessage());
            $resultat = ['ok' => false, 'message' => 'Une erreur est survenue. Réessayez.', 'vue' => 'guildes'];
        }
        $_SESSION['guilde_flash'] = $resultat + ['post' => $resultat['ok'] ? [] : array_diff_key($_POST, ['csrf_token' => 1])];
        self::rediriger('#' . $resultat['vue']);
    }

    private function annulerCandidatures(): void
    {
        if ($this->metiersActifs) {
            (new GuildeCandidatureC())->annulerAutres($this->idUser);
        }
    }

    private function recevoirGuilde(): void
    {
        $this->vueFormulaire = 'creer-guilde';
        $this->oldGuilde = ['nom' => GuildeC::espaces(self::champ('nom')), 'description' => self::champ('description')];
        $this->erreursGuilde = $this->guildeC->verifierGuilde($this->oldGuilde, $this->idUser);
        if (!empty($this->erreursGuilde)) {
            return;
        }
        $guilde = new Guilde($this->oldGuilde['nom'], $this->oldGuilde['description'], $this->idUser);
        if ($this->guildeC->creerGuilde($guilde)) {
            $this->annulerCandidatures();
            self::rediriger('?ok=guilde#g' . $guilde->getId());
        }
        $this->erreursGuilde['general'] = 'La guilde n’a pas pu être créée. Vérifiez que vous n’êtes pas déjà membre d’une guilde, puis réessayez.';
    }

    private function recevoirProposition(): void
    {
        $this->vueFormulaire = 'proposer';
        foreach (array_keys($this->oldQuete) as $champ) {
            $this->oldQuete[$champ] = self::champ($champ);
        }
        $old = &$this->oldQuete;
        $old['titre'] = GuildeC::espaces($old['titre']);
        $this->erreursQuete = $this->guildeC->verifierProposition($old, $this->idUser);
        $idGuilde = $this->guildeC->getIdGuildeDuMembre($this->idUser);
        if (!empty($this->erreursQuete) || $idGuilde === null) {
            return;
        }
        $quete = new Quete($old['titre'], $old['difficulte'], (int) $old['xp'], (int) $old['id_categorie'], (int) $old['id_competence']);
        $proposition = new Proposition($idGuilde, 0, '', $old['date_limite_vote']);
        if ($this->guildeC->proposerQuete($quete, $proposition)) {
            self::rediriger('?ok=proposition#g' . $idGuilde);
        }
        $this->erreursQuete['general'] = 'La quête n’a pas pu être proposée. Réessayez.';
    }

    private function recevoirAdhesion(): void
    {
        $idGuilde = self::identifiant('id_guilde');
        $erreurs = $this->guildeC->verifierAdhesion($idGuilde, $this->idUser);
        if (empty($erreurs)) {
            if ($this->guildeC->rejoindreGuilde($idGuilde, $this->idUser)) {
                $this->annulerCandidatures();
                self::rediriger('?ok=adhesion#g' . $idGuilde);
            }
            $erreurs['general'] = 'Vous n’avez pas pu rejoindre cette guilde. Réessayez.';
        }
        $this->messageErreur = $erreurs['general'];
        $this->vueFormulaire = 'g' . $idGuilde;
    }

    private function recevoirVote(): void
    {
        $idProposition = self::identifiant('id_proposition');
        $reponse = self::champ('reponse');
        $proposition = $this->guildeC->getProposition($idProposition);
        $erreurs = $this->guildeC->verifierVote($idProposition, $reponse, $this->idUser);
        if (empty($erreurs)) {
            if ($this->guildeC->voter(new GuildeVote($this->idUser, $idProposition, $this->guildeC->aujourdhui(), $reponse))) {
                self::rediriger('?ok=vote#g' . (int) $proposition['id_guilde']);
            }
            $erreurs['general'] = 'Votre vote n’a pas pu être enregistré. Réessayez.';
        }
        $this->messageErreur = $erreurs['general'];
        $this->vueFormulaire = $proposition ? 'g' . (int) $proposition['id_guilde'] : 'guildes';
    }

    // ==============================================================
    // DONNÉES DE LA VUE
    // ==============================================================

    private function donnees(): array
    {
        $aujourdhui = $this->guildeC->aujourdhui();
        $jour = new DateTimeImmutable($aujourdhui);
        if ($this->oldQuete['date_limite_vote'] === '') {
            $this->oldQuete['date_limite_vote'] = $jour->modify('+7 days')->format('Y-m-d');
        }
        $guildes = $this->guildeC->listGuildes();
        $idMaGuilde = $this->guildeC->getIdGuildeDuMembre($this->idUser);
        $maGuilde = null;
        $membresParGuilde = $capacites = $surCandidature = [];
        $vues = ['guildes', 'quetes', 'creer-guilde', 'proposer'];
        foreach ($guildes as $g) {
            $id = (int) $g['id_guilde'];
            $maGuilde = $id === $idMaGuilde ? $g : $maGuilde;
            $membresParGuilde[$id] = $this->guildeC->getMembres($id);
            $capacites[$id] = $g['capacite'];
            $surCandidature[$id] = GuildeCandidatureC::surCandidature($id);
            $vues[] = 'g' . $id;
        }
        $propositions = $this->guildeC->listPropositions();
        $votes = $this->guildeC->listVotes();
        $propsParGuilde = $mesVotes = [];
        $aVoter = 0;
        foreach ($propositions as $p) {
            $idP = (int) $p['id_proposition'];
            $propsParGuilde[(int) $p['id_guilde']][] = $p;
            foreach ($votes[$idP] ?? [] as $v) {
                if ((int) $v['id_utilisateur'] === $this->idUser) {
                    $mesVotes[$idP] = $v;
                }
            }
            if ((int) $p['id_guilde'] === $idMaGuilde && $p['statut'] === 'en_vote' && !isset($mesVotes[$idP])) {
                $aVoter++;
            }
        }
        $vue = $this->vueFormulaire ?? ($maGuilde ? 'g' . $idMaGuilde : 'guildes');
        $moi = (new UtilisateurC())->getUtilisateur($this->idUser);

        return [
            'idUser' => $this->idUser,
            'aujourdhui' => $aujourdhui,
            'kicker' => GuildeC::jourFr($aujourdhui),
            'dateMin' => $jour->modify('+1 day')->format('Y-m-d'),
            'dateMax' => $jour->modify('+' . GuildeC::VOTE_JOURS_MAX . ' days')->format('Y-m-d'),
            'guildes' => $guildes,
            'idMaGuilde' => $idMaGuilde,
            'maGuilde' => $maGuilde,
            'membresParGuilde' => $membresParGuilde,
            'capacites' => $capacites,
            'surCandidature' => $surCandidature,
            'propositions' => $propositions,
            'propsParGuilde' => $propsParGuilde,
            'votes' => $votes,
            'mesVotes' => $mesVotes,
            'aVoter' => $aVoter,
            'competences' => $this->guildeC->listCompetences(),
            'categories' => $this->guildeC->listCategories(),
            'monNom' => $moi ? GuildeC::nomAffiche($moi->getPseudo(), $moi->getPrenom(), $moi->getNom()) : 'membre',
            'erreursGuilde' => $this->erreursGuilde,
            'erreursQuete' => $this->erreursQuete,
            'oldGuilde' => $this->oldGuilde,
            'oldQuete' => $this->oldQuete,
            'vueFormulaire' => $this->vueFormulaire,
            'vueParDefaut' => in_array($vue, $vues, true) ? $vue : 'guildes',
            'metiersActifs' => $this->metiersActifs,
        ] + $this->messages() + $this->donneesMetiers($maGuilde);
    }

    // Message à afficher : celui de l'action précédente (session), sinon celui de l'adresse (?ok=).
    private function messages(): array
    {
        $ok = is_string($_GET['ok'] ?? null) ? self::MESSAGES[$_GET['ok']] ?? null : null;
        $flash = $_SESSION['guilde_flash'] ?? null;
        unset($_SESSION['guilde_flash']);
        if ($flash && $flash['ok']) {
            $ok = $flash['message'];
        }
        return [
            'messageOk' => $ok,
            'messageErreur' => $flash && !$flash['ok'] ? $flash['message'] : $this->messageErreur,
            'ancien' => $flash['post'] ?? [],
        ];
    }

    private function donneesMetiers(?array $maGuilde): array
    {
        $vide = ['idG' => 0, 'monRole' => null, 'jeSuisOfficier' => false, 'levelUp' => null];
        if (!$this->metiersActifs) {
            return $vide;
        }
        if ($maGuilde === null) {
            return ['recommandation' => $this->donneesRecommandation(), 'postuler' => $this->donneesPostuler()] + $vide;
        }
        $idG = (int) $maGuilde['id_guilde'];
        $role = (new GuildeMetierC())->role($idG, $this->idUser);
        $vide['idG'] = $idG;
        if ($role === null) {
            return $vide;
        }
        $officier = $role !== 'membre';
        $niveauC = new GuildeNiveauXpC();
        $inactiviteC = new GuildeInactiviteC();
        return [
            'idG' => $idG,
            'monRole' => $role,
            'jeSuisOfficier' => $officier,
            'levelUp' => $niveauC->levelUp($idG, $this->idUser),
            'niveauXp' => [
                'prog' => $niveauC->progression($idG),
                'donMax' => min($niveauC->soldeDon($this->idUser), $niveauC->donDuJour($this->idUser)),
                'messages' => $niveauC->messages($idG),
            ],
            'classement' => $this->donneesClassement($idG),
            'evenement' => $this->donneesEvenement($idG),
            'inactivite' => ['membres' => $inactiviteC->membresAvecActivite($idG), 'historique' => $inactiviteC->historique($idG)],
            'attente' => $officier ? (new GuildeCandidatureC())->enAttente($idG) : [],
            'reglages' => $officier ? $this->donneesReglages($idG) : [],
        ];
    }

    private function donneesRecommandation(): array
    {
        $recommandationC = new GuildeRecommandationC();
        return [
            'preferences' => $recommandationC->preferences($this->idUser),
            'guildes' => $recommandationC->recommander($this->idUser),
            'candidatures' => (new GuildeCandidatureC())->mesCandidatures($this->idUser),
        ];
    }

    private function donneesPostuler(): array
    {
        $candidatureC = new GuildeCandidatureC();
        $res = [];
        foreach ($this->guildeC->listGuildes() as $g) {
            $id = (int) $g['id_guilde'];
            if (GuildeCandidatureC::surCandidature($id)) {
                $res[$id] = ['nom' => $g['nom'], 'regles' => $candidatureC->regles($id), 'questions' => $candidatureC->questions($id)];
            }
        }
        return $res;
    }

    private function donneesClassement(int $idG): array
    {
        $classementC = new GuildeClassementC();
        $res = ['graphiques' => $classementC->graphiques($idG)];
        foreach (['semaine', 'total'] as $periode) {
            $res[$periode] = ['guildes' => $classementC->guildes($periode), 'membres' => $classementC->membresClasses($periode, $idG)];
        }
        return $res;
    }

    private function donneesEvenement(int $idG): array
    {
        $evenementC = new GuildeEvenementC();
        $liste = $evenementC->lister($idG, $this->idUser);
        $calendrier = [];
        foreach ($liste as &$ev) {
            $ev['recu'] = (int) $ev['id_adversaire'] === $idG;
            $ev['ouvert'] = in_array($ev['statut'], ['propose', 'accepte'], true) && (int) $ev['a_venir'] === 1;
            if (!in_array($ev['statut'], ['refuse', 'annule'], true)) {
                $calendrier[] = [
                    'id' => (int) $ev['id_evenement'],
                    'title' => $ev['titre'],
                    'start' => str_replace(' ', 'T', $ev['date_debut']),
                    'end' => str_replace(' ', 'T', $ev['date_fin']),
                ];
            }
        }
        unset($ev);
        return ['liste' => $liste, 'calendrier' => $calendrier, 'adversaires' => $evenementC->adversaires($idG)];
    }

    private function donneesReglages(int $idG): array
    {
        $candidatureC = new GuildeCandidatureC();
        return [
            'profil' => (new GuildeRecommandationC())->profil($idG),
            'candidature' => $candidatureC->regles($idG),
            'questions' => array_values($candidatureC->questions($idG)),
            'inactivite' => (new GuildeInactiviteC())->regles($idG),
        ];
    }
}
