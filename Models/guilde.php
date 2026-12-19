<?php
// Guildes : modèle d'une guilde (table guilde).

class Guilde
{
    private ?int $id;
    private string $nom;
    private string $description;
    private string $dateCreation;      // AAAA-MM-JJ
    private int $idCreateur;

    // Réglages (colonnes ajoutées par le bloc Guildes de yalla_quest.sql)
    private ?string $langue = null;
    private array $interets = [];
    private bool $surCandidature = false;
    private int $niveauMin = 1;
    private int $ancienneteMin = 0;
    private array $questions = [];
    private bool $inactiviteActive = false;
    private int $joursInactif = 14;
    private int $joursDelai = 7;
    private string $actionInactif = 'retrograder';

    public function __construct(string $nom = '', string $description = '', int $idCreateur = 0, string $dateCreation = '', ?int $id = null)
    {
        $this->id = $id;
        $this->nom = $nom;
        $this->description = $description;
        $this->idCreateur = $idCreateur;
        $this->dateCreation = $dateCreation;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getDateCreation(): string { return $this->dateCreation; }
    public function setDateCreation(string $date): void { $this->dateCreation = $date; }

    public function getIdCreateur(): int { return $this->idCreateur; }
    public function setIdCreateur(int $id): void { $this->idCreateur = $id; }

    public function getLangue(): ?string { return $this->langue; }
    public function setLangue(?string $langue): void { $this->langue = $langue; }

    public function getInterets(): array { return $this->interets; }
    public function setInterets(array $interets): void { $this->interets = $interets; }

    public function getSurCandidature(): bool { return $this->surCandidature; }
    public function setSurCandidature(bool $surCandidature): void { $this->surCandidature = $surCandidature; }

    public function getNiveauMin(): int { return $this->niveauMin; }
    public function setNiveauMin(int $niveauMin): void
    {
        if ($niveauMin < 1 || $niveauMin > 50) {
            throw new InvalidArgumentException('Valeur non autorisée.');
        }
        $this->niveauMin = $niveauMin;
    }

    public function getAncienneteMin(): int { return $this->ancienneteMin; }
    public function setAncienneteMin(int $ancienneteMin): void
    {
        if ($ancienneteMin < 0 || $ancienneteMin > 365) {
            throw new InvalidArgumentException('Valeur non autorisée.');
        }
        $this->ancienneteMin = $ancienneteMin;
    }

    public function getQuestions(): array { return $this->questions; }
    public function setQuestions(array $questions): void { $this->questions = $questions; }

    public function getInactiviteActive(): bool { return $this->inactiviteActive; }
    public function setInactiviteActive(bool $inactiviteActive): void { $this->inactiviteActive = $inactiviteActive; }

    public function getJoursInactif(): int { return $this->joursInactif; }
    public function setJoursInactif(int $joursInactif): void
    {
        if ($joursInactif < 3 || $joursInactif > 365) {
            throw new InvalidArgumentException('Valeur non autorisée.');
        }
        $this->joursInactif = $joursInactif;
    }

    public function getJoursDelai(): int { return $this->joursDelai; }
    public function setJoursDelai(int $joursDelai): void
    {
        if ($joursDelai < 1 || $joursDelai > 90) {
            throw new InvalidArgumentException('Valeur non autorisée.');
        }
        $this->joursDelai = $joursDelai;
    }

    public function getActionInactif(): string { return $this->actionInactif; }
    public function setActionInactif(string $actionInactif): void
    {
        if (!in_array($actionInactif, ['retrograder', 'retirer'], true)) {
            throw new InvalidArgumentException('Valeur non autorisée.');
        }
        $this->actionInactif = $actionInactif;
    }
}
