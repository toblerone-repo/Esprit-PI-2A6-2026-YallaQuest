<?php
// Eya : modèle Type d'activité (table type_act).
// Même forme que model/categorie.php du cours (gestion_produit) : attributs privés + getters/setters.
class TypeAct {
    private ?int $id;
    private ?string $nom;
    private ?string $uniteMesure;

    public function __construct(?int $id, ?string $nom, ?string $uniteMesure) {
        $this->id = $id;
        $this->nom = $nom;
        $this->uniteMesure = $uniteMesure;
    }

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

    public function getUniteMesure(): ?string {
        return $this->uniteMesure;
    }

    public function setUniteMesure(?string $uniteMesure): void {
        $this->uniteMesure = $uniteMesure;
    }
}
