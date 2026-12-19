<?php
// Guildes : modèle d’un membre de guilde (table adherer). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeMembre
{
    private int $idUtilisateur;
    private int $idGuilde;
    private string $dateAdhesion;
    private string $role;
    private ?int $niveauVu;
    private ?string $dateAvertissement;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        int $idUtilisateur,
        int $idGuilde,
        string $dateAdhesion,
        string $role = 'membre',
        ?int $niveauVu = null,
        ?string $dateAvertissement = null
    ) {
        $this->setIdUtilisateur($idUtilisateur);
        $this->setIdGuilde($idGuilde);
        $this->setDateAdhesion($dateAdhesion);
        $this->setRole($role);
        $this->setNiveauVu($niveauVu);
        $this->setDateAvertissement($dateAvertissement);
    }

    public function getIdUtilisateur(): int
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getIdGuilde(): int
    {
        return $this->idGuilde;
    }

    public function setIdGuilde(int $idGuilde): void
    {
        $this->idGuilde = $idGuilde;
    }

    public function getDateAdhesion(): string
    {
        return $this->dateAdhesion;
    }

    public function setDateAdhesion(string $dateAdhesion): void
    {
        $this->dateAdhesion = $dateAdhesion;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        if (!in_array($role, ['chef', 'officier', 'membre'], true)) {
            throw new InvalidArgumentException('Valeur inconnue.');
        }
        $this->role = $role;
    }

    public function getNiveauVu(): ?int
    {
        return $this->niveauVu;
    }

    public function setNiveauVu(?int $niveauVu): void
    {
        $this->niveauVu = $niveauVu;
    }

    public function getDateAvertissement(): ?string
    {
        return $this->dateAvertissement;
    }

    public function setDateAvertissement(?string $dateAvertissement): void
    {
        $this->dateAvertissement = $dateAvertissement;
    }
}
