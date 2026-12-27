<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/utilisateur.php';
require_once __DIR__ . '/../Models/journalAdmin.php';   // Houssem : journal des actions d'administration
require_once __DIR__ . '/AuthController.php';           // Dorra : retrait de la référence faciale avant suppression

class UtilisateurC
{
    // Avatars proposés (table images, fichiers dans Views/img/avatars) : nom affiché de chacun.
    public const AVATAR_PAR_DEFAUT = 'renard';
    public const NOMS_AVATARS = [
        'renard' => 'Renard', 'belier' => 'Bélier', 'chat' => 'Chat', 'grenouille' => 'Grenouille',
        'herisson' => 'Hérisson', 'heron' => 'Héron', 'hibou' => 'Hibou', 'lapin' => 'Lapin',
        'ours' => 'Ours', 'souris' => 'Souris',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = config::getConnexion();
    }


    public function listUtilisateurs(): array
    {
        $stmt = $this->db->query('SELECT * FROM utilisateur ORDER BY id_utilisateur ASC');
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => Utilisateur::fromArray($row), $rows);
    }

    public function getUtilisateur(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Utilisateur::fromArray($row) : null;
    }

    public function rechercherParId(int $id): array
    {
        $utilisateur = $this->getUtilisateur($id);

        if ($utilisateur === null) {
            return [];
        }
        return [$utilisateur];
    }

    // $statut facultatif ('actif' ou 'bloque') : compte par exemple les administrateurs bloqués.
    public function countByRole(string $role, string $statut = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE role = :role';
        $params = ['role' => $role];
        if ($statut !== '') {
            $sql .= ' AND statut = :statut';
            $params['statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function countAllUtilisateurs(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
    }


    public static function estSoiMeme(int $id): bool
    {
        return (int) ($_SESSION['user_id'] ?? 0) === $id;
    }

    public function verifierSuppression(int $id): array
    {
        $errors = [];

        if (self::estSoiMeme($id)) {
            $errors[] = "Vous ne pouvez pas supprimer votre propre compte.";
            return $errors;
        }
        $erreurCible = $this->verifierCibleAdministrateur($this->getUtilisateur($id), "supprimer");
        if ($erreurCible !== null) {
            $errors[] = $erreurCible;
        }

        return $errors;
    }

    /* Gestion des administrateurs : règles communes aux actions sur un compte (rôle, blocage, suppression).
       - Un super_admin ne peut être rétrogradé, bloqué ni supprimé par personne depuis l'interface :
         le dernier super_admin actif est donc toujours protégé.
       - Un compte admin ne peut être modifié que par un super_admin (y compris sa promotion en
         super_admin, contrôlée dans verifierChangementRole).
       Le rôle de session est relu dans la base par AuthController::requireRole() au début de chaque page. */
    private function verifierCibleAdministrateur(?Utilisateur $cible, string $verbe): ?string
    {
        if ($cible === null) {
            return "Ce compte n'existe pas.";
        }
        if ($cible->getRole() === 'super_admin') {
            return "Un compte super-administrateur ne peut pas être modifié depuis l'interface.";
        }
        if ($cible->getRole() === 'admin' && !self::hasRole('super_admin')) {
            return "Seul un super-administrateur peut $verbe un compte administrateur.";
        }
        return null;
    }

    public function verifierChangementRole(int $id, string $nouveauRole): array
    {
        if (self::estSoiMeme($id)) {
            return ["Vous ne pouvez pas modifier votre propre rôle."];
        }
        if (!in_array($nouveauRole, Utilisateur::ROLES, true)) {
            return ["Le rôle demandé est invalide."];
        }
        $cible = $this->getUtilisateur($id);
        if ($cible !== null && $cible->getRole() === $nouveauRole) {
            return [$nouveauRole === 'user' ? "Ce compte est déjà un utilisateur." : "Ce compte a déjà ce rôle."];
        }
        // super_admin : seul un super_admin peut le donner, et seulement à un admin actif (jamais à un simple user).
        if ($nouveauRole === 'super_admin') {
            if (!self::hasRole('super_admin')) {
                return ["Seul un super-administrateur peut promouvoir un super-administrateur."];
            }
            if ($cible === null || $cible->getRole() !== 'admin') {
                return ["Seul un administrateur peut être promu super-administrateur."];
            }
            if ($cible->getStatut() !== 'actif') {
                return ["Débloquez ce compte avant de le promouvoir super-administrateur."];
            }
            return [];
        }
        $erreurCible = $this->verifierCibleAdministrateur($cible, "rétrograder");
        return $erreurCible !== null ? [$erreurCible] : [];
    }

    function updateUtilisateur(Utilisateur $utilisateur, int $id, string $ancienMotDePasse): bool
    {
        if ($id < 1 || strlen($utilisateur->getMp()) < 8) {
            return false;
        }

        $db = config::getConnexion();

        try {
            $read = $db->prepare(
                'SELECT mot_de_passe_hash FROM utilisateur WHERE id_utilisateur = :id LIMIT 1'
            );
            $read->bindValue(':id', $id, PDO::PARAM_INT);
            $read->execute();
            $storedHash = $read->fetchColumn();

            if (!is_string($storedHash) || !password_verify($ancienMotDePasse, $storedHash)) {
                return false;
            }

            $passwordHash = password_hash($utilisateur->getMp(), PASSWORD_DEFAULT);

            $query = $db->prepare(
                'UPDATE utilisateur SET
                    nom = :nom,
                    prenom = :prenom,
                    mail = :mail,
                    mot_de_passe_hash = :mp
                 WHERE id_utilisateur = :id AND mot_de_passe_hash = :previous_hash'
            );
            $query->bindValue(':id', $id, PDO::PARAM_INT);
            $query->bindValue(':nom', $utilisateur->getNom(), PDO::PARAM_STR);
            $query->bindValue(':prenom', $utilisateur->getPrenom(), PDO::PARAM_STR);
            $query->bindValue(':mail', $utilisateur->getEmail(), PDO::PARAM_STR);
            $query->bindValue(':mp', $passwordHash, PDO::PARAM_STR);
            $query->bindValue(':previous_hash', $storedHash, PDO::PARAM_STR);
            $query->execute();

            return $query->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Requête SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

   
    
    function login(string $mail, string $mp): ?array
    {
        $db = config::getConnexion();
        $sql = "SELECT id_utilisateur AS id, id_utilisateur, nom, prenom, mail, role, statut, mot_de_passe_hash FROM utilisateur WHERE mail = :mail LIMIT 1";

        try {
            $query = $db->prepare($sql);
            $query->bindValue(':mail', $mail, PDO::PARAM_STR);
            $query->execute();
            $utilisateur = $query->fetch();
        } catch (PDOException $e) {
            error_log('Requête SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }

        if (!$utilisateur || !password_verify($mp, $utilisateur['mot_de_passe_hash'])) {
            return null;
        }

        if (($utilisateur['statut'] ?? '') === 'bloque') { return null; }
        unset($utilisateur['mot_de_passe_hash']);
        return $utilisateur;
    }
    public static function getIdConnecte(): ?int
    {
        if (!empty($_SESSION['user_id'])) {
            return (int) $_SESSION['user_id'];
        }
        return null;
    }
    function deleteUtilisateur($id)
    {
        // Dorra : réservé au back-office, et la référence faciale (Luxand.cloud) est retirée avant le compte.
        AuthController::requireRole('admin');
        if (!empty($this->verifierSuppression((int) $id))) {
            return -2;
        }
        try {
            (new AuthController())->unenrollFaceForAccountDeletion((int) $id);
        } catch (\Throwable) {
            error_log('YallaQuest: account facial cleanup failed or requires reconciliation.');
            return -2;
        }

        try {
            $cible = $this->getUtilisateur((int) $id);   // Houssem : nom gardé pour le journal
            $db = config::getConnexion();
            $query = $db->prepare('DELETE FROM utilisateur WHERE id_utilisateur = :id AND face_id IS NULL');
            $query->execute(['id' => $id]);
            if ($query->rowCount() === 0) {
                $check = $db->prepare('SELECT 1 FROM utilisateur WHERE id_utilisateur = :id AND face_id IS NOT NULL');
                $check->execute(['id' => $id]);
                if ($check->fetchColumn() !== false) {
                    return -2;
                }
            }
            if ($query->rowCount() === 1 && $cible !== null) {
                $this->journaliser(null, $cible, 'suppression');   // compte supprimé : plus d'ID à relier
            }
            return $query->rowCount();
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return -1;
            }
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }

    function listerImagesProfil()
    {
        // Renard (l'avatar par défaut) en premier, puis les autres par ordre alphabétique.
        $sql = "SELECT id_image AS id, chemin FROM images ORDER BY id_image = 'renard' DESC, id_image";
        $db = config::getConnexion();

        try {
            $list = $db->query($sql);
            return $list->fetchAll();
        } catch (PDOException $e) {
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        };
    }
    public function getProfilUtilisateur(int $id): ?array
    {
        $db = config::getConnexion();
        $query = $db->prepare('SELECT u.*, i.chemin FROM utilisateur u
            LEFT JOIN images i ON i.id_image = u.img_profil
            WHERE u.id_utilisateur = :id LIMIT 1');
        $query->bindValue(':id', $id, PDO::PARAM_INT);
        $query->execute();
        $profil = $query->fetch(PDO::FETCH_ASSOC);
        return $profil ?: null;
    }

    public function updateProfilUtilisateur(Utilisateur $utilisateur, int $id, string $ancienMotDePasse = ''): bool
    {
        if ($id < 1 || $id !== self::getIdConnecte()) {
            return false;
        }
        $profil = $this->getProfilUtilisateur($id);
        if (!$profil || password_get_info($utilisateur->getMp())['algo'] === null) {
            return false;
        }
        if ($utilisateur->getMp() !== $profil['mot_de_passe_hash']
            && !password_verify($ancienMotDePasse, $profil['mot_de_passe_hash'])) {
            return false;
        }
        $db = config::getConnexion();
        $sql = 'UPDATE utilisateur SET nom = :nom, prenom = :prenom, mail = :mail,
            mot_de_passe_hash = :mp, img_profil = COALESCE(:img_profil, img_profil)
            WHERE id_utilisateur = :id AND mot_de_passe_hash = :ancien_hash';
        $query = $db->prepare($sql);
        return $query->execute([
            'id' => $id, 'nom' => $utilisateur->getNom(), 'prenom' => $utilisateur->getPrenom(),
            'mail' => $utilisateur->getEmail(), 'mp' => $utilisateur->getMp(),
            'img_profil' => $utilisateur->getImgProfil() !== '' ? $utilisateur->getImgProfil() : null, 'ancien_hash' => $profil['mot_de_passe_hash'],
        ]);
    }


    public function rechercherUtilisateurs(string $recherche = '', string $role = '', ?int $id = null, string $statut = '', array $rolesInclus = []): array
    {
        if (!in_array($role, array_merge([''], Utilisateur::ROLES), true) || ($id !== null && $id < 1)
            || !in_array($statut, ['', 'actif', 'bloque'], true)
            || array_diff($rolesInclus, Utilisateur::ROLES) !== []) {
            return [];
        }

        $sql = 'SELECT * FROM utilisateur WHERE 1 = 1';
        $parametres = [];
        $recherche = trim($recherche);
        if ($recherche !== '') {
            $sql .= " AND (nom LIKE :nom ESCAPE '!' OR prenom LIKE :prenom ESCAPE '!'
                OR mail LIKE :mail ESCAPE '!' OR pseudo LIKE :pseudo ESCAPE '!'
                OR CONCAT(prenom, ' ', nom) LIKE :nom_complet ESCAPE '!'
                OR CONCAT(nom, ' ', prenom) LIKE :nom_inverse ESCAPE '!')";
            $motif = '%' . strtr($recherche, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            foreach ([':nom', ':prenom', ':mail', ':pseudo', ':nom_complet', ':nom_inverse'] as $parametre) {
                $parametres[$parametre] = $motif;
            }
        }
        if ($role !== '') {
            $sql .= ' AND role = :role';
            $parametres[':role'] = $role;
        }
        if ($rolesInclus !== []) {
            $marqueurs = [];
            foreach (array_values($rolesInclus) as $i => $roleInclus) {
                $marqueurs[] = ':role_inclus' . $i;
                $parametres[':role_inclus' . $i] = $roleInclus;
            }
            $sql .= ' AND role IN (' . implode(', ', $marqueurs) . ')';
        }
        if ($statut !== '') {
            $sql .= ' AND statut = :statut';
            $parametres[':statut'] = $statut;
        }
        if ($id !== null) {
            $sql .= ' AND id_utilisateur = :id';
            $parametres[':id'] = $id;
        }
        $sql .= ' ORDER BY id_utilisateur ASC';

        try {
            $stmt = $this->db->prepare($sql);
            foreach ($parametres as $nom => $valeur) {
                $stmt->bindValue($nom, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Recherche utilisateurs : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }

        return array_map(fn(array $row) => Utilisateur::fromArray($row), $rows);
    }

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['utilisateur']);
    }
    // Houssem : hasRole('admin') est vrai aussi pour un super_admin (voir Utilisateur::roleInclut).
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && Utilisateur::roleInclut((string) ($_SESSION['utilisateur']['role'] ?? ''), $role);
    }
    private function existsByEmailOrUsername(string $email, string $pseudo): bool
    {
        $db = config::getConnexion();
        $sql = "SELECT id_utilisateur FROM utilisateur WHERE mail = :mail OR pseudo = :pseudo LIMIT 1";

        try {
            $query = $db->prepare($sql);
            $query->execute(['mail' => $email, 'pseudo' => $pseudo]);
            return (bool) $query->fetch();
        } catch (PDOException $e) {
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }
    private function insertUser(Utilisateur $utilisateur): bool
    {
        $db = config::getConnexion();
        // Image de profil choisie à l'inscription ; sans choix, une image au hasard parmi celles de la table images.
        $sql = "INSERT INTO utilisateur (nom, prenom, pseudo, mail, mot_de_passe_hash, role, statut, img_profil)
                VALUES (:nom, :prenom, :pseudo, :mail, :mp, 'user', 'actif',
                        COALESCE(:img_profil, (SELECT id_image FROM images ORDER BY RAND() LIMIT 1)))";

        try {
            $query = $db->prepare($sql);
            return $query->execute([
                'nom' => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'pseudo' => $utilisateur->getPseudo(),
                'mail' => $utilisateur->getEmail(),
                'mp' => $utilisateur->getMp(),
                'img_profil' => $utilisateur->getImgProfil() !== '' ? $utilisateur->getImgProfil() : null,
            ]);
        } catch (PDOException $e) {
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
    }
    public function register(array $post): array
    {
        $errors = [];
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { return ['Jeton de sécurité invalide. Rechargez la page.']; }
        foreach (['prenom', 'nom', 'pseudo', 'email', 'mot_de_passe', 'confirmer_mot_de_passe'] as $field) {
            if (!is_string($post[$field] ?? null)) { return ['Tous les champs sont obligatoires.']; }
        }

        $prenom = trim($post['prenom'] ?? '');
        $nom = trim($post['nom'] ?? '');
        $pseudo = trim($post['pseudo'] ?? '');
        $email = trim($post['email'] ?? '');
        $motDePasse = $post['mot_de_passe'] ?? '';
        $confirmation = $post['confirmer_mot_de_passe'] ?? '';

        if ($prenom === '' || $nom === '' || $pseudo === '' || $email === '' || $motDePasse === '') {
            $errors[] = "Tous les champs sont obligatoires.";
        }
        if (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100) {
            $errors[] = "Le nom et le prénom ne doivent pas dépasser 100 caractères.";
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $pseudo)) {
            $errors[] = "Le pseudo doit contenir de 3 à 50 caractères (lettres, chiffres, _ ou -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            $errors[] = "L'adresse e-mail n'est pas valide.";
        }
        if (strlen($motDePasse) < 8 || strpos($motDePasse, chr(0)) !== false) {
            $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
        }
        if ($motDePasse !== $confirmation) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
        // Avatar choisi parmi les avatars proposés (table images) ; Renard si aucun n'est choisi.
        $imgProfil = is_string($post['img_profil'] ?? null) && $post['img_profil'] !== '' ? $post['img_profil'] : self::AVATAR_PAR_DEFAUT;
        if (!in_array($imgProfil, array_map('strval', array_column($this->listerImagesProfil(), 'id')), true)) {
            $errors[] = "Choisissez un avatar dans la liste.";
        }

        if (!empty($errors)) {
            return $errors;
        }

        if ($this->existsByEmailOrUsername($email, $pseudo)) {
            $errors[] = "Cet e-mail ou ce pseudo est déjà utilisé.";
            return $errors;
        }

        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $utilisateur = new Utilisateur($nom, $prenom, $email, $hash, new DateTimeImmutable("now"), "");
        $utilisateur->setPseudo($pseudo);
        $utilisateur->setImgProfil($imgProfil);

        if (!$this->insertUser($utilisateur)) {
            $errors[] = "Une erreur est survenue lors de la création du compte.";
        }

        return $errors;
    }
    public function bloquerUtilisateur(int $id): array
    {
        return $this->changerStatut($id, 'bloque');
    }
    public function debloquerUtilisateur(int $id): array
    {
        return $this->changerStatut($id, 'actif');
    }
    private function findStatutById(int $id): ?string
    {
        $db = config::getConnexion();
        $sql = "SELECT statut FROM utilisateur WHERE id_utilisateur = :id LIMIT 1";

        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            $ligne = $query->fetch();
        } catch (PDOException $e) {
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }

        return $ligne ? $ligne['statut'] : null;
    }
    private function changerStatut(int $id, string $statut): array
    {
        $errors = [];

        if (!self::hasRole('admin')) {
            $errors[] = "Accès refusé : action réservée aux administrateurs.";
            return $errors;
        }

        $statutActuel = $this->findStatutById($id);
        if ($statutActuel === null) {
            $errors[] = "Ce compte n'existe pas.";
            return $errors;
        }

        if ($statut === 'bloque' && (int) ($_SESSION['utilisateur']['id_utilisateur'] ?? 0) === $id) {
            $errors[] = "Vous ne pouvez pas bloquer votre propre compte.";
            return $errors;
        }

        // Houssem : comptes admin réservés au super_admin, super_admin intouchable.
        $erreurCible = $this->verifierCibleAdministrateur($this->getUtilisateur($id), $statut === 'bloque' ? 'bloquer' : 'débloquer');
        if ($erreurCible !== null) {
            $errors[] = $erreurCible;
            return $errors;
        }

        if ($statutActuel === $statut) {
            $errors[] = $statut === 'bloque' ? "Ce compte est déjà bloqué." : "Ce compte est déjà actif.";
            return $errors;
        }

        $db = config::getConnexion();
        $sql = "UPDATE utilisateur SET statut = :statut WHERE id_utilisateur = :id";

        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut, 'id' => $id]);
        } catch (PDOException $e) {
            error_log('SQL utilisateur : ' . $e->getMessage());
            http_response_code(500);
            die('Une erreur est survenue lors du traitement des données.');
        }
        $cible = $this->getUtilisateur($id);
        if ($cible !== null) {
            $this->journaliser($id, $cible, $statut === 'bloque' ? 'blocage' : 'deblocage');
        }

        return $errors;
    }


    public function emailExiste(string $email, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE mail = :mail';
        $params = ['mail' => $email];
        if ($exclureId !== null) {
            $sql .= ' AND id_utilisateur != :id';
            $params['id'] = $exclureId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Pseudo déjà utilisé ?
    public function pseudoExiste(string $pseudo, ?int $exclureId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE pseudo = :pseudo';
        $params = ['pseudo' => $pseudo];
        if ($exclureId !== null) {
            $sql .= ' AND id_utilisateur != :id';
            $params['id'] = $exclureId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function verifierAjout(array $data): array
    {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $pseudo = trim((string) ($data['pseudo'] ?? ''));
        $mail = trim((string) ($data['mail'] ?? $data['email'] ?? ''));
        $password = (string) ($data['mot_de_passe'] ?? $data['password'] ?? '');
        $confirmPassword = isset($data['confirmer_mot_de_passe']) ? (string) $data['confirmer_mot_de_passe'] : null;
        $role = (string) ($data['role'] ?? 'user');
        $statut = (string) ($data['statut'] ?? 'actif');

        if ($nom === '') {
            $errors['nom'] = "Le nom est obligatoire.";
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = "Le nom ne doit pas dépasser 100 caractères.";
        }
        if ($prenom === '') {
            $errors['prenom'] = "Le prénom est obligatoire.";
        } elseif (mb_strlen($prenom) > 100) {
            $errors['prenom'] = "Le prénom ne doit pas dépasser 100 caractères.";
        }
        // Mêmes règles que l'inscription (register)
        if ($pseudo === '') {
            $errors['pseudo'] = "Le pseudo est obligatoire.";
        } elseif (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $pseudo)) {
            $errors['pseudo'] = "Le pseudo doit contenir de 3 à 50 caractères (lettres, chiffres, _ ou -).";
        } elseif ($this->pseudoExiste($pseudo)) {
            $errors['pseudo'] = "Ce pseudo est déjà utilisé par un autre aventurier.";
        }
        if ($mail === '') {
            $errors['mail'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
            $errors['mail'] = "L'adresse e-mail n'est pas valide.";
        } elseif (mb_strlen($mail) > 254) {
            $errors['mail'] = "L'e-mail ne doit pas dépasser 254 caractères.";
        } elseif ($this->emailExiste($mail)) {
            $errors['mail'] = "Cette adresse e-mail est déjà utilisée par un autre aventurier.";
        }
        if ($password === '') {
            $errors['mot_de_passe'] = "Le mot de passe est obligatoire.";
        } elseif (strlen($password) < 8) {
            $errors['mot_de_passe'] = "Le mot de passe doit contenir au moins 8 caractères.";
        }
        if ($confirmPassword !== null && $password !== $confirmPassword) {
            $errors['confirmer_mot_de_passe'] = "Les mots de passe ne correspondent pas.";
        }
        if (!in_array($role, ['user', 'admin'], true)) {
            $errors['role'] = "Le rôle sélectionné est invalide.";
        }
        if (!in_array($statut, ['actif', 'bloque'], true)) {
            $errors['statut'] = "Le statut sélectionné est invalide.";
        }
        $imgProfil = (string) ($data['img_profil'] ?? self::AVATAR_PAR_DEFAUT);
        if (!in_array($imgProfil, array_map('strval', array_column($this->listerImagesProfil(), 'id')), true)) {
            $errors['img_profil'] = "Choisissez un avatar dans la liste.";
        }
        return $errors;
    }

    public function addUtilisateur(Utilisateur $utilisateur): bool
    {
        $img = $utilisateur->getImgProfil();
        if ($img !== '') {
            $check = $this->db->prepare('SELECT 1 FROM images WHERE id_image = :img LIMIT 1');
            $check->execute(['img' => $img]);
            if (!$check->fetchColumn()) {
                $img = '';
            }
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO utilisateur (nom, prenom, pseudo, mail, mot_de_passe_hash, role, statut, total_xp, niveau, img_profil)
                 VALUES (:nom, :prenom, :pseudo, :mail, :mp, :role, :statut, :total_xp, :niveau,
                         COALESCE(:img_profil, (SELECT id_image FROM images ORDER BY RAND() LIMIT 1)))'
            );
            $pseudo = $utilisateur->getPseudo();
            $ok = $stmt->execute([
                'nom' => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'pseudo' => $pseudo !== '' ? $pseudo : null,
                'mail' => $utilisateur->getEmail(),
                'mp' => $utilisateur->getMp(),
                'role' => $utilisateur->getRole() ?: 'user',
                'statut' => $utilisateur->getStatut() ?: 'actif',
                'total_xp' => $utilisateur->getXp(),
                'niveau' => max(1, $utilisateur->getNiveau()),
                'img_profil' => $img !== '' ? $img : null,
            ]);
            if ($ok) {
                $utilisateur->setId((int) $this->db->lastInsertId());
                $this->journaliser($utilisateur->getId(), $utilisateur, 'creation');
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('Ajout utilisateur : ' . $e->getMessage());
            return false;
        }
    }

    public function getUtilisateurParEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => trim($email)]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    /* =====================================================================
       Gestion des administrateurs (Views/back-office/pages/gestion-administrateurs.php)
       Page réservée au super_admin : AuthController::requireRole('super_admin') en haut de page.
       Les actions reprennent changerRole(), bloquerUtilisateur() et debloquerUtilisateur(),
       qui revérifient elles-mêmes les droits (verifierCibleAdministrateur).
       ===================================================================== */
    public function getAdministrateur(int $id): ?Utilisateur
    {
        $cible = $id > 0 ? $this->getUtilisateur($id) : null;
        return $cible !== null && $cible->estAdministrateur() ? $cible : null;
    }

    // Renvoie ['type' => 'succes'|'erreur', 'texte' => message à afficher].
    public function traiterActionAdministrateur(array $post): array
    {
        if (!self::hasRole('super_admin')) {
            return ['type' => 'erreur', 'texte' => "Accès refusé : action réservée au super-administrateur."];
        }
        $action = is_string($post['action'] ?? null) ? $post['action'] : '';

        // Actions par e-mail (formulaire du haut) : promouvoir un user, ou supprimer n'importe quel compte.
        if ($action === 'promouvoir' || $action === 'supprimer_email') {
            $email = is_string($post['email'] ?? null) ? trim($post['email']) : '';
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['type' => 'erreur', 'texte' => "Saisissez une adresse e-mail valide."];
            }
            $cible = $this->getUtilisateurParEmail($email);
            if ($cible === null) {
                return ['type' => 'erreur', 'texte' => "Aucun compte n'utilise cette adresse e-mail."];
            }
            if ($action === 'supprimer_email') {
                return $this->supprimerCompte($cible);
            }
            $errors = $this->verifierChangementRole($cible->getId(), 'admin');
            if ($errors === [] && !$this->changerRole($cible->getId(), 'admin')) {
                $errors = ["Le rôle n'a pas pu être modifié."];
            }
            $nom = $cible->getPrenom() . ' ' . $cible->getNom();
            return $errors === []
                ? ['type' => 'succes', 'texte' => "$nom est maintenant administrateur."]
                : ['type' => 'erreur', 'texte' => $errors[0]];
        }

        // Les autres actions visent un compte déjà administrateur, désigné par son ID.
        $id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $cible = $id !== false ? $this->getAdministrateur($id) : null;
        if ($cible === null) {
            return ['type' => 'erreur', 'texte' => "Ce compte administrateur n'existe pas."];
        }
        $nom = $cible->getPrenom() . ' ' . $cible->getNom();

        if ($action === 'supprimer') {
            return $this->supprimerCompte($cible);
        }
        if ($action === 'promouvoir_super') {
            $errors = $this->verifierChangementRole($cible->getId(), 'super_admin');
            if ($errors === [] && !$this->changerRole($cible->getId(), 'super_admin')) {
                $errors = ["Le rôle n'a pas pu être modifié."];
            }
            $succes = "$nom est maintenant super-administrateur.";
        } elseif ($action === 'retrograder') {
            $errors = $this->verifierChangementRole($cible->getId(), 'user');
            if ($errors === [] && !$this->changerRole($cible->getId(), 'user')) {
                $errors = ["Le rôle n'a pas pu être modifié."];
            }
            $succes = "$nom est redevenu utilisateur. Il perd l'accès au back-office dès sa prochaine page.";
        } elseif ($action === 'bloquer') {
            $errors = $this->bloquerUtilisateur($cible->getId());
            $succes = "Le compte de $nom est bloqué. Sa session est fermée dès sa prochaine page.";
        } elseif ($action === 'debloquer') {
            $errors = $this->debloquerUtilisateur($cible->getId());
            $succes = "Le compte de $nom est débloqué.";
        } else {
            return ['type' => 'erreur', 'texte' => "Action inconnue."];
        }

        return $errors === [] ? ['type' => 'succes', 'texte' => $succes] : ['type' => 'erreur', 'texte' => $errors[0]];
    }

    // Suppression par le super_admin : mêmes règles que la page « Suppression des comptes »
    // (jamais soi-même ni un super_admin ; un compte lié à d'autres données est refusé par la base).
    private function supprimerCompte(Utilisateur $cible): array
    {
        $nom = $cible->getPrenom() . ' ' . $cible->getNom();
        $errors = $this->verifierSuppression($cible->getId());
        if ($errors !== []) {
            return ['type' => 'erreur', 'texte' => $errors[0]];
        }
        $nb = $this->deleteUtilisateur($cible->getId());
        if ($nb === 1) {
            return ['type' => 'succes', 'texte' => "Le compte de $nom a été supprimé."];
        }
        if ($nb === -2) {   // Dorra : référence faciale non retirée chez Luxand.cloud
            return ['type' => 'erreur', 'texte' => "Suppression du compte de $nom non confirmée. Réessayez ou contactez le support."];
        }
        return ['type' => 'erreur', 'texte' => $nb === -1
            ? "Impossible de supprimer le compte de $nom : il est encore lié à d'autres données (quêtes, publications, guilde…). Bloquez-le plutôt."
            : "Ce compte n'existe pas ou a déjà été supprimé."];
    }

    public function changerRole(int $id, string $nouveauRole): bool
    {
        if ($id < 1 || !in_array($nouveauRole, Utilisateur::ROLES, true)
            || !empty($this->verifierChangementRole($id, $nouveauRole))) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('UPDATE utilisateur SET role = :role WHERE id_utilisateur = :id');
            $stmt->execute(['role' => $nouveauRole, 'id' => $id]);
            if ($stmt->rowCount() !== 1) {
                return false;
            }
        } catch (PDOException $e) {
            error_log('Changement de rôle : ' . $e->getMessage());
            return false;
        }
        $cible = $this->getUtilisateur($id);
        if ($cible !== null) {
            $actions = ['admin' => 'promotion_admin', 'super_admin' => 'promotion_super_admin', 'user' => 'retrogradation'];
            $this->journaliser($id, $cible, $actions[$nouveauRole]);
        }
        return true;
    }

    /* =====================================================================
       Journal des actions d'administration (table journal_admin, modèle JournalAdmin).
       Rempli ici, au même endroit que les actions : quelle que soit la page qui les lance
       (liste, changeRole.php, changerStatut.php, suppression, gestion des administrateurs).
       ===================================================================== */
    private function journaliser(?int $idCible, Utilisateur $cible, string $action): void
    {
        $idAdmin = self::getIdConnecte();
        if ($idAdmin === null || !self::hasRole('admin') || !array_key_exists($action, JournalAdmin::ACTIONS)) {
            return;   // action hors back-office (inscription publique...) : rien à journaliser
        }
        try {
            $stmt = $this->db->prepare('INSERT INTO journal_admin (id_admin, id_cible, nom_cible, action) VALUES (:admin, :cible, :nom, :action)');
            $stmt->execute(['admin' => $idAdmin, 'cible' => $idCible, 'nom' => mb_substr(trim($cible->getPrenom() . ' ' . $cible->getNom()), 0, 201), 'action' => $action]);
        } catch (PDOException $e) {
            // Le journal ne doit jamais bloquer l'action elle-même (ex. table pas encore importée).
            error_log('Journal admin : ' . $e->getMessage());
        }
    }

    // Dernières actions d'un administrateur, de la plus récente à la plus ancienne.
    public function journalAdmin(int $idAdmin, int $limite = 15): array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM journal_admin WHERE id_admin = :id ORDER BY date_action DESC, id_journal DESC LIMIT :limite');
            $stmt->bindValue(':id', $idAdmin, PDO::PARAM_INT);
            $stmt->bindValue(':limite', max(1, min(100, $limite)), PDO::PARAM_INT);
            $stmt->execute();
            return array_map(fn(array $row) => JournalAdmin::fromArray($row), $stmt->fetchAll());
        } catch (PDOException $e) {
            error_log('Journal admin : ' . $e->getMessage());
            return [];
        }
    }
}
