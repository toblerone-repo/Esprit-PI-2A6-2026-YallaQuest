<?php
// Darine : modèle Rituel (table `rituel`) : l'épreuve webcam qui éveille un totem.

class Rituel {
    private ?int $id;
    private ?int $idTotem;          // clé étrangère vers totem (un seul rituel par totem)
    private ?string $consigne;
    private ?string $exercice;      // squats, jumping_jacks ou posture_t (RituelC::EXERCICES)
    private ?int $objectif;         // répétitions ou secondes

    //Constructor
    public function __construct(?int $id, ?int $idTotem, ?string $consigne, ?string $exercice, ?int $objectif) {
        $this->id = $id;
        $this->idTotem = $idTotem;
        $this->consigne = $consigne;
        $this->exercice = $exercice;
        $this->objectif = $objectif;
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
}
