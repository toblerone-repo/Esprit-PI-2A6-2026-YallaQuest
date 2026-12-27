<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/publication.php';
require_once __DIR__ . '/../Models/signalement.php';
require_once __DIR__ . '/../Models/commentaire.php';
require_once __DIR__ . '/../Models/preference-publication.php';

class CommunauteC
{
    public const TYPES = ['Petite victoire', 'Conseil', 'Discussion'];
    public const STATUTS_PUBLICATION = ['published' => 'Publiée', 'draft' => 'Brouillon', 'hidden' => 'Masquée'];
    public const MOTIFS = [
        'spam' => 'Spam ou publicité',
        'inapproprie' => 'Contenu inapproprié',
        'dangereux' => 'Conseil potentiellement dangereux',
        'autre' => 'Autre motif',
    ];
    public const STATUTS_SIGNALEMENT = [
        'pending' => 'À traiter', 'reviewing' => 'En cours',
        'resolved' => 'Traité', 'dismissed' => 'Classé sans suite',
    ];
    public const LONGUEUR_COMMENTAIRE = 1000;

    /** Compte technique du bot de modération (créé par bot-moderation/api). */
    public const BOT_MAIL = 'yallabot@yallaquest.local';

    private const STATUTS_OUVERTS = "('pending', 'reviewing')";
    private const TAILLE_FOR_YOU = 8;
    private const HISTORIQUE_FOR_YOU = 96;
    private const POINTS_LIKE = 3;
    private const POINTS_COMMENTAIRE = 4;
    private const POINTS_REPONSE = 2;
    private const ORDRE_RECENT = 'p.date_publication DESC, p.heure_publication DESC, p.id_publication DESC';
    private const AUTEUR = "COALESCE(NULLIF(u.pseudo, ''), CONCAT_WS(' ', u.prenom, u.nom))";
    /** Chemin de la photo de profil de l'auteur (table images), NULL s'il n'en a pas. */
    private const AVATAR = '(SELECT i.chemin FROM images i WHERE i.id_image = u.img_profil)';
    private const PUBLICATIONS = "SELECT p.id_publication AS id, p.id_utilisateur AS author_id,
        p.type, p.titre AS title, p.contenu AS content, p.sources, p.statut AS status,
        CONCAT_WS(' ', p.date_publication, p.heure_publication) AS created_at, " . self::AUTEUR . ' AS author,
        ' . self::AVATAR . ' AS author_avatar,
        (SELECT COUNT(*) FROM signalement s WHERE s.id_publication = p.id_publication) AS report_count,
        (SELECT COUNT(*) FROM publication_like l WHERE l.id_publication = p.id_publication) AS like_count,
        (SELECT COUNT(*) FROM commentaire c WHERE c.id_publication = p.id_publication
            AND c.date_suppression IS NULL AND c.date_masquage IS NULL) AS comment_count
        FROM publication p JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur';
    private const SIGNALEMENTS = 'SELECT s.id_signalement AS id, s.id_publication AS publication_id,
        s.motif AS reason, s.commentaire AS details, s.statut AS status, s.date_signalement AS created_at,
        s.id_commentaire AS comment_id, c.contenu AS comment_content, c.date_suppression AS comment_deleted_at,
        c.date_masquage AS comment_hidden_at,
        p.titre AS publication_title, p.contenu AS publication_content, p.statut AS publication_status,
        ' . self::AUTEUR . " AS publication_author,
        COALESCE(NULLIF(a.pseudo, ''), CONCAT_WS(' ', a.prenom, a.nom)) AS comment_author,
        COALESCE(NULLIF(r.pseudo, ''), CONCAT_WS(' ', r.prenom, r.nom)) AS reporter,
        (r.mail = '" . self::BOT_MAIL . "') AS by_bot
        FROM signalement s JOIN publication p ON p.id_publication = s.id_publication
        JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur
        LEFT JOIN commentaire c ON c.id_commentaire = s.id_commentaire AND c.id_publication = s.id_publication
        LEFT JOIN utilisateur a ON a.id_utilisateur = c.id_utilisateur
        LEFT JOIN utilisateur r ON r.id_utilisateur = s.id_utilisateur";

    private PDO $db;
    private PreferencePublication $preferences;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
        $this->preferences = new PreferencePublication($this->db);
    }

    private function requete(string $sql, array $parametres = []): PDOStatement
    {
        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);
        return $requete;
    }

    private function enTransaction(callable $operation): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultat = $operation();
            $this->db->commit();
            return $resultat;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function lireListe(string $sql, array $parametres, ?int $limite): array
    {
        if ($limite !== null) {
            $sql .= ' LIMIT ' . max(0, $limite);
        }
        return $this->requete($sql, $parametres)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function lireCompteurs(string $sql, array $cles): array
    {
        $compteurs = $this->requete($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
        return $compteurs + array_fill_keys($cles, 0);
    }

    public static function texte(array $champs, string $cle, string $defaut = ''): string
    {
        $valeur = $champs[$cle] ?? $defaut;
        return is_string($valeur) ? trim($valeur) : '';
    }

    public static function lireFlash(): ?array
    {
        $flash = $_SESSION['communaute_flash'] ?? null;
        unset($_SESSION['communaute_flash']);
        return $flash;
    }

    public static function rediriger(string $destination, string $message): void
    {
        $_SESSION['communaute_flash'] = ['type' => 'success', 'message' => $message];
        header('Location: ' . $destination, true, 303);
        exit;
    }

    public function listerAuteurs(): array
    {
        return $this->requete('SELECT u.id_utilisateur, ' . self::AUTEUR . ' AS auteur
            FROM utilisateur u ORDER BY auteur, u.id_utilisateur')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function listerPublications(string $statut = 'all', string $type = 'all', string $recherche = '', ?int $limite = null): array
    {
        [$filtres, $parametres] = $this->filtresPublications($statut, $type, $recherche);
        return $this->lireListe(self::PUBLICATIONS . $filtres . ' ORDER BY ' . self::ORDRE_RECENT, $parametres, $limite);
    }

    private function filtresPublications(string $statut, string $type, string $recherche): array
    {
        $sql = ' WHERE 1 = 1';
        $parametres = [];
        if ($statut !== 'all') {
            $sql .= ' AND p.statut = ?';
            $parametres[] = $statut;
        }
        if ($type !== 'all') {
            $sql .= ' AND p.type = ?';
            $parametres[] = $type;
        }
        if ($recherche !== '') {
            $sql .= " AND LOCATE(?, CONCAT_WS(' ', p.titre, p.contenu, " . self::AUTEUR . ')) > 0';
            $parametres[] = $recherche;
        }
        return [$sql, $parametres];
    }

    public function listerPublicationsPourVous(
        int $utilisateur,
        string $type = 'all',
        string $recherche = '',
        bool $conserver = false,
        ?int $publicationActive = null
    ): array {
        $filtres = [$utilisateur, $type, $recherche];
        $etat = $_SESSION['communaute_for_you'] ?? [];
        if (($etat['filtres'] ?? null) !== $filtres) {
            $etat = ['filtres' => $filtres, 'vues' => [], 'lot' => [], 'autres' => false];
        }

        // Garder les cartes accessibles au retour d’une action, même depuis un autre onglet.
        if ($conserver && $etat['lot'] !== []) {
            $lot = $etat['lot'];
            if ($publicationActive !== null && !in_array($publicationActive, $lot, true)) {
                $lot[] = $publicationActive;
            }
            $publications = $this->chercherRecommandations($utilisateur, $type, $recherche, $lot, inclure: true);
            if ($publications !== []) {
                return ['publications' => $publications, 'autres' => $etat['autres']];
            }
        }

        $vues = $etat['vues'];
        $publications = $this->chercherRecommandations($utilisateur, $type, $recherche, $vues);
        if ($publications === [] && $vues !== []) {
            $vues = [];
            $publications = $this->chercherRecommandations($utilisateur, $type, $recherche);
        }
        $autres = count($publications) > self::TAILLE_FOR_YOU || ($publications !== [] && $vues !== []);
        if (count($publications) <= self::TAILLE_FOR_YOU) {
            // Au prochain tour, repartir des mieux classées en évitant le lot qui vient d’être affiché.
            $vues = [];
        }
        $publications = array_slice($publications, 0, self::TAILLE_FOR_YOU);
        $lot = array_map('intval', array_column($publications, 'id'));
        $_SESSION['communaute_for_you'] = [
            'filtres' => $filtres,
            'vues' => array_slice([...$vues, ...$lot], -self::HISTORIQUE_FOR_YOU),
            'lot' => $lot,
            'autres' => $autres,
        ];

        if ($conserver && $publicationActive !== null && !in_array($publicationActive, $lot, true)) {
            $publications = $this->chercherRecommandations($utilisateur, $type, $recherche, [...$lot, $publicationActive], inclure: true);
        }
        return ['publications' => $publications, 'autres' => $autres];
    }

    private function chercherRecommandations(
        int $utilisateur,
        string $type,
        string $recherche,
        array $ids = [],
        bool $inclure = false
    ): array {
        [$filtres, $parametres] = $this->filtresPublications('published', $type, $recherche);
        $types = implode(', ', array_fill(0, count(self::TYPES), '?'));
        $sql = self::PUBLICATIONS . ' LEFT JOIN preference_publication pref
            ON pref.id_utilisateur = ? AND pref.categorie = p.type' . $filtres
            . " AND p.id_utilisateur <> ? AND p.type IN ($types)";
        $parametres = [$utilisateur, ...$parametres, $utilisateur, ...self::TYPES];
        if ($ids !== []) {
            $liste = implode(', ', array_fill(0, count($ids), '?'));
            $operateur = $inclure ? 'IN' : 'NOT IN';
            $sql .= " AND p.id_publication $operateur ($liste)";
            $parametres = [...$parametres, ...$ids];
        }
        $sql .= ' ORDER BY COALESCE(pref.score, 0) DESC, ' . self::ORDRE_RECENT;
        return $this->lireListe($sql, $parametres, self::TAILLE_FOR_YOU + 1);
    }

    public function trouverPublication(int $id): ?array
    {
        return $this->requete(self::PUBLICATIONS . ' WHERE p.id_publication = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function compterPublications(): array
    {
        return $this->lireCompteurs(
            'SELECT statut, COUNT(*) FROM publication GROUP BY statut',
            array_keys(self::STATUTS_PUBLICATION)
        );
    }

    public function compterPublicationsParType(): array
    {
        return $this->lireCompteurs(
            "SELECT type, COUNT(*) FROM publication WHERE statut = 'published' GROUP BY type",
            self::TYPES
        );
    }

    public function statistiquesCommunaute(int $jours): array
    {
        $conversations = $this->requete("SELECT COUNT(*) AS total,
            COUNT(id_commentaire_parent) AS reponses,
            COUNT(CASE WHEN date_suppression IS NULL AND date_masquage IS NULL THEN 1 END) AS visibles,
            COUNT(CASE WHEN date_suppression IS NULL AND date_masquage IS NOT NULL THEN 1 END) AS masques,
            COUNT(date_suppression) AS supprimes
            FROM commentaire")->fetch(PDO::FETCH_ASSOC);
        $signalements = $this->requete("SELECT COUNT(*) AS total, COUNT(s.id_commentaire) AS commentaires,
            COUNT(CASE WHEN u.mail = ? THEN 1 END) AS yallabot
            FROM signalement s JOIN utilisateur u ON u.id_utilisateur = s.id_utilisateur", [self::BOT_MAIL])
            ->fetch(PDO::FETCH_ASSOC);
        $publicationsActives = $this->lireListe(self::PUBLICATIONS . "
            WHERE p.statut = 'published'
            HAVING like_count > 0 OR comment_count > 0
            ORDER BY like_count + comment_count DESC, p.date_publication DESC, p.heure_publication DESC, p.id_publication DESC",
            [], 5);

        return [
            'publications' => $this->compterPublications(),
            'types' => $this->compterPublicationsParType(),
            'likes' => (int) $this->requete('SELECT COUNT(*) FROM publication_like')->fetchColumn(),
            'conversations' => $conversations,
            'signalements' => $signalements,
            'statuts_signalement' => $this->compterSignalements(),
            'motifs' => $this->lireCompteurs('SELECT motif, COUNT(*) FROM signalement GROUP BY motif', array_keys(self::MOTIFS)),
            'publications_actives' => $publicationsActives,
            'bot' => $this->statistiquesBot(),
            'activite' => $this->activiteCommunaute($jours),
        ];
    }

    private function activiteCommunaute(int $jours): array
    {
        $aujourdhui = new DateTimeImmutable(substr($this->dateSysteme(), 0, 10));
        $fin = $aujourdhui->modify('+1 day');
        $debut = $fin->modify('-' . max(1, min(90, $jours)) . ' days');
        $bornes = [$debut->format('Y-m-d'), $fin->format('Y-m-d')];
        $series = ['publications' => 0, 'likes' => 0, 'commentaires' => 0, 'reponses' => 0, 'signalements' => 0];
        $activite = [];
        foreach (new DatePeriod($debut, new DateInterval('P1D'), $fin) as $jour) {
            $activite[$jour->format('Y-m-d')] = $series;
        }

        $evenements = $this->requete("SELECT date_publication AS jour, 'publications' AS serie, COUNT(*) AS nombre
            FROM publication WHERE date_publication >= ? AND date_publication < ? GROUP BY date_publication
            UNION ALL
            SELECT DATE(date_creation), 'likes', COUNT(*)
            FROM publication_like WHERE date_creation >= ? AND date_creation < ? GROUP BY DATE(date_creation)
            UNION ALL
            SELECT DATE(date_creation), IF(id_commentaire_parent IS NULL, 'commentaires', 'reponses'), COUNT(*)
            FROM commentaire WHERE date_creation >= ? AND date_creation < ? GROUP BY 1, 2
            UNION ALL
            SELECT date_signalement, 'signalements', COUNT(*)
            FROM signalement WHERE date_signalement >= ? AND date_signalement < ? GROUP BY date_signalement",
            [...$bornes, ...$bornes, ...$bornes, ...$bornes])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($evenements as $evenement) {
            $activite[$evenement['jour']][$evenement['serie']] = (int) $evenement['nombre'];
        }
        return $activite;
    }

    public static function validerContenuPublication(array $champs): void
    {
        if (!in_array($champs['type'], self::TYPES, true)) {
            throw new DomainException('Choisis un type de publication de la liste.');
        }
        $longueurTitre = mb_strlen($champs['title'], 'UTF-8');
        $longueurContenu = mb_strlen($champs['content'], 'UTF-8');
        if ($longueurTitre < 3 || $longueurTitre > 150) {
            throw new DomainException('Le titre doit contenir entre 3 et 150 caractères.');
        }
        if ($longueurContenu < 10 || $longueurContenu > 5000) {
            throw new DomainException('Le message doit contenir entre 10 et 5000 caractères.');
        }
        if (strlen($champs['sources']) > 65535) {
            throw new DomainException('Les sources dépassent la taille autorisée.');
        }
    }

    public function dateSysteme(): string
    {
        return $this->requete('SELECT CURRENT_TIMESTAMP')->fetchColumn();
    }

    public static function formaterDatePublication(string $horodatage): string
    {
        [$jour, $heure] = array_pad(explode(' ', $horodatage, 2), 2, null);
        $date = (new DateTimeImmutable($jour))->format('d/m/Y');
        return $heure === null ? $date : $date . ' à ' . substr($heure, 0, 5);
    }

    public static function preparerPublication(array $champs, int $auteur, string $statut): Publication
    {
        self::validerContenuPublication($champs);
        if ($auteur < 1 || !isset(self::STATUTS_PUBLICATION[$statut])) {
            throw new DomainException('Choisis un auteur et un statut valides.');
        }

        $publication = new Publication();
        $publication->setIdUtilisateur($auteur);
        $publication->setType($champs['type']);
        $publication->setTitre($champs['title']);
        $publication->setContenu($champs['content']);
        $publication->setSources($champs['sources'] === '' ? null : $champs['sources']);
        $publication->setStatut($statut);
        return $publication;
    }

    private function valeursPublication(Publication $publication): array
    {
        return [
            $publication->getType(), $publication->getTitre(), $publication->getContenu(),
            $publication->getSources(), $publication->getStatut(), $publication->getIdUtilisateur(),
        ];
    }

    public function ajouterPublication(Publication $publication): int
    {
        $this->requete('INSERT INTO publication (type, titre, contenu, sources, statut, id_utilisateur, date_publication, heure_publication)
            VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE, CURRENT_TIME)', $this->valeursPublication($publication));
        $id = (int) $this->db->lastInsertId();
        $publication->setIdPublication($id);
        return $id;
    }

    public function modifierPublication(Publication $publication): void
    {
        $id = $publication->getIdPublication();
        $parametres = [...$this->valeursPublication($publication), $id];
        // Horodater le passage d’un brouillon en ligne avant de mettre à jour son statut.
        $horodatage = $publication->getStatut() === 'published'
            ? "date_publication = IF(statut = 'draft', CURRENT_DATE, date_publication),
               heure_publication = IF(statut = 'draft', CURRENT_TIME, heure_publication),"
            : '';
        $requete = $this->requete("UPDATE publication SET type = ?, titre = ?, contenu = ?, sources = ?,
            $horodatage statut = ?, id_utilisateur = ? WHERE id_publication = ?", $parametres);
        if ($requete->rowCount() === 0 && ($id === null || $this->trouverPublication($id) === null)) {
            throw new DomainException('Cette publication est introuvable.');
        }
    }

    public function supprimerPublication(int $id): void
    {
        $this->enTransaction(function () use ($id): void {
            // Les signalements historiques doivent être retirés avant la publication.
            if (!$this->requete('SELECT id_publication FROM publication WHERE id_publication = ? FOR UPDATE', [$id])->fetchColumn()) {
                throw new DomainException('Cette publication est introuvable.');
            }
            $this->requete('DELETE FROM signalement WHERE id_publication = ?', [$id]);
            $this->requete('DELETE FROM publication WHERE id_publication = ?', [$id]);
        });
    }

    public function listerLikesUtilisateur(int $utilisateur): array
    {
        return $this->requete('SELECT id_publication, 1 FROM publication_like WHERE id_utilisateur = ?', [$utilisateur])
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function definirLike(int $publication, int $utilisateur, bool $aime): void
    {
        $this->enTransaction(function () use ($publication, $utilisateur, $aime): void {
            $ligne = $this->verrouillerPublicationPubliee($publication);
            $parametres = [$publication, $utilisateur];
            $actuel = $this->requete('SELECT categorie_interet FROM publication_like
                WHERE id_publication = ? AND id_utilisateur = ?', $parametres)->fetch(PDO::FETCH_ASSOC);
            if (($actuel !== false) === $aime) {
                return;
            }

            if ($aime) {
                $categorie = $this->categorieInteret($ligne, $utilisateur);
                $this->requete('INSERT INTO publication_like (id_publication, id_utilisateur, categorie_interet)
                    VALUES (?, ?, ?)', [...$parametres, $categorie]);
            } else {
                // Retirer les points de la catégorie créditée lors du like.
                $categorie = $actuel['categorie_interet'];
                $suppression = $this->requete('DELETE FROM publication_like WHERE id_publication = ? AND id_utilisateur = ?', $parametres);
                if ($suppression->rowCount() === 0) {
                    return;
                }
            }
            if ($categorie !== null) {
                $this->preferences->ajusterScore($utilisateur, $categorie, $aime ? self::POINTS_LIKE : -self::POINTS_LIKE);
            }
        });
    }

    private function verrouillerPublicationPubliee(int $publication): array
    {
        $ligne = $this->requete("SELECT id_utilisateur, type FROM publication
            WHERE id_publication = ? AND statut = 'published' FOR UPDATE", [$publication])->fetch(PDO::FETCH_ASSOC);
        if ($ligne === false) {
            throw new DomainException('Cette publication n’est plus disponible.');
        }
        return $ligne;
    }

    private function categorieInteret(array $publication, int $utilisateur): ?string
    {
        return $utilisateur !== (int) $publication['id_utilisateur'] && in_array($publication['type'], self::TYPES, true)
            ? $publication['type'] : null;
    }

    public function listerCommentaires(array $publications, bool $inclureModeration = false): array
    {
        if ($publications === []) {
            return [];
        }
        $parametres = implode(', ', array_fill(0, count($publications), '?'));
        $sql = 'SELECT c.id_commentaire AS id, c.id_publication AS publication_id,
            c.id_commentaire_parent AS parent_id, c.id_utilisateur AS author_id,
            c.contenu AS content, c.date_creation AS created_at, c.date_suppression AS deleted_at,
            c.date_masquage AS hidden_at, ' . self::AUTEUR . ' AS author, ' . self::AVATAR . " AS author_avatar
            FROM commentaire c LEFT JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
            WHERE c.id_publication IN ($parametres)";
        if (!$inclureModeration) {
            $sql .= ' AND ((c.date_suppression IS NULL AND c.date_masquage IS NULL)
                OR (c.id_commentaire_parent IS NULL AND EXISTS (
                    SELECT 1 FROM commentaire r WHERE r.id_commentaire_parent = c.id_commentaire
                    AND r.id_publication = c.id_publication AND r.date_suppression IS NULL AND r.date_masquage IS NULL
                )))';
        }
        $fils = [];
        foreach ($this->lireListe($sql . ' ORDER BY c.date_creation, c.id_commentaire', $publications, null) as $commentaire) {
            $fils[$commentaire['publication_id']][$commentaire['parent_id'] ?? 0][] = $commentaire;
        }
        return $fils;
    }

    public function ajouterCommentaire(Commentaire $commentaire, ?string $jeton = null): int
    {
        $contenu = trim($commentaire->getContenu());
        if ($contenu === '' || mb_strlen($contenu, 'UTF-8') > self::LONGUEUR_COMMENTAIRE) {
            throw new DomainException('Le commentaire doit contenir entre 1 et ' . self::LONGUEUR_COMMENTAIRE . ' caractères.');
        }
        if ($jeton !== null && preg_match('/\A[0-9a-f]{32}\z/', $jeton) !== 1) {
            throw new DomainException('Le formulaire de commentaire est invalide.');
        }
        $publication = $commentaire->getIdPublication();
        $utilisateur = $commentaire->getIdUtilisateur();
        $parent = $commentaire->getIdCommentaireParent();
        return $this->enTransaction(function () use ($publication, $utilisateur, $contenu, $parent, $jeton): int {
            $ligne = $this->verrouillerPublicationPubliee($publication);
            if ($jeton !== null) {
                $existant = $this->requete('SELECT id_commentaire FROM commentaire
                    WHERE id_publication = ? AND id_utilisateur = ? AND jeton_creation = ?',
                    [$publication, $utilisateur, $jeton])->fetchColumn();
                if ($existant !== false) {
                    return (int) $existant;
                }
            }
            $requete = $this->requete("INSERT INTO commentaire (id_publication, id_utilisateur, contenu, id_commentaire_parent, jeton_creation)
                SELECT p.id_publication, ?, ?, c.id_commentaire, ? FROM publication p
                LEFT JOIN commentaire c ON c.id_commentaire = ? AND c.id_publication = p.id_publication
                WHERE p.id_publication = ? AND p.statut = 'published'
                AND (? IS NULL OR (c.id_commentaire IS NOT NULL AND c.id_commentaire_parent IS NULL
                    AND c.date_suppression IS NULL AND c.date_masquage IS NULL))",
                [$utilisateur, $contenu, $jeton, $parent, $publication, $parent]);
            if ($requete->rowCount() !== 1) {
                throw new DomainException('Cette publication ou ce commentaire n’accepte plus de réponse.');
            }

            $id = (int) $this->db->lastInsertId();
            $categorie = $this->categorieInteret($ligne, $utilisateur);
            if ($categorie !== null) {
                $points = $parent === null ? self::POINTS_COMMENTAIRE : self::POINTS_REPONSE;
                $this->preferences->ajusterScore($utilisateur, $categorie, $points);
            }
            return $id;
        });
    }

    public function supprimerCommentaire(int $publication, int $commentaire, int $utilisateur): void
    {
        $requete = $this->requete("UPDATE commentaire c JOIN publication p ON p.id_publication = c.id_publication
            SET c.contenu = '', c.date_suppression = CURRENT_TIMESTAMP
            WHERE p.id_publication = ? AND p.statut = 'published' AND c.id_commentaire = ?
                AND c.id_utilisateur = ? AND c.date_suppression IS NULL AND c.date_masquage IS NULL",
            [$publication, $commentaire, $utilisateur]);
        if ($requete->rowCount() !== 1) {
            throw new DomainException('Ce commentaire ne peut pas être supprimé.');
        }
    }

    public function listerSignalements(string $statut = 'all', string $recherche = '', ?int $publication = null, ?int $limite = null): array
    {
        $sql = self::SIGNALEMENTS . ' WHERE 1 = 1';
        $parametres = [];
        if ($statut === 'open') {
            $sql .= ' AND s.statut IN ' . self::STATUTS_OUVERTS;
        } elseif ($statut === 'closed') {
            $sql .= " AND s.statut IN ('resolved', 'dismissed')";
        } elseif ($statut !== 'all') {
            $sql .= ' AND s.statut = ?';
            $parametres[] = $statut;
        }
        if ($publication !== null) {
            $sql .= ' AND s.id_publication = ?';
            $parametres[] = $publication;
        }
        if ($recherche !== '') {
            $sql .= " AND LOCATE(?, CONCAT_WS(' ', p.titre, s.commentaire, c.contenu, a.pseudo, a.prenom, a.nom, " . self::AUTEUR . ')) > 0';
            $parametres[] = $recherche;
        }
        $sql .= ' ORDER BY s.date_signalement DESC, s.id_signalement DESC';
        return $this->lireListe($sql, $parametres, $limite);
    }

    public function trouverSignalement(int $id): ?array
    {
        return $this->requete(self::SIGNALEMENTS . ' WHERE s.id_signalement = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function compterSignalements(): array
    {
        return $this->lireCompteurs(
            'SELECT statut, COUNT(*) FROM signalement GROUP BY statut',
            array_keys(self::STATUTS_SIGNALEMENT)
        );
    }

    public function ajouterSignalement(Signalement $signalement): int
    {
        if (!isset(self::MOTIFS[$signalement->getMotif()])) {
            throw new DomainException('Choisis un motif de signalement de la liste.');
        }
        if (mb_strlen($signalement->getCommentaire() ?? '', 'UTF-8') > 1000) {
            throw new DomainException('Les précisions ne doivent pas dépasser 1000 caractères.');
        }
        $commentaire = $signalement->getIdCommentaire();
        $requete = $this->requete("INSERT INTO signalement (motif, commentaire, date_signalement, statut, id_utilisateur, id_publication, id_commentaire)
            SELECT ?, ?, ?, ?, ?, p.id_publication, c.id_commentaire FROM publication p
            LEFT JOIN commentaire c ON c.id_commentaire = ? AND c.id_publication = p.id_publication
            WHERE p.id_publication = ? AND p.statut = 'published'
                AND (? IS NULL OR (c.id_commentaire IS NOT NULL AND c.date_suppression IS NULL AND c.date_masquage IS NULL))", [
            $signalement->getMotif(), $signalement->getCommentaire(), $signalement->getDateSignalement(),
            $signalement->getStatut(), $signalement->getIdUtilisateur(), $commentaire, $signalement->getIdPublication(), $commentaire,
        ]);
        if ($requete->rowCount() !== 1) {
            throw new DomainException($commentaire === null ? 'Cette publication n’est plus disponible.' : 'Ce commentaire n’est plus disponible.');
        }
        $id = (int) $this->db->lastInsertId();
        $signalement->setIdSignalement($id);
        return $id;
    }

    public function modererSignalement(int $id, string $action): void
    {
        // Le masquage et la clôture se font dans la même instruction pour rester atomiques.
        $sql = match ($action) {
            'hide' => "UPDATE signalement s JOIN publication p ON p.id_publication = s.id_publication
                    LEFT JOIN commentaire c ON c.id_commentaire = s.id_commentaire AND c.id_publication = s.id_publication
                    SET p.statut = IF(s.id_commentaire IS NULL, 'hidden', p.statut),
                        c.date_masquage = COALESCE(c.date_masquage, CURRENT_TIMESTAMP), s.statut = 'resolved'
                    WHERE s.id_signalement = ? AND s.statut IN " . self::STATUTS_OUVERTS,
            'keep' => "UPDATE signalement SET statut = 'dismissed'
                    WHERE id_signalement = ? AND statut IN " . self::STATUTS_OUVERTS,
            'review' => "UPDATE signalement SET statut = 'reviewing' WHERE id_signalement = ? AND statut = 'pending'",
            default => throw new DomainException('Décision de modération invalide.'),
        };
        if ($this->requete($sql, [$id])->rowCount() === 0) {
            throw new DomainException('Ce signalement a déjà été modifié ou supprimé.');
        }
    }

    /**
     * Activité de YallaBot (null si le bot n'a jamais tourné : table absente).
     * @return array{analysees:int, signalements:int, masquages:int, derniere:?string}|null
     */
    public function statistiquesBot(): ?array
    {
        try {
            $ligne = $this->requete("SELECT COUNT(*) AS analysees,
                    COALESCE(SUM(action = 'signalement'), 0) AS signalements,
                    COALESCE(SUM(action = 'masquage'), 0) AS masquages,
                    MAX(date_maj) AS derniere
                FROM moderation_bot_analyse WHERE statut = 'analysee'")->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
        return [
            'analysees' => (int) $ligne['analysees'], 'signalements' => (int) $ligne['signalements'],
            'masquages' => (int) $ligne['masquages'], 'derniere' => $ligne['derniere'],
        ];
    }

    public function supprimerSignalement(int $id): void
    {
        if ($this->requete('DELETE FROM signalement WHERE id_signalement = ?', [$id])->rowCount() === 0) {
            throw new DomainException('Ce signalement est introuvable.');
        }
    }
}
