<?php
// Guildes : modèle d’un vote (table voter). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeVote
{
    private int $idUtilisateur;
    private int $idProposition;
    private string $dateVote;
    private string $reponse;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        int $idUtilisateur,
        int $idProposition,
        string $dateVote,
        string $reponse
    ) {
        $this->setIdUtilisateur($idUtilisateur);
        $this->setIdProposition($idProposition);
        $this->setDateVote($dateVote);
        $this->setReponse($reponse);
    }

    public function getIdUtilisateur(): int
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getIdProposition(): int
    {
        return $this->idProposition;
    }

    public function setIdProposition(int $idProposition): void
    {
        $this->idProposition = $idProposition;
    }

    public function getDateVote(): string
    {
        return $this->dateVote;
    }

    public function setDateVote(string $dateVote): void
    {
        $this->dateVote = $dateVote;
    }

    public function getReponse(): string
    {
        return $this->reponse;
    }

    public function setReponse(string $reponse): void
    {
        if (!in_array($reponse, ['pour', 'contre'], true)) {
            throw new InvalidArgumentException('Valeur inconnue.');
        }
        $this->reponse = $reponse;
    }
}
