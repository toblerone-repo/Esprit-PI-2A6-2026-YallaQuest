<?php
// Amine : authentification. Houssem : CSRF. Intégration : gardes communes.
declare(strict_types=1);

/*
 * GUIDE D'INTEGRATION - SECURITE (CSRF ET XSS)
 *
 * Ce fichier contient les deux fonctions CSRF communes aux modules du projet.
 * Pour les utiliser dans vos pages, adaptez le chemin du require_once vers
 * Controllers/AuthController.php. Il est inutile de creer un autre controleur
 * de securite ou de modifier la structure MVC pour reprendre cette protection.
 *
 * 1. PREPARER LA SESSION ET LE JETON AVANT TOUT AFFICHAGE
 *    $csrfToken = AuthController::getCsrfToken();
 *    Cette fonction demarre la session si necessaire et genere un jeton aleatoire
 *    avec random_bytes(32), conserve dans $_SESSION['csrf_token']. Elle reutilise
 *    ensuite le meme jeton de session : ne le regenerez pas a chaque formulaire.
 *
 * 2. VERIFIER LE JETON AVANT DE TRAITER UNE ACTION QUI MODIFIE DES DONNEES
 *    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',
 *        ['POST', 'PUT', 'PATCH', 'DELETE'], true)
 *        && !AuthController::verifyCsrfToken(
 *            $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
 *        http_response_code(403);
 *        exit('Jeton de securite invalide. Rechargez la page.');
 *    }
 *    Placez ce controle avant vos INSERT, UPDATE, DELETE ou autres actions.
 *    verifyCsrfToken() attend une session deja ouverte : appelez getCsrfToken()
 *    avant ce controle, ou ouvrez la session dans votre point d'entree.
 *    Elle refuse un jeton absent, vide ou non textuel, puis le compare au jeton
 *    de session avec hash_equals(). Si le controle echoue, arretez le traitement.
 *    Les actions qui changent des donnees doivent passer par une methode protegee,
 *    par exemple un formulaire POST, et ne doivent pas etre declenchees par GET.
 *
 * 3. TRANSMETTRE LE JETON AVEC CHAQUE FORMULAIRE OU REQUETE JAVASCRIPT
 *    Dans chaque formulaire POST, ajoutez ce champ a l'interieur du formulaire :
 *    <input type="hidden" name="csrf_token"
 *           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
 *    FormData(formulaire) inclut ce champ automatiquement. Si vous construisez
 *    vous-meme la requete, envoyez csrf_token avec les donnees du formulaire ou
 *    envoyez le jeton dans l'en-tete X-CSRF-Token. Le navigateur doit aussi
 *    transmettre le cookie de la meme session. Pour PUT, PATCH ou DELETE, utilisez
 *    l'en-tete : PHP ne remplit pas automatiquement $_POST pour ces methodes.
 *
 * 4. PROTEGER LES AFFICHAGES CONTRE XSS DANS VOS VUES
 *    Pour afficher une valeur dans le texte HTML ou un attribut entre guillemets :
 *    htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
 *    Appliquez cela aux noms, messages, titres et autres donnees dynamiques,
 *    meme lorsqu'elles viennent de la base. Faites-le au moment de l'affichage,
 *    sans transformer les valeurs en entites HTML avant de les enregistrer.
 *    Pour inserer une valeur PHP dans du JavaScript, utilisez json_encode()
 *    avec JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT.
 *    Pour afficher du texte avec JavaScript, utilisez textContent.
 *
 * Le CSRF ne verifie pas les droits : chaque action doit aussi verifier
 * l'utilisateur connecte et ses autorisations dans le module concerne.
 * Les en-tetes HTTP de securite sont envoyes par Controllers/securite.php (inclus ici).
 * Les methodes d'authentification de ce controleur restent a integrer dans leur lot.
 */

/* PARTIE 5.1 : connexion, déconnexion et espace utilisateur.
   Toute la logique est ici : requêtes préparées, password_verify, session.
   Le modèle (Models/utilisateur.php) ne fait que porter les données.
   Utilisé par le routeur index.php (actions login, logout, dashboard). */

require_once __DIR__ . '/securite.php';
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../Models/utilisateur.php';

class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = config::getConnexion();
    }

    // Vrai si un utilisateur est connecté dans la session en cours.
    public static function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']);
    }

    // ==============================================================
    // LOGIN
    // ==============================================================
    // Amine : recherche du compte
    private function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => $email]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    // Renvoie la liste des erreurs ; tableau vide = connexion réussie.
    // Amine : connexion et session
    public function login(array $post): array
    {
        $errors = [];
        if (!self::verifyCsrfToken($post['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return ['Jeton de sécurité invalide. Rechargez la page.'];
        }
        if (!is_string($post['email'] ?? null) || !is_string($post['mot_de_passe'] ?? null)) {
            return ['Données de connexion invalides.'];
        }
        $email    = trim((string) ($post['email'] ?? ''));
        $password = (string) ($post['mot_de_passe'] ?? '');

        if ($email === '' || $password === '') {
            $errors[] = 'Saisis ton e-mail et ton mot de passe.';
            return $errors;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = "L'adresse e-mail n'est pas valide.";
            return $errors;
        }

        $user = $this->findByEmail($email);

        // Message volontairement générique : ne jamais révéler si l'e-mail existe
        if (!$user || !password_verify($password, $user->getMp())) {
            $errors[] = 'E-mail ou mot de passe incorrect.';
            return $errors;
        }

        // Compte bloqué (colonne statut) : annoncé seulement après un mot de passe correct
        if ($user->getStatut() === 'bloque') {
            $errors[] = 'Ce compte est bloqué.';
            return $errors;
        }

        // Protection contre la fixation de session
        session_regenerate_id(true);

        $_SESSION['user_id']       = $user->getId();
        $_SESSION['username']      = $user->getPrenom() . ' ' . $user->getNom();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['last_activity'] = time();
        $_SESSION['utilisateur'] = ['id' => $user->getId(), 'id_utilisateur' => $user->getId(), 'nom' => $user->getNom(), 'prenom' => $user->getPrenom(), 'mail' => $user->getEmail(), 'role' => $user->getRole()];
        unset($_SESSION['csrf_token']);

        return [];
    }

    // ==============================================================
    // LOGOUT
    // ==============================================================
    // Amine : déconnexion
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    // ==============================================================
    // MOT DE PASSE OUBLIÉ
    // ==============================================================
    // Darine : lien envoyé par e-mail, valable 30 minutes et une seule fois.
    // Table reinitialisation_mdp (yalla_quest.sql ; mise_a_niveau_base.sql pour une base existante) : seul le SHA-256 du jeton est stocké.
    private const RESET_DUREE_MINUTES = 30;
    private const RESET_MAX_DEMANDES = 3;        // demandes par compte…
    private const RESET_FENETRE_MINUTES = 15;    // …sur cette période (contre l'envoi massif d'e-mails)

    // Renvoie les erreurs de saisie ; tableau vide = afficher le message générique
    // (« si un compte existe… »), que le compte existe ou non.
    public function demanderReinitialisation(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return ['Jeton de sécurité invalide. Rechargez la page.'];
        }
        $email = is_string($post['email'] ?? null) ? trim($post['email']) : '';
        if ($email === '') {
            return ['Saisis ton e-mail.'];
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 254) {
            return ["L'adresse e-mail n'est pas valide."];
        }

        $user = $this->findByEmail($email);
        if (!$user || $user->getStatut() === 'bloque') {
            return [];   // même réponse : on ne révèle pas si l'e-mail a un compte
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reinitialisation_mdp
            WHERE id_utilisateur = :id AND cree_at > NOW() - INTERVAL ' . self::RESET_FENETRE_MINUTES . ' MINUTE');
        $stmt->execute(['id' => $user->getId()]);
        if ((int) $stmt->fetchColumn() >= self::RESET_MAX_DEMANDES) {
            return [];   // trop de demandes récentes : rien n'est envoyé, réponse identique
        }

        $token = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            // Un seul lien valable à la fois : les anciens sont annulés.
            $this->db->prepare('UPDATE reinitialisation_mdp SET utilise_at = NOW()
                WHERE id_utilisateur = :id AND utilise_at IS NULL')->execute(['id' => $user->getId()]);
            $this->db->prepare('INSERT INTO reinitialisation_mdp (id_utilisateur, token_hash, expire_at)
                VALUES (:id, :hash, NOW() + INTERVAL ' . self::RESET_DUREE_MINUTES . ' MINUTE)')
                ->execute(['id' => $user->getId(), 'hash' => hash('sha256', $token)]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $lien = self::urlSite() . '/index.php?action=reset&token=' . $token;
        $corps = 'Bonjour ' . $user->getPrenom() . ",\n\n"
            . "Tu as demandé à réinitialiser ton mot de passe YallaQuest.\n"
            . "Ouvre ce lien pour en choisir un nouveau (valable " . self::RESET_DUREE_MINUTES . " minutes, une seule fois) :\n\n"
            . $lien . "\n\n"
            . "Si tu n'es pas à l'origine de cette demande, ignore cet e-mail : ton mot de passe ne change pas.\n\n"
            . "L’équipe YallaQuest";
        try {
            require_once __DIR__ . '/mailer.php';
            Mailer::envoyer($user->getEmail(), 'Réinitialisation de ton mot de passe YallaQuest', $corps);
        } catch (Throwable $e) {
            error_log('Mot de passe oublié, envoi impossible : ' . $e->getMessage());
        }
        return [];
    }

    // Identifiant du compte si le jeton est valable (non expiré, non utilisé, compte actif), sinon null.
    public function verifierTokenReinitialisation($token, bool $verrouiller = false): ?int
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT r.id_utilisateur FROM reinitialisation_mdp r
            JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
            WHERE r.token_hash = :hash AND r.utilise_at IS NULL AND r.expire_at > NOW() AND u.statut = \'actif\'
            LIMIT 1' . ($verrouiller ? ' FOR UPDATE' : ''));
        $stmt->execute(['hash' => hash('sha256', $token)]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    // Enregistre le nouveau mot de passe. Renvoie les erreurs ; tableau vide = réussite.
    public function reinitialiserMotDePasse(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return ['Jeton de sécurité invalide. Rechargez la page.'];
        }
        $token = $post['token'] ?? null;
        $mdp = $post['mot_de_passe'] ?? null;
        $confirmation = $post['confirmer_mot_de_passe'] ?? null;
        if (!is_string($mdp) || !is_string($confirmation)) {
            return ['Données invalides.'];
        }
        // Même règle que l'inscription côté navigateur (Views/js/regex.js, motDePasse).
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,64}$/u', $mdp)) {
            return ['Le mot de passe doit contenir 8 caractères au moins, dont une lettre et un chiffre.'];
        }
        if ($mdp !== $confirmation) {
            return ['Les mots de passe ne correspondent pas.'];
        }

        $this->db->beginTransaction();
        try {
            $id = $this->verifierTokenReinitialisation($token, true);   // verrou : un lien ne sert qu'une fois
            if ($id === null) {
                $this->db->rollBack();
                return ["Ce lien n'est plus valable. Fais une nouvelle demande."];
            }
            $this->db->prepare('UPDATE utilisateur SET mot_de_passe_hash = :mp WHERE id_utilisateur = :id')
                ->execute(['mp' => password_hash($mdp, PASSWORD_DEFAULT), 'id' => $id]);
            $this->db->prepare('UPDATE reinitialisation_mdp SET utilise_at = NOW()
                WHERE id_utilisateur = :id AND utilise_at IS NULL')->execute(['id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return [];
    }

    // Adresse du site pour les liens envoyés par e-mail. On ne fait pas confiance à l'en-tête Host
    // (un attaquant pourrait faire pointer le lien vers son propre site) : YQ_URL_SITE si elle est
    // définie, sinon localhost / 127.0.0.1 seulement.
    private static function urlSite(): string
    {
        $url = getenv('YQ_URL_SITE');
        if (is_string($url) && $url !== '') {
            return rtrim($url, '/');
        }
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d{1,5})?$/', $hote)) {
            $hote = 'localhost';
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . $hote . self::basePath();
    }

    // ==============================================================
    // USER SPACE (frontoffice)
    // ==============================================================
    // Amine : récupération du compte
    public function findById(int $id): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    // Amine / Intégration : accès authentifié et compte encore actif
    public static function requireAuth(): void
    {
        self::getCsrfToken();
        if (!self::isAuthenticated()) {
            header('Location: ' . self::basePath() . '/index.php?action=login');
            exit;
        }
        $auth = new self();
        $user = $auth->findById((int) $_SESSION['user_id']);
        if (!$user || $user->getStatut() === 'bloque') {
            $auth->logout();
            header('Location: ' . self::basePath() . '/index.php?action=login');
            exit;
        }
        $_SESSION['role'] = $user->getRole();
        $_SESSION['utilisateur']['id'] = $user->getId();
        $_SESSION['utilisateur']['role'] = $user->getRole();
        $_SESSION['utilisateur']['id_utilisateur'] = $user->getId();
    }
    // Houssem : génération du token CSRF
    public static function getCsrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            require_once __DIR__ . '/../session.php';
        }
        if (!is_string($_SESSION['csrf_token'] ?? null) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    // Houssem : comparaison sécurisée du token
    public static function verifyCsrfToken($token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && $token !== '' && is_string($expected) && $expected !== ''
            && hash_equals($expected, $token);
    }
    // Chemin du routeur, pour conserver les liens quand une vue est ouverte directement.
    // Intégration : chemin des vues vers le routeur
    public static function basePath(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $views = strpos($script, '/Views/');
        return rtrim($views === false ? dirname($script) : substr($script, 0, $views), '/.');
    }

    // Intégration : rôle de la session
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? '') === $role;
    }

    // Intégration : protection des pages back-office
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (!self::hasRole($role)) {
            http_response_code(403);
            exit('Accès refusé : permissions insuffisantes.');
        }
    }

}
