<?php
// Guildes : modèle d’une ligne du journal : gain d’XP, message, historique ou e-mail (table guilde_journal). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeJournal
{
    private string $type;
    private ?int $idGuilde;
    private ?int $idUtilisateur;
    private ?string $reference;
    private ?string $titre;
    private ?string $contenu;
    private int $xpBase;
    private int $xp;
    private ?string $statut;
    private ?string $date;
    private ?int $id;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        string $type,
        ?int $idGuilde = null,
        ?int $idUtilisateur = null,
        ?string $reference = null,
        ?string $titre = null,
        ?string $contenu = null,
        int $xpBase = 0,
        int $xp = 0,
        ?string $statut = null,
        ?string $date = null,
        ?int $id = null
    ) {
        $this->setType($type);
        $this->setIdGuilde($idGuilde);
        $this->setIdUtilisateur($idUtilisateur);
        $this->setReference($reference);
        $this->setTitre($titre);
        $this->setContenu($contenu);
        $this->setXpBase($xpBase);
        $this->setXp($xp);
        $this->setStatut($statut);
        $this->setDate($date);
        $this->setId($id);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        if (!in_array($type, ['quete', 'message', 'don', 'evenement', 'victoire', 'historique', 'email'], true)) {
            throw new InvalidArgumentException('Valeur inconnue.');
        }
        $this->type = $type;
    }

    public function getIdGuilde(): ?int
    {
        return $this->idGuilde;
    }

    public function setIdGuilde(?int $idGuilde): void
    {
        $this->idGuilde = $idGuilde;
    }

    public function getIdUtilisateur(): ?int
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(?int $idUtilisateur): void
    {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): void
    {
        $this->reference = $reference;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): void
    {
        if ($titre !== null && mb_strlen($titre) > 200) {
            throw new InvalidArgumentException('Le titre est trop long.');
        }
        $this->titre = $titre;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(?string $contenu): void
    {
        $this->contenu = $contenu;
    }

    public function getXpBase(): int
    {
        return $this->xpBase;
    }

    public function setXpBase(int $xpBase): void
    {
        if ($xpBase < 0) {
            throw new InvalidArgumentException('L’XP ne peut pas être négative.');
        }
        $this->xpBase = $xpBase;
    }

    public function getXp(): int
    {
        return $this->xp;
    }

    public function setXp(int $xp): void
    {
        if ($xp < 0) {
            throw new InvalidArgumentException('L’XP ne peut pas être négative.');
        }
        $this->xp = $xp;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(?string $statut): void
    {
        $this->statut = $statut;
    }

    public function getDate(): ?string
    {
        return $this->date;
    }

    public function setDate(?string $date): void
    {
        $this->date = $date;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }
}
