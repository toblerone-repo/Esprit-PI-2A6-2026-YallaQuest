<?php

class Commentaire
{
    public function __construct(
        private int $id_publication,
        private int $id_utilisateur,
        private string $contenu,
        private ?int $id_commentaire_parent = null
    ) {
    }

    public function getIdPublication(): int
    {
        return $this->id_publication;
    }

    public function getIdUtilisateur(): int
    {
        return $this->id_utilisateur;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function getIdCommentaireParent(): ?int
    {
        return $this->id_commentaire_parent;
    }
}
