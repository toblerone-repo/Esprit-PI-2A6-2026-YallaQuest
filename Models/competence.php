<?php
// Darine : modèle Compétence (table `competence`).
/* =====================================================================
   [DARINE · MVC COMPÉTENCE] Même forme que Produit / Categorie du cours
   (gestion_produit/model) : attributs privés, constructeur, getters et
   setters. Aucune requête SQL ici : elles sont dans Controllers/competenceC.php.

   Attribut -> colonne : id -> id_competence
   ===================================================================== */
class Competence {
    private ?int $id;
    private ?string $nom;
    private ?string $description;
    private ?string $visuel;          // nom du fichier image dans Views/img/competences/
    private ?float $pourcentage;      // objectif : part de l'XP à viser (0 à 100)

    //Constructor
    public function __construct(?int $id, ?string $nom, ?string $description, ?string $visuel, ?float $pourcentage) {
        $this->id = $id;
        $this->nom = $nom;
        $this->description = $description;
        $this->visuel = $visuel;
        $this->pourcentage = $pourcentage;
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

    public function getDescription(): ?string {
        return $this->description;
    }

    public function setDescription(?string $description): void {
        $this->description = $description;
    }

    public function getVisuel(): ?string {
        return $this->visuel;
    }

    public function setVisuel(?string $visuel): void {
        $this->visuel = $visuel;
    }

    public function getPourcentage(): ?float {
        return $this->pourcentage;
    }

    public function setPourcentage(?float $pourcentage): void {
        $this->pourcentage = $pourcentage;
    }
}
