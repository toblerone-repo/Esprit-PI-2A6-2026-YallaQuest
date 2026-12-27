<?php
class Utilisateur
{
    // Houssem : rôles. Le super-admin a tous les droits d'un admin, et gère en plus les administrateurs.
    public const ROLES = ['user', 'admin', 'super_admin'];
    public const ROLES_ADMINISTRATION = ['admin', 'super_admin'];
    private const LIBELLES_ROLES = ['user' => 'User', 'admin' => 'Admin', 'super_admin' => 'Super-admin'];

    // Vrai si un compte de rôle $roleDetenu a les droits du rôle $roleRequis.
    public static function roleInclut(string $roleDetenu, string $roleRequis): bool
    {
        if ($roleRequis === 'admin') {
            return in_array($roleDetenu, self::ROLES_ADMINISTRATION, true);
        }
        return $roleDetenu === $roleRequis;
    }

    public static function libelleRole(string $role): string
    {
        return self::LIBELLES_ROLES[$role] ?? 'User';
    }

    private int $id = 0;
    private string $nom = '';
    private string $prenom = '';
    private string $email = '';
    private string $password = '';
    private string $pseudo = '';
    private string $imgProfil = '';
    private string $role = 'user';
    private string $statut = 'actif';
    private int $totalXp = 0;
    private int $niveau = 1;
    private string $derniereProlongationAt = '';
    private int $idTotem = 0;
    private string $dateObtentionTotem = '';

    public function __construct(string $nom = '', string $prenom = '', string $email = '', string $mp = '', string|DateTimeImmutable $imageOuDate = '', string|int|null $imageOuId = null, ?int $id = null)
    {
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->password = $mp;
        if ($imageOuDate instanceof DateTimeImmutable) {
            $this->derniereProlongationAt = $imageOuDate->format('Y-m-d H:i:s');
            $this->imgProfil = (string) ($imageOuId ?? '');
            $this->id = $id ?? 0;
        } else {
            $this->imgProfil = $imageOuDate;
            $this->id = is_numeric($imageOuId) ? (int) $imageOuId : ($id ?? 0);
        }
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    // Houssem : admin ou super-admin.
    public function estAdministrateur(): bool
    {
        return in_array($this->role, self::ROLES_ADMINISTRATION, true);
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function getTotalXp(): int
    {
        return $this->totalXp;
    }

    public function getNiveau(): int
    {
        return $this->niveau;
    }

    /* Niveau calculé à partir de l'XP total (la colonne utilisateur.niveau n'est jamais mise à jour).
       Même règle que les guildes : passer du niveau n au suivant coûte 100 × n^1,5 XP
       (100, 283, 520, 800…), niveau 100 au plus. Utilisé aussi par GuildeMetierC::niveauJoueur(). */
    public static function niveauPourXp(int $xp): int
    {
        for ($n = 1; $n < 100 && $xp >= round(100 * $n ** 1.5); $n++) {
            $xp -= (int) round(100 * $n ** 1.5);
        }
        return $n;
    }

    /* Progression dans le niveau atteint (même règle que niveauPourXp) : XP déjà gagnés dans ce niveau,
       XP que coûte ce niveau, pourcentage et XP restants. Au niveau 100, la barre est pleine. */
    public static function progressionPourXp(int $xp): array
    {
        $xp = max(0, $xp);
        $niveau = 1;
        $reste = $xp;
        while ($niveau < 100 && $reste >= (int) round(100 * $niveau ** 1.5)) {
            $reste -= (int) round(100 * $niveau ** 1.5);
            $niveau++;
        }
        if ($niveau >= 100) {
            return ['niveau' => 100, 'xp_niveau' => 0, 'xp_requis' => 0, 'pourcentage' => 100, 'restant' => 0, 'max' => true];
        }
        $requis = (int) round(100 * $niveau ** 1.5);
        return [
            'niveau' => $niveau,
            'xp_niveau' => $reste,
            'xp_requis' => $requis,
            'pourcentage' => (int) floor($reste * 100 / $requis),
            'restant' => $requis - $reste,
            'max' => false,
        ];
    }

    public function getNiveauSelonXp(): int
    {
        return self::niveauPourXp($this->totalXp);
    }

    public function getDerniereProlongationAt(): string
    {
        return $this->derniereProlongationAt;
    }

    public function getIdTotem(): int
    {
        return $this->idTotem;
    }

    public function getDateObtentionTotem(): string
    {
        return $this->dateObtentionTotem;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function setPrenom(string $prenom): void
    {
        $this->prenom = $prenom;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function setTotalXp(int $totalXp): void
    {
        $this->totalXp = $totalXp;
    }

    public function setNiveau(int $niveau): void
    {
        $this->niveau = $niveau;
    }

    public function setDerniereProlongationAt(string|DateTimeImmutable $derniereProlongationAt): void
    {
        $this->derniereProlongationAt = $derniereProlongationAt instanceof DateTimeImmutable ? $derniereProlongationAt->format('Y-m-d H:i:s') : $derniereProlongationAt;
    }

    public function setIdTotem(int $idTotem): void
    {
        $this->idTotem = $idTotem;
    }

    public function setDateObtentionTotem(string|DateTimeImmutable $dateObtentionTotem): void
    {
        $this->dateObtentionTotem = $dateObtentionTotem instanceof DateTimeImmutable ? $dateObtentionTotem->format('Y-m-d') : $dateObtentionTotem;
    }

    public static function fromArray(array $row): self
    {
        $utilisateur = new self();
        $utilisateur->setId((int) ($row['id_utilisateur'] ?? 0));
        $utilisateur->setNom((string) ($row['nom'] ?? ''));
        $utilisateur->setPrenom((string) ($row['prenom'] ?? ''));
        $utilisateur->setEmail((string) ($row['mail'] ?? ''));
        $utilisateur->setPassword((string) ($row['mot_de_passe_hash'] ?? ''));
        $utilisateur->setRole((string) ($row['role'] ?? 'user'));
        $utilisateur->setStatut((string) ($row['statut'] ?? 'actif'));
        $utilisateur->setTotalXp((int) ($row['total_xp'] ?? 0));
        $utilisateur->setNiveau((int) ($row['niveau'] ?? 1));
        $utilisateur->setDerniereProlongationAt((string) ($row['derniere_prolongation_at'] ?? ''));
        $utilisateur->setIdTotem((int) ($row['id_totem'] ?? 0));
        $utilisateur->setDateObtentionTotem((string) ($row['date_obtention_totem'] ?? ''));
        $utilisateur->setImgProfil((string) ($row['img_profil'] ?? ''));
        $utilisateur->setPseudo((string) ($row['pseudo'] ?? ''));
        return $utilisateur;
    }
    public function getMp(): string { return $this->getPassword(); }
    public function setMp(string $mp): void { $this->setPassword($mp); }
    public function getXp(): int { return $this->getTotalXp(); }
    public function setXp(int $xp): void { $this->setTotalXp($xp); }
    public function getImgProfil(): string { return $this->imgProfil; }
    public function setImgProfil(string $imgProfil): void { $this->imgProfil = $imgProfil; }

    public function getPseudo(): string { return $this->pseudo; }
    public function setPseudo(string $pseudo): void { $this->pseudo = $pseudo; }
}

