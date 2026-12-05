<?php
// Module Objectifs : modèle métier Objectif et EtapeObjectif (sans SQL).
declare(strict_types=1);

class EtapeObjectif
{
    private int $idEtapeObjectif = 0;
    private string $titre = '';
    private bool $estValidee = false;
    private ?string $dateValidation = null;
    private int $idObjectif = 0;

    public function getIdEtapeObjectif(): int { return $this->idEtapeObjectif; }
    public function setIdEtapeObjectif(int $id): void { $this->idEtapeObjectif = $id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }

    public function isEstValidee(): bool { return $this->estValidee; }
    public function setEstValidee(bool $estValidee): void { $this->estValidee = $estValidee; }

    public function getDateValidation(): ?string { return $this->dateValidation; }
    public function setDateValidation(?string $dateValidation): void { $this->dateValidation = $dateValidation; }

    public function getIdObjectif(): int { return $this->idObjectif; }
    public function setIdObjectif(int $idObjectif): void { $this->idObjectif = $idObjectif; }

    public static function fromArray(array $row): self
    {
        $etape = new self();
        $etape->setIdEtapeObjectif((int) ($row['id_etape_objectif'] ?? 0));
        $etape->setTitre((string) ($row['titre'] ?? ''));
        $etape->setEstValidee((bool) ($row['est_validee'] ?? false));
        $etape->setDateValidation(isset($row['date_validation']) && $row['date_validation'] !== '' ? (string) $row['date_validation'] : null);
        $etape->setIdObjectif((int) ($row['id_objectif'] ?? 0));
        return $etape;
    }
}

class Objectif
{
    private int $idObjectif = 0;
    private string $titre = '';
    private ?string $note = null;
    private ?string $description = null;
    private string $dateDebut = '';
    private string $dateFin = '';
    private string $statut = 'en_cours';
    private ?string $dateCreation = null;
    private ?int $idUtilisateur = null;
    private int $idCategorie = 0;
    private ?int $idCompetence = null;

    public function getIdObjectif(): int { return $this->idObjectif; }
    public function setIdObjectif(int $idObjectif): void { $this->idObjectif = $idObjectif; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): void { $this->note = $note; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): void { $this->description = $description; }

    public function getDateDebut(): string { return $this->dateDebut; }
    public function setDateDebut(string $dateDebut): void { $this->dateDebut = $dateDebut; }

    public function getDateFin(): string { return $this->dateFin; }
    public function setDateFin(string $dateFin): void { $this->dateFin = $dateFin; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getDateCreation(): ?string { return $this->dateCreation; }
    public function setDateCreation(?string $dateCreation): void { $this->dateCreation = $dateCreation; }

    public function getIdUtilisateur(): ?int { return $this->idUtilisateur; }
    public function setIdUtilisateur(?int $idUtilisateur): void { $this->idUtilisateur = $idUtilisateur; }

    public function getIdCategorie(): int { return $this->idCategorie; }
    public function setIdCategorie(int $idCategorie): void { $this->idCategorie = $idCategorie; }

    public function getIdCompetence(): ?int { return $this->idCompetence; }
    public function setIdCompetence(?int $idCompetence): void { $this->idCompetence = $idCompetence; }

    public static function fromArray(array $row): self
    {
        $obj = new self();
        $obj->setIdObjectif((int) ($row['id_objectif'] ?? 0));
        $obj->setTitre((string) ($row['titre'] ?? ''));
        $obj->setNote(isset($row['note']) ? (string) $row['note'] : null);
        $obj->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $obj->setDateDebut((string) ($row['date_debut'] ?? ''));
        $obj->setDateFin((string) ($row['date_fin'] ?? ''));
        $obj->setStatut((string) ($row['statut'] ?? 'en_cours'));
        $obj->setDateCreation(isset($row['date_creation']) ? (string) $row['date_creation'] : null);
        $obj->setIdUtilisateur(isset($row['id_utilisateur']) && $row['id_utilisateur'] !== null ? (int) $row['id_utilisateur'] : null);
        $obj->setIdCategorie((int) ($row['id_categorie'] ?? 0));
        $obj->setIdCompetence(isset($row['id_competence']) && $row['id_competence'] !== null ? (int) $row['id_competence'] : null);
        return $obj;
    }
}
