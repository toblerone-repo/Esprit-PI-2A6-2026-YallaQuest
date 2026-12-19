<?php
// Guildes : modèle d’une candidature (table guilde_candidature). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeCandidature
{
    private int $idGuilde;
    private int $idUtilisateur;
    private string $motif;
    private array $reponses;
    private string $statut;
    private ?int $id;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        int $idGuilde,
        int $idUtilisateur,
        string $motif = '',
        array $reponses = [],
        string $statut = 'en_attente',
        ?int $id = null
    ) {
        $this->setIdGuilde($idGuilde);
        $this->setIdUtilisateur($idUtilisateur);
        $this->setMotif($motif);
        $this->setReponses($reponses);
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

    public function getIdUtilisateur(): int
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function setMotif(string $motif): void
    {
        if (mb_strlen($motif) > 255) {
            throw new InvalidArgumentException('Le motif est trop long.');
        }
        $this->motif = $motif;
    }

    public function getReponses(): array
    {
        return $this->reponses;
    }

    public function setReponses(array $reponses): void
    {
        $this->reponses = $reponses;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        if (!in_array($statut, ['en_attente', 'acceptee', 'refusee', 'annulee'], true)) {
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
