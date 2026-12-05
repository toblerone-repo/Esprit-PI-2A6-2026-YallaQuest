<?php
// Darine : modèle Rituel (table `rituel`).

class Rituel {
    private ?int $id;
    private ?int $idTotem;          // clé étrangère vers totem (un seul rituel par totem)
    private ?string $type;          // 'webcam' ou 'photo'
    private ?string $consigne;
    private ?string $exercice;      // rituel webcam uniquement
    private ?int $objectif;         // rituel webcam uniquement
    private ?array $criteres;       // rituel photo uniquement

    //Constructor
    public function __construct(?int $id, ?int $idTotem, ?string $type, ?string $consigne,
                                ?string $exercice, ?int $objectif, ?array $criteres) {
        $this->id = $id;
        $this->idTotem = $idTotem;
        $this->type = $type;
        $this->consigne = $consigne;
        $this->exercice = $exercice;
        $this->objectif = $objectif;
        $this->criteres = $criteres;
    }

    // Getters and Setters
    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getIdTotem(): ?int {
        return $this->idTotem;
    }

    public function setIdTotem(?int $idTotem): void {
        $this->idTotem = $idTotem;
    }

    public function getType(): ?string {
        return $this->type;
    }

    public function setType(?string $type): void {
        $this->type = $type;
    }

    public function getConsigne(): ?string {
        return $this->consigne;
    }

    public function setConsigne(?string $consigne): void {
        $this->consigne = $consigne;
    }

    public function getExercice(): ?string {
        return $this->exercice;
    }

    public function setExercice(?string $exercice): void {
        $this->exercice = $exercice;
    }

    public function getObjectif(): ?int {
        return $this->objectif;
    }

    public function setObjectif(?int $objectif): void {
        $this->objectif = $objectif;
    }

    public function getCriteres(): ?array {
        return $this->criteres;
    }

    public function setCriteres(?array $criteres): void {
        $this->criteres = $criteres;
    }
}
