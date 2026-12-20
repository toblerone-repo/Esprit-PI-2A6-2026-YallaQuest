<?php
// Darine : modèle Totem (table `totem`).

class Totem {
    private ?int $id;
    private ?string $nom;
    private ?string $visuel;          // nom du modèle 3D (.glb) dans Views/models/totems/
    private ?string $description;
    private ?int $seuil;              // XP de la compétence nécessaire pour débloquer le totem
    private ?int $idCompetence;       // clé étrangère vers competence
    private ?string $histoire;        // [DARINE · BIBLIOTHÈQUE] récit affiché sur la page du totem (facultatif)

    //Constructor
    public function __construct(?int $id, ?string $nom, ?string $visuel, ?string $description, ?int $seuil, ?int $idCompetence, ?string $histoire = null) {
        $this->id = $id;
        $this->nom = $nom;
        $this->visuel = $visuel;
        $this->description = $description;
        $this->seuil = $seuil;
        $this->idCompetence = $idCompetence;
        $this->histoire = $histoire;
    }

    // Getters and Setters
    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getNom(): ?string {
        return $this->nom;
    }

    public function setNom(?string $nom): void {
        $this->nom = $nom;
    }

    public function getVisuel(): ?string {
        return $this->visuel;
    }

    public function setVisuel(?string $visuel): void {
        $this->visuel = $visuel;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): void {
        $this->description = $description;
    }

    public function getSeuil(): ?int {
        return $this->seuil;
    }

    public function setSeuil(?int $seuil): void {
        $this->seuil = $seuil;
    }

    public function getIdCompetence(): ?int {
        return $this->idCompetence;
    }

    public function setIdCompetence(?int $idCompetence): void {
        $this->idCompetence = $idCompetence;
    }

    public function getHistoire(): ?string {
        return $this->histoire;
    }

    public function setHistoire(?string $histoire): void {
        $this->histoire = $histoire;
    }
}
