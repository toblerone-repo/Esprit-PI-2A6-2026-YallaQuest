<?php

class Signalement
{
    private ?int $id_signalement = null;
    private string $motif;
    private ?string $commentaire = null;
    private string $date_signalement;
    private string $statut;
    private int $id_utilisateur;
    private int $id_publication;
    private ?int $id_commentaire = null;

    public function getIdSignalement(): ?int
    {
        return $this->id_signalement;
    }

    public function setIdSignalement(?int $idSignalement): void
    {
        $this->id_signalement = $idSignalement;
    }

    public function getMotif(): string
    {
        return $this->motif;
    }

    public function setMotif(string $motif): void
    {
        $this->motif = $motif;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): void
    {
        $this->commentaire = $commentaire;
    }

    public function getDateSignalement(): string
    {
        return $this->date_signalement;
    }

    public function setDateSignalement(string $dateSignalement): void
    {
        $this->date_signalement = $dateSignalement;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getIdUtilisateur(): int
    {
        return $this->id_utilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->id_utilisateur = $idUtilisateur;
    }

    public function getIdPublication(): int
    {
        return $this->id_publication;
    }

    public function setIdPublication(int $idPublication): void
    {
        $this->id_publication = $idPublication;
    }

    public function getIdCommentaire(): ?int
    {
        return $this->id_commentaire;
    }

    public function setIdCommentaire(?int $idCommentaire): void
    {
        $this->id_commentaire = $idCommentaire;
    }
}
