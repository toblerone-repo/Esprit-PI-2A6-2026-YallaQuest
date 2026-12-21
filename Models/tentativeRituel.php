<?php
// Darine : modèle TentativeRituel (table `tentative_rituel`).
// Un essai d'un membre : réussi ou échoué, avec son score (0 à 100).

class TentativeRituel {
    private ?int $id;
    private ?int $idUtilisateur;
    private ?int $idRituel;
    private ?string $dateTentative;
    private ?string $statut;            // 'reussie' ou 'echouee'
    private ?int $score;                // 0 à 100

    //Constructor
    public function __construct(?int $id, ?int $idUtilisateur, ?int $idRituel, ?string $dateTentative,
                                ?string $statut, ?int $score) {
        $this->id = $id;
        $this->idUtilisateur = $idUtilisateur;
        $this->idRituel = $idRituel;
        $this->dateTentative = $dateTentative;
        $this->statut = $statut;
        $this->score = $score;
    }

    // Getters and Setters
    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getIdUtilisateur(): ?int {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(?int $idUtilisateur): void {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getIdRituel(): ?int {
        return $this->idRituel;
    }

    public function setIdRituel(?int $idRituel): void {
        $this->idRituel = $idRituel;
    }

    public function getDateTentative(): ?string {
        return $this->dateTentative;
    }

    public function setDateTentative(?string $dateTentative): void {
        $this->dateTentative = $dateTentative;
    }

    public function getStatut(): ?string {
        return $this->statut;
    }

    public function setStatut(?string $statut): void {
        $this->statut = $statut;
    }

    public function getScore(): ?int {
        return $this->score;
    }

    public function setScore(?int $score): void {
        $this->score = $score;
    }
}
