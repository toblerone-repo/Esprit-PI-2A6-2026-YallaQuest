<?php
// Eya : modèle Réalisation (table realiser, clé primaire id_utilisateur + id_activite).
// La date de validation n'est pas portée par le modèle : elle est fixée par le serveur (CURDATE()).
class Realisation {
    private int $idUtilisateur;
    private int $idActivite;
    private ?string $ressenti;
    private ?string $notePreuve;

    public function __construct(int $idUtilisateur, int $idActivite, ?string $ressenti, ?string $notePreuve) {
        $this->idUtilisateur = $idUtilisateur;
        $this->idActivite = $idActivite;
        $this->ressenti = $ressenti;
        $this->notePreuve = $notePreuve;
    }

    public function getIdUtilisateur(): int {
        return $this->idUtilisateur;
    }

    public function getIdActivite(): int {
        return $this->idActivite;
    }

    public function getRessenti(): ?string {
        return $this->ressenti;
    }

    public function setRessenti(?string $ressenti): void {
        $this->ressenti = $ressenti;
    }

    public function getNotePreuve(): ?string {
        return $this->notePreuve;
    }

    public function setNotePreuve(?string $notePreuve): void {
        $this->notePreuve = $notePreuve;
    }
}
