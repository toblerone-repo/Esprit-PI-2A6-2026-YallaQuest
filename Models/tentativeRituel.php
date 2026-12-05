<?php
// Darine : modèle TentativeRituel (table `tentative_rituel`).

class TentativeRituel {
    private ?int $id;
    private ?int $idUtilisateur;
    private ?int $idRituel;
    private ?string $dateTentative;
    private ?string $statut;
    private ?string $preuve;            // nom du fichier photo (rituel photo)
    private ?int $score;                // 0 à 100
    private ?string $commentaireAdmin;
    private ?array $objetsDetectes;     // objets vus sur la photo (noms COCO-SSD), enregistrés en JSON

    //Constructor
    public function __construct(?int $id, ?int $idUtilisateur, ?int $idRituel, ?string $dateTentative,
                                ?string $statut, ?string $preuve, ?int $score, ?string $commentaireAdmin,
                                ?array $objetsDetectes = null) {
        $this->id = $id;
        $this->idUtilisateur = $idUtilisateur;
        $this->idRituel = $idRituel;
        $this->dateTentative = $dateTentative;
        $this->statut = $statut;
        $this->preuve = $preuve;
        $this->score = $score;
        $this->commentaireAdmin = $commentaireAdmin;
        $this->objetsDetectes = $objetsDetectes;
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

    public function getPreuve(): ?string {
        return $this->preuve;
    }

    public function setPreuve(?string $preuve): void {
        $this->preuve = $preuve;
    }

    public function getScore(): ?int {
        return $this->score;
    }

    public function setScore(?int $score): void {
        $this->score = $score;
    }

    public function getCommentaireAdmin(): ?string {
        return $this->commentaireAdmin;
    }

    public function setCommentaireAdmin(?string $commentaireAdmin): void {
        $this->commentaireAdmin = $commentaireAdmin;
    }

    public function getObjetsDetectes(): ?array {
        return $this->objetsDetectes;
    }

    public function setObjetsDetectes(?array $objetsDetectes): void {
        $this->objetsDetectes = $objetsDetectes;
    }
}
