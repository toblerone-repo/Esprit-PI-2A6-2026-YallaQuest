<?php
// Eya : modèle Activité d'une quête (table activite_quete).
// Même forme que model/produit.php du cours : attributs privés + getters/setters.
class ActiviteQuete {
    private ?int $id;
    private ?string $nom;
    private ?float $quantite;
    private ?string $description;
    private ?int $idQuete;
    private ?int $idTypeAct;

    public function __construct(?int $id, ?string $nom, ?float $quantite, ?string $description, ?int $idQuete, ?int $idTypeAct) {
        $this->id = $id;
        $this->nom = $nom;
        $this->quantite = $quantite;
        $this->description = $description;
        $this->idQuete = $idQuete;
        $this->idTypeAct = $idTypeAct;
    }

    // Affichage d'une quantité DECIMAL(10,2) sans zéros inutiles : 100.00 -> 100, 2.50 -> 2,5.
    public static function formatQuantite($quantite): string {
        $texte = rtrim(rtrim(number_format((float) $quantite, 2, '.', ''), '0'), '.');
        return str_replace('.', ',', $texte);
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

    public function getQuantite(): ?float {
        return $this->quantite;
    }

    public function setQuantite(?float $quantite): void {
        $this->quantite = $quantite;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): void {
        $this->description = $description;
    }

    public function getIdQuete(): ?int {
        return $this->idQuete;
    }

    public function setIdQuete(?int $idQuete): void {
        $this->idQuete = $idQuete;
    }

    public function getIdTypeAct(): ?int {
        return $this->idTypeAct;
    }

    public function setIdTypeAct(?int $idTypeAct): void {
        $this->idTypeAct = $idTypeAct;
    }
}
