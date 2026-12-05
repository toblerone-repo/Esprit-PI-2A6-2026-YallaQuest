<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/publication.php';
require_once __DIR__ . '/../Models/signalement.php';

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

    private const STATUTS_OUVERTS = "('pending', 'reviewing')";
    private const AUTEUR = "COALESCE(NULLIF(u.pseudo, ''), CONCAT_WS(' ', u.prenom, u.nom))";
    private const PUBLICATIONS = "SELECT p.id_publication AS id, p.id_utilisateur AS author_id,
        p.type, p.titre AS title, p.contenu AS content, p.sources, p.statut AS status,
        CONCAT_WS(' ', p.date_publication, p.heure_publication) AS created_at, " . self::AUTEUR . ' AS author,
        (SELECT COUNT(*) FROM signalement s WHERE s.id_publication = p.id_publication) AS report_count
        FROM publication p JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur';
    private const SIGNALEMENTS = 'SELECT s.id_signalement AS id, s.id_publication AS publication_id,
        s.motif AS reason, s.commentaire AS details, s.statut AS status, s.date_signalement AS created_at,
        p.titre AS publication_title, p.contenu AS publication_content, p.statut AS publication_status,
        ' . self::AUTEUR . ' AS publication_author
        FROM signalement s JOIN publication p ON p.id_publication = s.id_publication
        JOIN utilisateur u ON u.id_utilisateur = p.id_utilisateur';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? config::getConnexion();
    }

    private function requete(string $sql, array $parametres = []): PDOStatement
    {
        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);
        return $requete;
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
        $sql = self::PUBLICATIONS . ' WHERE 1 = 1';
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
        $sql .= ' ORDER BY p.date_publication DESC, p.heure_publication DESC, p.id_publication DESC';
        return $this->lireListe($sql, $parametres, $limite);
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
        $this->db->beginTransaction();
        try {
            // La clé étrangère impose de retirer les signalements avant leur publication.
            if (!$this->requete('SELECT id_publication FROM publication WHERE id_publication = ? FOR UPDATE', [$id])->fetchColumn()) {
                throw new DomainException('Cette publication est introuvable.');
            }
            $this->requete('DELETE FROM signalement WHERE id_publication = ?', [$id]);
            $this->requete('DELETE FROM publication WHERE id_publication = ?', [$id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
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
            $sql .= " AND LOCATE(?, CONCAT_WS(' ', p.titre, s.commentaire, " . self::AUTEUR . ')) > 0';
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
        $requete = $this->requete("INSERT INTO signalement (motif, commentaire, date_signalement, statut, id_utilisateur, id_publication)
            SELECT ?, ?, ?, ?, ?, p.id_publication FROM publication p WHERE p.id_publication = ? AND p.statut = 'published'", [
            $signalement->getMotif(), $signalement->getCommentaire(), $signalement->getDateSignalement(),
            $signalement->getStatut(), $signalement->getIdUtilisateur(), $signalement->getIdPublication(),
        ]);
        if ($requete->rowCount() !== 1) {
            throw new DomainException('Cette publication n’est plus disponible.');
        }
        $id = (int) $this->db->lastInsertId();
        $signalement->setIdSignalement($id);
        return $id;
    }

    public function modererSignalement(int $id, string $action): void
    {
        // Le masquage et la clôture se font dans la même instruction pour rester atomiques.
        $sql = match ($action) {
            'hide' => "UPDATE publication p JOIN signalement s ON s.id_publication = p.id_publication
                    SET p.statut = 'hidden', s.statut = 'resolved'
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

    public function supprimerSignalement(int $id): void
    {
        if ($this->requete('DELETE FROM signalement WHERE id_signalement = ?', [$id])->rowCount() === 0) {
            throw new DomainException('Ce signalement est introuvable.');
        }
    }
}
