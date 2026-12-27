<?php
// Module Objectifs : contrôleur ObjectifC (CRUD transactionnel, aucune XP).
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/objectif.php';

class ObjectifC
{
    private PDO $db;
    private string $lastError = '';

    public function __construct()
    {
        $this->db = config::getConnexion();
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    /**
     * Liste toutes les catégories disponibles pour les formulaires.
     */
    public function listerCategories(): array
    {
        $stmt = $this->db->prepare('SELECT id_categorie, nom, description FROM categorie ORDER BY id_categorie ASC');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Liste toutes les compétences disponibles pour les formulaires.
     */
    public function listerCompetences(): array
    {
        $stmt = $this->db->prepare('SELECT id_competence, nom, description FROM competence ORDER BY id_competence ASC');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée un objectif et ses étapes obligatoires dans une transaction.
     * Retourne l'identifiant de l'objectif créé, ou false en cas de validation refusée / erreur.
     */
    public function ajouterObjectif(
        int $idUser,
        string $titre,
        string $note,
        int $idCategorie,
        int $idCompetence,
        string $dateDebut,
        string $dateFin,
        array $etapes
    ): int|false {
        $this->lastError = '';

        $titre = trim($titre);
        $note = trim($note);

        if ($idUser < 1) {
            $this->lastError = 'Utilisateur invalide.';
            return false;
        }
        if ($titre === '') {
            $this->lastError = "L'intitulé de l'objectif est obligatoire.";
            return false;
        }
        if ($idCategorie < 1) {
            $this->lastError = 'Veuillez choisir une catégorie.';
            return false;
        }
        if ($idCompetence < 1) {
            $this->lastError = 'Veuillez choisir une compétence.';
            return false;
        }
        if (empty($etapes)) {
            $this->lastError = 'Chaque objectif doit contenir au moins une étape.';
            return false;
        }

        $etapesNettoyees = [];
        foreach ($etapes as $etapeTitre) {
            if (!is_string($etapeTitre) && !is_numeric($etapeTitre)) {
                $this->lastError = 'Une étape est invalide.';
                return false;
            }
            $clean = trim((string) $etapeTitre);
            if ($clean === '') {
                $this->lastError = 'Le titre d\'une étape ne peut pas être vide.';
                return false;
            }
            $etapesNettoyees[] = $clean;
        }

        try {
            $dtDebut = new DateTimeImmutable(trim($dateDebut));
            $dtFin = new DateTimeImmutable(trim($dateFin));
        } catch (Throwable $e) {
            $this->lastError = 'Dates de début ou de fin invalides.';
            return false;
        }

        if ($dtFin < $dtDebut) {
            $this->lastError = 'La date de fin doit être postérieure à la date de début.';
            return false;
        }

        if (!$this->recordExists('utilisateur', 'id_utilisateur', $idUser)) {
            $this->lastError = 'Utilisateur introuvable.';
            return false;
        }
        if (!$this->recordExists('categorie', 'id_categorie', $idCategorie)) {
            $this->lastError = 'Catégorie introuvable.';
            return false;
        }
        if (!$this->recordExists('competence', 'id_competence', $idCompetence)) {
            $this->lastError = 'Compétence introuvable.';
            return false;
        }

        $maintenant = new DateTimeImmutable('now');
        $statutInitial = ($dtDebut > $maintenant) ? 'a_venir' : 'en_cours';

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
            }

            $stmtObj = $this->db->prepare(
                'INSERT INTO objectif (titre, note, description, date_debut, date_fin, statut, id_utilisateur, id_categorie, id_competence)
                 VALUES (:titre, :note, :description, :date_debut, :date_fin, :statut, :id_utilisateur, :id_categorie, :id_competence)'
            );
            $noteValeur = ($note !== '') ? $note : null;
            $stmtObj->execute([
                'titre' => $titre,
                'note' => $noteValeur,
                'description' => $noteValeur,
                'date_debut' => $dtDebut->format('Y-m-d H:i:s'),
                'date_fin' => $dtFin->format('Y-m-d H:i:s'),
                'statut' => $statutInitial,
                'id_utilisateur' => $idUser,
                'id_categorie' => $idCategorie,
                'id_competence' => $idCompetence,
            ]);

            $idObjectif = (int) $this->db->lastInsertId();

            $stmtEtape = $this->db->prepare(
                'INSERT INTO etape_objectif (titre, est_validee, date_validation, id_objectif)
                 VALUES (:titre, 0, NULL, :id_objectif)'
            );
            foreach ($etapesNettoyees as $etapeTitre) {
                $stmtEtape->execute([
                    'titre' => $etapeTitre,
                    'id_objectif' => $idObjectif,
                ]);
            }

            $this->db->commit();
            return $idObjectif;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ObjectifC::ajouterObjectif : ' . $e->getMessage());
            $this->lastError = "Impossible d'enregistrer l'objectif.";
            return false;
        }
    }

    /**
     * Création d'un objectif par l'administrateur pour un aventurier (même validation).
     */
    public function ajouterObjectifAdmin(
        int $idAventurier,
        string $titre,
        string $note,
        int $idCategorie,
        int $idCompetence,
        string $dateDebut,
        string $dateFin,
        array $etapes
    ): int|false {
        return $this->ajouterObjectif(
            $idAventurier,
            $titre,
            $note,
            $idCategorie,
            $idCompetence,
            $dateDebut,
            $dateFin,
            $etapes
        );
    }

    /**
     * Création d'un objectif par l'administrateur pour un aventurier à partir de son e-mail.
     */
    public function ajouterObjectifAdminParEmail(
        string $emailAventurier,
        string $titre,
        string $note,
        int $idCategorie,
        int $idCompetence,
        string $dateDebut,
        string $dateFin,
        array $etapes
    ): int|false {
        $this->lastError = '';
        $email = trim($emailAventurier);

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->lastError = "Veuillez saisir une adresse e-mail valide pour l'aventurier.";
            return false;
        }

        $stmt = $this->db->prepare('SELECT id_utilisateur FROM utilisateur WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => $email]);
        $idAventurier = $stmt->fetchColumn();

        if ($idAventurier === false) {
            $this->lastError = 'Aucun aventurier trouvé avec cette adresse e-mail.';
            return false;
        }

        return $this->ajouterObjectifAdmin(
            (int) $idAventurier,
            $titre,
            $note,
            $idCategorie,
            $idCompetence,
            $dateDebut,
            $dateFin,
            $etapes
        );
    }

    /**
     * Liste les objectifs de l'utilisateur connecté avec catégorie, compétence, étapes et %.
     */
    public function listerObjectifs(int $idUser): array
    {
        if ($idUser < 1) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT o.id_objectif, o.id_objectif AS id, o.titre, o.note, o.description,
                    o.date_debut, o.date_fin, o.date_limite, o.statut, o.date_creation,
                    o.id_utilisateur, o.id_categorie, o.id_competence,
                    c.nom AS categorie_nom,
                    comp.nom AS competence_nom
             FROM objectif o
             LEFT JOIN categorie c ON c.id_categorie = o.id_categorie
             LEFT JOIN competence comp ON comp.id_competence = o.id_competence
             WHERE o.id_utilisateur = :id_utilisateur
             ORDER BY o.date_creation DESC, o.id_objectif DESC'
        );
        $stmt->execute(['id_utilisateur' => $idUser]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->enrichirAvecEtapes($rows);
    }

    /**
     * Liste tous les objectifs pour le back-office (y compris ceux sans id_utilisateur),
     * avec filtre optionnel par statut ('a_venir', 'en_cours', 'atteint').
     */
    public function listerTousLesObjectifs(?string $filtreStatut = null): array
    {
        $sql = 'SELECT o.id_objectif, o.id_objectif AS id, o.titre, o.note, o.description,
                       o.date_debut, o.date_fin, o.date_limite, o.statut, o.date_creation,
                       o.id_utilisateur, o.id_categorie, o.id_competence,
                       c.nom AS categorie_nom,
                       comp.nom AS competence_nom,
                       u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, u.pseudo AS utilisateur_pseudo, u.mail AS utilisateur_mail
                FROM objectif o
                LEFT JOIN categorie c ON c.id_categorie = o.id_categorie
                LEFT JOIN competence comp ON comp.id_competence = o.id_competence
                LEFT JOIN utilisateur u ON u.id_utilisateur = o.id_utilisateur';

        $params = [];
        if (in_array($filtreStatut, ['a_venir', 'en_cours', 'atteint'], true)) {
            $sql .= ' WHERE o.statut = :statut';
            $params['statut'] = $filtreStatut;
        }
        $sql .= ' ORDER BY o.date_creation DESC, o.id_objectif DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->enrichirAvecEtapes($rows);
    }

    /**
     * Récupère les étapes d'un objectif, ordonnées par identifiant croissant.
     */
    public function recupererEtapes(int $idObjectif): array
    {
        if ($idObjectif < 1) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT id_etape_objectif, titre, est_validee, date_validation, id_objectif
             FROM etape_objectif
             WHERE id_objectif = :id_objectif
             ORDER BY id_etape_objectif ASC'
        );
        $stmt->execute(['id_objectif' => $idObjectif]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inverse l'état d'une étape appartenant à un objectif de l'utilisateur,
     * puis recalcule le statut de l'objectif dans la même transaction.
     */
    public function basculerEtape(int $idEtape, int $idUser): array|false
    {
        $this->lastError = '';
        if ($idEtape < 1 || $idUser < 1) {
            $this->lastError = 'Paramètres invalides.';
            return false;
        }

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
            }

            $stmt = $this->db->prepare(
                'SELECT eo.id_etape_objectif, eo.est_validee, eo.id_objectif, o.date_debut
                 FROM etape_objectif eo
                 INNER JOIN objectif o ON o.id_objectif = eo.id_objectif
                 WHERE eo.id_etape_objectif = :id_etape AND o.id_utilisateur = :id_utilisateur
                 FOR UPDATE'
            );
            $stmt->execute([
                'id_etape' => $idEtape,
                'id_utilisateur' => $idUser,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->db->rollBack();
                $this->lastError = 'Étape introuvable ou accès refusé.';
                return false;
            }

            $nouvelEtat = ((int) $row['est_validee'] === 1) ? 0 : 1;
            $idObjectif = (int) $row['id_objectif'];

            if ($nouvelEtat === 1) {
                $updEtape = $this->db->prepare(
                    'UPDATE etape_objectif SET est_validee = 1, date_validation = NOW() WHERE id_etape_objectif = :id_etape'
                );
            } else {
                $updEtape = $this->db->prepare(
                    'UPDATE etape_objectif SET est_validee = 0, date_validation = NULL WHERE id_etape_objectif = :id_etape'
                );
            }
            $updEtape->execute(['id_etape' => $idEtape]);

            $statsStmt = $this->db->prepare(
                'SELECT COUNT(*) AS total,
                        COALESCE(SUM(CASE WHEN est_validee = 1 THEN 1 ELSE 0 END), 0) AS validees
                 FROM etape_objectif
                 WHERE id_objectif = :id_objectif'
            );
            $statsStmt->execute(['id_objectif' => $idObjectif]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

            $total = (int) ($stats['total'] ?? 0);
            $validees = (int) ($stats['validees'] ?? 0);

            if ($total > 0 && $validees === $total) {
                $nouveauStatut = 'atteint';
            } else {
                $estFutur = false;
                if (!empty($row['date_debut'])) {
                    $dtDebut = new DateTimeImmutable((string) $row['date_debut']);
                    $estFutur = ($dtDebut > new DateTimeImmutable('now'));
                }
                $nouveauStatut = $estFutur ? 'a_venir' : 'en_cours';
            }

            $updObj = $this->db->prepare(
                'UPDATE objectif SET statut = :statut WHERE id_objectif = :id_objectif'
            );
            $updObj->execute([
                'statut' => $nouveauStatut,
                'id_objectif' => $idObjectif,
            ]);

            $this->db->commit();

            return [
                'id_etape_objectif' => $idEtape,
                'est_validee' => $nouvelEtat,
                'id_objectif' => $idObjectif,
                'statut' => $nouveauStatut,
                'total_etapes' => $total,
                'etapes_validees' => $validees,
                'pourcentage' => $total > 0 ? (int) round(($validees / $total) * 100) : 0,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ObjectifC::basculerEtape : ' . $e->getMessage());
            $this->lastError = "Impossible de mettre à jour l'étape.";
            return false;
        }
    }

    /**
     * Supprime un objectif appartenant à l'utilisateur connecté (étapes d'abord, en transaction).
     */
    public function supprimerObjectif(int $idObjectif, int $idUser): bool
    {
        $this->lastError = '';
        if ($idObjectif < 1 || $idUser < 1) {
            $this->lastError = 'Paramètres invalides.';
            return false;
        }

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
            }

            $check = $this->db->prepare(
                'SELECT id_objectif FROM objectif WHERE id_objectif = :id_objectif AND id_utilisateur = :id_utilisateur FOR UPDATE'
            );
            $check->execute([
                'id_objectif' => $idObjectif,
                'id_utilisateur' => $idUser,
            ]);
            if (!$check->fetchColumn()) {
                $this->db->rollBack();
                $this->lastError = 'Objectif introuvable ou accès refusé.';
                return false;
            }

            $delEtapes = $this->db->prepare('DELETE FROM etape_objectif WHERE id_objectif = :id_objectif');
            $delEtapes->execute(['id_objectif' => $idObjectif]);

            $delObj = $this->db->prepare(
                'DELETE FROM objectif WHERE id_objectif = :id_objectif AND id_utilisateur = :id_utilisateur'
            );
            $delObj->execute([
                'id_objectif' => $idObjectif,
                'id_utilisateur' => $idUser,
            ]);

            $ok = $delObj->rowCount() === 1;
            $this->db->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ObjectifC::supprimerObjectif : ' . $e->getMessage());
            $this->lastError = "Impossible de supprimer l'objectif.";
            return false;
        }
    }

    /**
     * Supprime n'importe quel objectif côté admin (sans contrôle de propriété), en transaction.
     */
    public function supprimerObjectifAdmin(int $idObjectif): bool
    {
        $this->lastError = '';
        if ($idObjectif < 1) {
            $this->lastError = 'Identifiant invalide.';
            return false;
        }

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
            }

            $delEtapes = $this->db->prepare('DELETE FROM etape_objectif WHERE id_objectif = :id_objectif');
            $delEtapes->execute(['id_objectif' => $idObjectif]);

            $delObj = $this->db->prepare('DELETE FROM objectif WHERE id_objectif = :id_objectif');
            $delObj->execute(['id_objectif' => $idObjectif]);

            $ok = $delObj->rowCount() === 1;
            $this->db->commit();
            if (!$ok) {
                $this->lastError = 'Objectif introuvable.';
            }
            return $ok;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ObjectifC::supprimerObjectifAdmin : ' . $e->getMessage());
            $this->lastError = "Impossible de supprimer l'objectif.";
            return false;
        }
    }

    private function recordExists(string $table, string $column, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM `$table` WHERE `$column` = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    private function enrichirAvecEtapes(array $rows): array
    {
        foreach ($rows as &$row) {
            $idObj = (int) $row['id_objectif'];
            $etapes = $this->recupererEtapes($idObj);
            $totalE = count($etapes);
            $valideesE = 0;
            foreach ($etapes as $e) {
                if (!empty($e['est_validee'])) {
                    $valideesE++;
                }
            }
            $row['etapes'] = $etapes;
            $row['total_etapes'] = $totalE;
            $row['etapes_validees'] = $valideesE;
            $row['pourcentage'] = ($totalE > 0)
                ? (int) round(($valideesE / $totalE) * 100)
                : (($row['statut'] === 'atteint') ? 100 : 0);
        }
        unset($row);
        return $rows;
    }
}
