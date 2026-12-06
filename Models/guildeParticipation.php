<?php
// Guildes : modèle de la réponse d’un membre à un événement (table guilde_participation). Aucun SQL : les requêtes sont dans les contrôleurs.

class GuildeParticipation
{
    private int $idEvenement;
    private int $idUtilisateur;
    private int $idGuilde;
    private string $reponse;
    private bool $rappelEnvoye;

    // Le constructeur passe par les setters : un objet invalide ne peut pas exister.
    public function __construct(
        int $idEvenement,
        int $idUtilisateur,
        int $idGuilde,
        string $reponse,
        bool $rappelEnvoye = false
    ) {
        $this->setIdEvenement($idEvenement);
        $this->setIdUtilisateur($idUtilisateur);
        $this->setIdGuilde($idGuilde);
        $this->setReponse($reponse);
        $this->setRappelEnvoye($rappelEnvoye);
    }

    public function getIdEvenement(): int
    {
        return $this->idEvenement;
    }

    public function setIdEvenement(int $idEvenement): void
    {
        $this->idEvenement = $idEvenement;
    }

    public function getIdUtilisateur(): int
    {
        return $this->idUtilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->idUtilisateur = $idUtilisateur;
    }

    public function getIdGuilde(): int
    {
        return $this->idGuilde;
    }

    public function setIdGuilde(int $idGuilde): void
    {
        $this->idGuilde = $idGuilde;
    }

    public function getReponse(): string
    {
        return $this->reponse;
    }

    public function setReponse(string $reponse): void
    {
        if (!in_array($reponse, ['oui', 'peut_etre'], true)) {
            throw new InvalidArgumentException('Valeur inconnue.');
        }
        $this->reponse = $reponse;
    }

    public function getRappelEnvoye(): bool
    {
        return $this->rappelEnvoye;
    }

    public function setRappelEnvoye(bool $rappelEnvoye): void
    {
        $this->rappelEnvoye = $rappelEnvoye;
    }
}
