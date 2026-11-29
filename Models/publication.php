<?php

class Publication
{
    private ?int $id_publication = null;
    private string $type;
    private string $titre;
    private string $contenu;
    private string $statut;
    private ?string $sources = null;
    private int $id_utilisateur;

    public function getIdPublication(): ?int
    {
        return $this->id_publication;
    }

    public function setIdPublication(?int $idPublication): void
    {
        $this->id_publication = $idPublication;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): void
    {
        $this->titre = $titre;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): void
    {
        $this->contenu = $contenu;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function getSources(): ?string
    {
        return $this->sources;
    }

    public function setSources(?string $sources): void
    {
        $this->sources = $sources;
    }

    public function getIdUtilisateur(): int
    {
        return $this->id_utilisateur;
    }

    public function setIdUtilisateur(int $idUtilisateur): void
    {
        $this->id_utilisateur = $idUtilisateur;
    }
}
