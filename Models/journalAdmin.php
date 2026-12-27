<?php
// Gestion des administrateurs : une action faite depuis le back-office (table journal_admin).
// Les requêtes sont dans Controllers/utilisateurC.php (journaliser, journalAdmin).
class JournalAdmin
{
    // Action => verbe affiché dans la fiche : « a bloqué Karim Trabelsi ».
    public const ACTIONS = [
        'creation'              => 'a créé le compte de',
        'promotion_admin'       => 'a promu administrateur',
        'promotion_super_admin' => 'a promu super-administrateur',
        'retrogradation'        => 'a rétrogradé en utilisateur',
        'blocage'               => 'a bloqué',
        'deblocage'             => 'a débloqué',
        'suppression'           => 'a supprimé le compte de',
    ];
    // Actions négatives : affichées en rouge, comme les boutons.
    public const NEGATIVES = ['retrogradation', 'blocage', 'suppression'];

    private int $idAdmin;
    private ?int $idCible;
    private string $nomCible;
    private string $action;
    private string $dateAction;

    public function __construct(int $idAdmin, ?int $idCible, string $nomCible, string $action, string $dateAction = '')
    {
        $this->idAdmin = $idAdmin;
        $this->idCible = $idCible;
        $this->nomCible = $nomCible;
        $this->action = $action;
        $this->dateAction = $dateAction;
    }

    public static function fromArray(array $row): self
    {
        return new self((int) ($row['id_admin'] ?? 0), isset($row['id_cible']) ? (int) $row['id_cible'] : null,
            (string) ($row['nom_cible'] ?? ''), (string) ($row['action'] ?? ''), (string) ($row['date_action'] ?? ''));
    }

    public function getIdAdmin(): int { return $this->idAdmin; }
    public function getIdCible(): ?int { return $this->idCible; }
    public function getNomCible(): string { return $this->nomCible; }
    public function getAction(): string { return $this->action; }
    public function getDateAction(): string { return $this->dateAction; }

    public function getLibelle(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public function estNegative(): bool
    {
        return in_array($this->action, self::NEGATIVES, true);
    }
}
