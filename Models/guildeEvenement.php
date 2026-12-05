<?php
// Guildes : modèle d’un événement (table guilde_evenement). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeEvenement
{
    private int $idGuilde;
    private string $titre;
    private string $dateDebut;
    private string $dateFin;
    private string $description;
    private ?int $idAdversaire;
    private ?int $idCreateur;
    private string $statut;
    private ?int $id;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        int $idGuilde,
        string $titre,
        string $dateDebut,
        string $dateFin,
        string $description = '',
        ?int $idAdversaire = null,
        ?int $idCreateur = null,
        string $statut = 'propose',
        ?int $id = null
    ) {
        $this->setIdGuilde($idGuilde);
        $this->setTitre($titre);
        $this->setDateDebut($dateDebut);
        $this->setDateFin($dateFin);
        $this->setDescription($description);
        $this->setIdAdversaire($idAdversaire);
        $this->setIdCreateur($idCreateur);
        $this->setStatut($statut);
        $this->setId($id);
    }

    public function getIdGuilde(): int
    {
        return $this->idGuilde;
    }

    public function setIdGuilde(int $idGuilde): void
    {
        $this->idGuilde = $idGuilde;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): void
    {
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
            throw new InvalidArgumentException('Le titre doit contenir de 3 à 150 caractères.');
        }
        $this->titre = $titre;
    }

    public function getDateDebut(): string
    {
        return $this->dateDebut;
    }

    public function setDateDebut(string $dateDebut): void
    {
        $this->dateDebut = $dateDebut;
    }

    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    public function setDateFin(string $dateFin): void
    {
        if ($dateFin <= $this->dateDebut) {
            throw new InvalidArgumentException('La fin doit suivre le début.');
        }
        $this->dateFin = $dateFin;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        if (mb_strlen($description) > 500) {
            throw new InvalidArgumentException('La description est trop longue.');
        }
        $this->description = $description;
    }

    public function getIdAdversaire(): ?int
    {
        return $this->idAdversaire;
    }

    public function setIdAdversaire(?int $idAdversaire): void
    {
        $this->idAdversaire = $idAdversaire;
    }

    public function getIdCreateur(): ?int
    {
        return $this->idCreateur;
    }

    public function setIdCreateur(?int $idCreateur): void
    {
        $this->idCreateur = $idCreateur;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        if (!in_array($statut, ['propose', 'accepte', 'refuse', 'annule', 'termine'], true)) {
            throw new InvalidArgumentException('Valeur inconnue.');
        }
        $this->statut = $statut;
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
