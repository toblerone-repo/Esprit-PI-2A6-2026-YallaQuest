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
require_once __DIR__ . '/langue.php';   // Langue du site (français / anglais), choisie dans « Mon profil »
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../Models/utilisateur.php';
// Intégration : fichiers privés de Dorra (voir configPrivee.php) et envoi d'e-mails de Darine (mailer.php).
require_once __DIR__ . '/configPrivee.php';
require_once __DIR__ . '/mailer.php';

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

    public static function requirePendingAuth()
    {
        self::getCsrfToken();

        if (!isset($_SESSION['pending_user_id']) || self::isAuthenticated()) {
            header('Location: ' . self::basePath() . '/index.php?action=login');
            exit;
        }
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

        //Dorra: Clear verification data from any previous login attempt
        unset(
            $_SESSION['pending_user_id'],
            $_SESSION['email_verification'],
            $_SESSION['email_last_send'],
            $_SESSION['email_send_count'],
            $_SESSION['email_message'],
            $_SESSION['totp_setup'],
            $_SESSION['totp_setup_message'],
            $_SESSION['totp_login_attempts'],
            $_SESSION['totp_login_message'],
            $_SESSION['totp_disable_attempts'],
            $_SESSION['totp_security_message'],
            $_SESSION['face_message'],
            $_SESSION['face_security_message']
        );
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

        // Dorra: Authentification en attente de la deuxième vérification

        $_SESSION['pending_user_id']       = $user->getId();
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']);

        return [];
    }
    // Dorra : authentification en attente de la deuxième vérification (réutilisée par OAuthController)
    public function beginPendingAuthentication(Utilisateur $user): void
    {
        unset(
            $_SESSION['pending_user_id'],
            $_SESSION['email_verification'],
            $_SESSION['email_last_send'],
            $_SESSION['email_send_count'],
            $_SESSION['email_message'],
            $_SESSION['totp_setup'],
            $_SESSION['totp_setup_message'],
            $_SESSION['totp_login_attempts'],
            $_SESSION['totp_login_message'],
            $_SESSION['totp_disable_attempts'],
            $_SESSION['totp_security_message'],
            $_SESSION['face_message'],
            $_SESSION['face_security_message']
        );

        session_regenerate_id(true);
        $_SESSION['pending_user_id'] = $user->getId();
        $_SESSION['last_activity'] = time();
        unset($_SESSION['csrf_token']);
    }

    //Dorra: Authentification après reconnaissance faciale, deuxième vérification ou OAuth
    public function completeAuthentication(Utilisateur $user)
    {
        session_regenerate_id(true);
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['username']      = $user->getPrenom() . ' ' . $user->getNom();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['last_activity'] = time();
        $_SESSION['utilisateur'] = ['id' => $user->getId(), 'id_utilisateur' => $user->getId(), 'nom' => $user->getNom(), 'prenom' => $user->getPrenom(), 'mail' => $user->getEmail(), 'role' => $user->getRole()];

        unset(
            $_SESSION['pending_user_id'],
            $_SESSION['csrf_token'],
            $_SESSION['email_verification'],
            $_SESSION['email_last_send'],
            $_SESSION['email_send_count'],
            $_SESSION['email_message'],
            $_SESSION['totp_setup'],
            $_SESSION['totp_setup_message'],
            $_SESSION['totp_login_attempts'],
            $_SESSION['totp_login_message'],
            $_SESSION['totp_disable_attempts'],
            $_SESSION['totp_security_message'],
            $_SESSION['face_message'],
            $_SESSION['face_security_message']
        );
    }

    //Dorra: generate email code 
    private function generateEmailCode()
    {
        $code = random_int(0, 999999);

        return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
    }

    //Dorra: Store the verification data for the pending user
    private function storeEmailCode(string $code)
    {
        $_SESSION['email_verification'] = [
            'user_id' => $_SESSION['pending_user_id'],
            'hash' => password_hash($code, PASSWORD_DEFAULT),
            'created_at' => time(),
            'attempts' => $_SESSION['email_verification']['attempts'] ?? 0
        ];
    }

    //Dorra: Send the verification code through Gmail SMTP

    // Intégration : même envoi que le mot de passe oublié (Controllers/mailer.php) : Gmail avec
    // yallaquest-mail.php, sinon simulation (le message est écrit dans le journal local, rien n'est envoyé).
    private function sendEmailCode(string $email, string $code)
    {
        try {
            Mailer::envoyer($email, 'YallaQuest - Vérification de connexion', 'Votre code de vérification est : ' . $code
                . "\n\nIl est valable 5 minutes. Si vous n'êtes pas à l'origine de cette connexion, changez votre mot de passe.");
            return true;
        } catch (Throwable) {
            error_log('YallaQuest: email verification could not be sent.');

            return false;
        }
    }

    //Dorra: Handle the initial email request and subsequent resend requests
    public function requestEmailCode()
    {
        self::requirePendingAuth();
        $user = $this->findById((int) $_SESSION['pending_user_id']);

        if (!$user || $user->getStatut() === 'bloque') {
            return 'Ce compte est indisponible.';
        }

        if (($_SESSION['email_verification']['attempts'] ?? 0) >= 5) {
            return 'Trop de tentatives. Recommencez la connexion.';
        }

        if (time() - ($_SESSION['email_last_send'] ?? 0) < 60) {
            return 'Veuillez patienter avant de demander un nouveau code.';
        }

        if (($_SESSION['email_send_count'] ?? 0) >= 5) {
            return 'Limite de renvoi atteinte. Recommencez la connexion.';
        }

        $_SESSION['email_send_count'] = ($_SESSION['email_send_count'] ?? 0) + 1;

        $_SESSION['email_last_send'] = time();

        $code = $this->generateEmailCode();

        if (!$this->sendEmailCode($user->getEmail(), $code)) {
            return "Impossible d'envoyer le code. Réessayez plus tard.";
        }

        $this->storeEmailCode($code);

        return 'Un code de vérification a été envoyé à votre adresse e-mail.';
    }

    //Dorra:Complete authentication after successful email verification

    public function verifyEmailAuthentication(array $post)
    {
        self::requirePendingAuth();

        $error = $this->verifyEmailCode($post);
        if ($error !== null) {
            return $error;
        }

        $user = $this->findById((int) $_SESSION['pending_user_id']);

        if (!$user || $user->getStatut() === 'bloque') {
            return 'Ce compte est indisponible.';
        }

        $this->completeAuthentication($user);

        return null;
    }


    //Dorra: Retrieve and validate the six submitted digits
    private function getSubmittedEmailCode(array $post)
    {
        $digits = $post['code'] ?? [];

        if (!is_array($digits) || count($digits) !== 6) {
            return null;
        }

        foreach ($digits as $digit) {
            if (!is_string($digit) || strlen($digit) !== 1 || !ctype_digit($digit)) {
                return null;
            }
        }

        return implode('', $digits);
    }

    //Dorra: Compare the submitted email code with the stored verification data
    private function verifyEmailCode(array $post)
    {
        if (!isset($_SESSION['pending_user_id']) || self::isAuthenticated()) {
            return 'Authentification invalide.';
        }

        $verification = $_SESSION['email_verification'] ?? null;

        if ($verification === null) {
            return 'Aucun code de vérification disponible.';
        }

        if ($verification['user_id'] !== $_SESSION['pending_user_id']) {
            return 'Code de vérification invalide.';
        }

        if ($verification['attempts'] >= 5) {
            return 'Trop de tentatives. Recommencez la connexion.';
        }

        if (time() - $verification['created_at'] >= 300) {
            return 'Le code a expiré. Demandez un nouveau code.';
        }

        $code = $this->getSubmittedEmailCode($post);

        if ($code === null || !password_verify($code, $verification['hash'])) {
            $_SESSION['email_verification']['attempts']++;
            return 'Code de vérification incorrect.';
        }

        unset($_SESSION['email_verification']);

        return null;
    }


    // ==============================================================
    // MICROSOFT AUTHENTICATOR CONFIGURATION
    // ==============================================================

    // Dorra: Récupérer la clé de chiffrement privée
    private function getTotpEncryptionKey(): string
    {
        if (
            !extension_loaded('sodium') ||
<<<<<<< HEAD
            !is_readable('C:/xampp/yallaquest-totp.php')
=======
            ConfigPrivee::chemin('yallaquest-totp.php') === null
>>>>>>> origin/main
        ) {
            throw new \RuntimeException('TOTP configuration unavailable.');
        }

<<<<<<< HEAD
        $key = require 'C:/xampp/yallaquest-totp.php';
=======
        $key = ConfigPrivee::lire('yallaquest-totp.php');
>>>>>>> origin/main

        if (!is_string($key) || !preg_match('/^[a-fA-F0-9]{64}$/D', $key)) {
            throw new \RuntimeException('Invalid TOTP encryption key.');
        }

        return hex2bin($key);
    }


    // Dorra: Chiffrer le secret TOTP avant de l’enregistrer dans MySQL
    private function encryptTotpSecret(string $secret): string
    {
        $key = $this->getTotpEncryptionKey();

        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        $encrypted = sodium_crypto_secretbox($secret, $nonce, $key);

        return base64_encode($nonce . $encrypted);
    }


<<<<<<< HEAD
=======
    // Intégration : bibliothèques Composer (otphp, php-qrcode). Sans « composer install », une exception
    // (attrapée par l'appelant) au lieu d'une erreur fatale.
    private static function chargerDependances(): void
    {
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_readable($autoload)) {
            throw new \RuntimeException('Composer dependencies missing.');
        }
        require_once $autoload;
    }

>>>>>>> origin/main
    // Dorra: Vérifier si Microsoft Authenticator est configuré pour l’utilisateur
    public function isAuthenticatorEnabled(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM utilisateur
             WHERE id_utilisateur = :id
             AND totp_secret IS NOT NULL'
        );

        $stmt->execute(['id' => $userId]);

        return $stmt->fetchColumn() !== false;
    }


    // Dorra: Préparer le secret et le code QR pour la page de configuration
    public function prepareAuthenticatorSetup(): array
    {
        self::requireAuth();

        $userId = (int) $_SESSION['user_id'];

        if ($this->isAuthenticatorEnabled($userId)) {

            unset($_SESSION['totp_setup']);

            return [
                'enabled' => true,
                'qr' => null,
                'error' => null
            ];
        }

        try {
            self::chargerDependances();

            $this->getTotpEncryptionKey();

            $user = $this->findById($userId);

            if (!$user || $user->getStatut() === 'bloque') {
                throw new \RuntimeException('Account unavailable.');
            }

            $setup = $_SESSION['totp_setup'] ?? [];

            if (($setup['user_id'] ?? null) !== $userId) {
                $setup = [];
            }

            if (($setup['attempts'] ?? 0) >= 5) {
                return [
                    'enabled' => false,
                    'qr' => null,
                    'error' => 'Trop de tentatives. Reconnectez-vous.'
                ];
            }

            if (
                !isset($setup['secret']) ||
                time() - $setup['created_at'] >= 600
            ) {

                $totp = \OTPHP\TOTP::generate();

                $_SESSION['totp_setup'] = [
                    'user_id' => $userId,
                    'secret' => $totp->getSecret(),
                    'created_at' => time(),
                    'attempts' => $setup['attempts'] ?? 0
                ];
            }

            $totp = \OTPHP\TOTP::createFromSecret(
                $_SESSION['totp_setup']['secret']
            );

            $totp = $totp->withLabel($user->getEmail());

            $totp = $totp->withIssuer('YallaQuest');

            $uri = $totp->getProvisioningUri();

            $qrCode = (new \chillerlan\QRCode\QRCode())->render($uri);

            return [
                'enabled' => false,
                'qr' => $qrCode,
                'error' => null
            ];
        } catch (\Throwable) {

            error_log('YallaQuest: Authenticator setup failed.');

            return [
                'enabled' => false,
                'qr' => null,
                'error' => 'Configuration indisponible.'
            ];
        }
    }


    // Dorra: Vérifier le premier code Authenticator et activer la configuration
    public function confirmAuthenticatorSetup(array $post): ?string
    {
        self::requireAuth();

        $userId = (int) $_SESSION['user_id'];

        $setup = $_SESSION['totp_setup'] ?? null;

        if (!$setup || $setup['user_id'] !== $userId) {
            return 'Configuration invalide.';
        }

        if ($setup['attempts'] >= 5) {
            return 'Trop de tentatives. Reconnectez-vous.';
        }

        if (time() - $setup['created_at'] >= 600) {
            return 'Configuration expirée. Scannez le nouveau QR code.';
        }

        $user = $this->findById($userId);

        if (!$user || $user->getStatut() === 'bloque') {
            return 'Ce compte est indisponible.';
        }

        $_SESSION['totp_setup']['attempts']++;

        $code = $this->getSubmittedEmailCode($post);

        if ($code === null) {
            return 'Code de vérification invalide.';
        }

        try {
            self::chargerDependances();

            $totp = \OTPHP\TOTP::createFromSecret($setup['secret']);

            $currentStep = intdiv(time(), 30);

            if (!$totp->verify($code, $currentStep * 30)) {
                return 'Code incorrect ou expiré.';
            }

            $encryptedSecret = $this->encryptTotpSecret($setup['secret']);

            $stmt = $this->db->prepare(
                "UPDATE utilisateur
                 SET totp_secret = :secret,
                     totp_last_step = :step
                 WHERE id_utilisateur = :id
                 AND totp_secret IS NULL
                 AND (statut IS NULL OR statut <> 'bloque')"
            );

            $stmt->execute([
                'secret' => $encryptedSecret,
                'step' => $currentStep,
                'id' => $userId
            ]);

            if ($stmt->rowCount() !== 1) {
                return 'Impossible de terminer la configuration.';
            }

            unset($_SESSION['totp_setup']);

            return null;
        } catch (\Throwable) {

            error_log('YallaQuest: Authenticator activation failed.');

            return 'Impossible de terminer la configuration.';
        }
    }


    // Microsoft Authenticator login and deactivation

    // Dorra: Déchiffrer le secret TOTP enregistré
    private function decryptTotpSecret(string $stored): string
    {
        $data = base64_decode($stored, true);
        $nonceLength = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

        if ($data === false || strlen($data) <= $nonceLength + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            throw new \RuntimeException('Invalid encrypted TOTP secret.');
        }

        $nonce = substr($data, 0, $nonceLength);
        $encrypted = substr($data, $nonceLength);
        $secret = sodium_crypto_secretbox_open(
            $encrypted,
            $nonce,
            $this->getTotpEncryptionKey()
        );

        if ($secret === false || $secret === '') {
            throw new \RuntimeException('Unable to decrypt TOTP secret.');
        }

        return $secret;
    }

    // Dorra: Vérifier le code TOTP et marquer son intervalle comme utilisé de façon atomique
    private function verifyStoredAuthenticatorCode(int $userId, ?string $code, bool $disable = false): ?string
    {
        if ($code === null || !preg_match('/\A[0-9]{6}\z/', $code)) {
            return 'Code de vérification invalide.';
        }

        try {
            self::chargerDependances();

            $stmt = $this->db->prepare(
                "SELECT totp_secret, totp_last_step FROM utilisateur
                 WHERE id_utilisateur = :id
                 AND (statut IS NULL OR statut <> 'bloque')"
            );
            $stmt->execute(['id' => $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || $row['totp_secret'] === null) {
                return 'Microsoft Authenticator est indisponible pour ce compte.';
            }

            $secret = $this->decryptTotpSecret($row['totp_secret']);
            $totp = \OTPHP\TOTP::createFromSecret($secret);
            $currentStep = intdiv(time(), 30);

            if (!$totp->verify($code, $currentStep * 30)) {
                return 'Code incorrect ou expiré.';
            }

            if ($row['totp_last_step'] !== null && $currentStep <= (int) $row['totp_last_step']) {
                return 'Code déjà utilisé. Attendez le prochain code.';
            }

            $update = $disable
                ? 'SET totp_secret = NULL, totp_last_step = NULL'
                : 'SET totp_last_step = :step';

            $stmt = $this->db->prepare(
                "UPDATE utilisateur
                 $update
                 WHERE id_utilisateur = :id
                 AND BINARY totp_secret = BINARY :secret
                 AND (totp_last_step IS NULL OR totp_last_step < :max_step)
                 AND (statut IS NULL OR statut <> 'bloque')"
            );

            $params = [
                'id' => $userId,
                'secret' => $row['totp_secret'],
                'max_step' => $currentStep
            ];
            if (!$disable) {
                $params['step'] = $currentStep;
            }

            $stmt->execute($params);

            if ($stmt->rowCount() !== 1) {
                return 'Code déjà utilisé ou configuration modifiée.';
            }

            return null;
        } catch (\Throwable) {
            error_log('YallaQuest: Authenticator verification failed.');
            return 'Vérification indisponible. Réessayez plus tard.';
        }
    }

    // Dorra: Finaliser la connexion en attente avec un code Authenticator
    public function verifyAuthenticatorAuthentication(array $post): ?string
    {
        self::requirePendingAuth();
        $userId = (int) $_SESSION['pending_user_id'];

        if (($_SESSION['totp_login_attempts'] ?? 0) >= 5) {
            return 'Trop de tentatives. Recommencez la connexion.';
        }

        $_SESSION['totp_login_attempts'] = ($_SESSION['totp_login_attempts'] ?? 0) + 1;
        $code = $this->getSubmittedEmailCode($post);
        $error = $this->verifyStoredAuthenticatorCode($userId, $code);

        if ($error !== null) {
            return $error;
        }

        $user = $this->findById($userId);

        if (!$user || $user->getStatut() === 'bloque') {
            return 'Ce compte est indisponible.';
        }

        $this->completeAuthentication($user);
        return null;
    }

    // Dorra: Désactiver Authenticator après vérification d’un nouveau code
    public function disableAuthenticator(array $post): ?string
    {
        self::requireAuth();
        $userId = (int) $_SESSION['user_id'];

        if (($_SESSION['totp_disable_attempts'] ?? 0) >= 5) {
            return 'Trop de tentatives. Reconnectez-vous.';
        }

        $_SESSION['totp_disable_attempts'] = ($_SESSION['totp_disable_attempts'] ?? 0) + 1;
        $code = $post['totp_code'] ?? null;
        $error = $this->verifyStoredAuthenticatorCode(
            $userId,
            is_string($code) ? $code : null,
            true
        );

        if ($error !== null) {
            return $error;
        }

        unset(
            $_SESSION['totp_setup'],
            $_SESSION['totp_setup_message'],
            $_SESSION['totp_disable_attempts']
        );

        return null;
    }


    // ==============================================================
    // FACIAL RECOGNITION — LUXAND.CLOUD
    // ==============================================================

    // Dorra: Lire la configuration privée et les formats de réponse vérifiés du fournisseur
    private function getFaceConfig(): array
    {
        if (!extension_loaded('curl') || !extension_loaded('fileinfo') ||
            ConfigPrivee::chemin('yallaquest-face.php') === null) {
            throw new \RuntimeException('Face configuration unavailable.');
        }
        $config = ConfigPrivee::lire('yallaquest-face.php');
        if (!is_array($config) || !is_string($config['token'] ?? null) ||
            !preg_match('/\A[A-Za-z0-9_-]{16,256}\z/', $config['token']) ||
            !is_string($config['collection'] ?? null) ||
            $config['collection'] === '' ||
            ($config['contract']['verified'] ?? false) !== true) {
            throw new \RuntimeException('Face API contract unavailable.');
        }
        return $config;
    }

    // Dorra: Lire une valeur de la réponse du fournisseur à partir du chemin configuré
    private function faceResponseValue(array $data, mixed $path): mixed
    {
        if (!is_array($path)) {
            throw new \RuntimeException('Invalid response path.');
        }
        foreach ($path as $key) {
            if ((!is_string($key) && !is_int($key)) ||
                !is_array($data) || !array_key_exists($key, $data)) {
                throw new \RuntimeException('Unexpected face API response.');
            }
            $data = $data[$key];
        }
        return $data;
    }

    // Dorra: Vérifier les valeurs exactes qui indiquent une réussite selon la documentation
    private function faceResponseMatches(array $data, mixed $checks): bool
    {
        if (!is_array($checks) || $checks === []) {
            return false;
        }
        foreach ($checks as $check) {
            if (!is_array($check) || !array_key_exists('value', $check) ||
                $check['value'] === null ||
                $this->faceResponseValue($data, $check['path'] ?? null) !== $check['value']) {
                return false;
            }
        }
        return true;
    }

    // Dorra: Valider la capture JPEG en mémoire
    private function getFacePhoto(array $post): \CURLStringFile
    {
        $image = $post['face_photo'] ?? null;
        $prefix = 'data:image/jpeg;base64,';
        if (!is_string($image) || strlen($image) > 2800000 ||
            !str_starts_with($image, $prefix)) {
            throw new \InvalidArgumentException('Photo invalide.');
        }
        $bytes = base64_decode(substr($image, strlen($prefix)), true);
        if ($bytes === false || strlen($bytes) < 100 || strlen($bytes) > 2000000) {
            throw new \InvalidArgumentException('Photo invalide.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $size = @getimagesizefromstring($bytes);
        if ($mime !== 'image/jpeg' || !$size || $size[2] !== IMAGETYPE_JPEG ||
            $size[0] < 160 || $size[1] < 160 ||
            $size[0] > 1280 || $size[1] > 1280) {
            throw new \InvalidArgumentException('Photo invalide.');
        }
        return new \CURLStringFile($bytes, 'capture.jpg', 'image/jpeg');
    }

    // Dorra: Envoyer une requête HTTPS authentifiée à l’hôte fixe de l’API Luxand
    private function callFaceApi(array $config, string $method, string $path, array $fields = []): array
    {
        $allowed = [
            'POST /photo/detect', 'POST /photo/liveness/v2',
            'POST /v2/person', 'POST /photo/search/v2'
        ];
        if (!in_array($method . ' ' . $path, $allowed, true) &&
            !($method === 'DELETE' && preg_match('/\A\/person\/[A-Fa-f0-9-]{36}\z/', $path))) {
            throw new \RuntimeException('Invalid face API operation.');
        }
        $curl = curl_init('https://api.luxand.cloud' . $path);
        if ($curl === false) {
            throw new \RuntimeException('Face API unavailable.');
        }
        try {
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => ['token: ' . $config['token'], 'Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2
            ]);
            if ($method === 'POST') {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $fields);
            }
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if (!is_string($body) || $status < 200 || $status >= 300 || strlen($body) > 1000000) {
                error_log('YallaQuest face API: HTTP ' . $status);
                throw new \RuntimeException('Face API request failed.');
            }
            $data = $body === '' ? [] : json_decode($body, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                throw new \RuntimeException('Invalid face API response.');
            }
            return ['status' => $status, 'data' => $data];
        } finally {
            unset($curl);
        }
    }

    // Dorra: Exiger un seul visage et un résultat positif au test de présence réelle sur la même image
    private function checkLiveFace(array $config, \CURLStringFile $photo): bool
    {
        $contract = $config['contract'];
        $detected = $this->callFaceApi($config, 'POST', '/photo/detect', ['photo' => $photo]);
        $faces = $this->faceResponseValue($detected['data'], $contract['detect_path'] ?? null);
        if (!is_array($faces) || !array_is_list($faces) || count($faces) !== 1 || !is_array($faces[0])) {
            return false;
        }
        $live = $this->callFaceApi($config, 'POST', '/photo/liveness/v2', ['photo' => $photo]);
        return $this->faceResponseMatches($live['data'], $contract['live_checks'] ?? null);
    }

    // Dorra: Valider l’identifiant de personne fourni par Luxand
    private function validFaceId(mixed $id): bool
    {
        return is_string($id) && preg_match('/\A[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}\z/', $id) === 1;
    }

    // Dorra: Lire la référence faciale enregistrée pour l’utilisateur
    private function getFaceId(int $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT face_id FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $userId]);
        $id = $stmt->fetchColumn();
        return is_string($id) ? $id : null;
    }

    // Dorra: Vérifier si l’utilisateur dispose d’une référence faciale enregistrée
    public function isFaceEnabled(int $userId): bool
    {
        return $this->getFaceId($userId) !== null;
    }

    // Dorra: Limiter les appels à l’API pendant la session du navigateur
    private function allowFaceAttempt(string $operation): bool
    {
        $now = time();
        $state = $_SESSION['face_attempts'][$operation] ?? ['start' => $now, 'last' => 0, 'count' => 0];
        if ($now - $state['start'] >= 300) {
            $state = ['start' => $now, 'last' => 0, 'count' => 0];
        }
        if ($state['count'] >= 5 || $now - $state['last'] < 5) {
            return false;
        }
        $state['last'] = $now;
        $state['count']++;
        $_SESSION['face_attempts'][$operation] = $state;
        return true;
    }

    // Dorra: Supprimer une référence précise chez Luxand et vérifier la confirmation
    private function deleteRemoteFace(array $config, string $faceId): void
    {
        if (!$this->validFaceId($faceId)) {
            throw new \RuntimeException('Invalid face identifier.');
        }
        $result = $this->callFaceApi($config, 'DELETE', '/person/' . rawurlencode($faceId));
        $contract = $config['contract'];
        if ($result['status'] !== ($contract['delete_status'] ?? null) ||
            ($result['status'] === 204 ? $result['data'] !== [] :
                !$this->faceResponseMatches($result['data'], $contract['delete_checks'] ?? null))) {
            throw new \RuntimeException('Face deletion not confirmed.');
        }
    }

    // Dorra: Enregistrer la référence faciale d’un membre authentifié et consentant
    public function configureFace(array $post): ?string
    {
        self::requireAuth();
        $userId = (int) $_SESSION['user_id'];
<<<<<<< HEAD
        if (!in_array($_SESSION['role'] ?? '', ['user', 'admin'], true)) {
=======
        if (!in_array($_SESSION['role'] ?? '', Utilisateur::ROLES, true)) {
>>>>>>> origin/main
            return 'Configuration réservée aux comptes membres et administrateurs.';
        }
        if (($post['consentement_facial'] ?? null) !== '1') {
            return 'Votre consentement est nécessaire.';
        }
        if (!$this->allowFaceAttempt('setup')) {
            return 'Veuillez patienter avant de réessayer.';
        }
        $config = null;
        $newId = null;
        $safeToCleanup = false;
        try {
            if ($this->isFaceEnabled($userId)) {
                return 'La reconnaissance faciale est déjà configurée.';
            }
            $photo = $this->getFacePhoto($post);
            $config = $this->getFaceConfig();
            if (!$this->checkLiveFace($config, $photo)) {
                return 'Présentez un seul visage réel devant la caméra.';
            }
            $response = $this->callFaceApi($config, 'POST', '/v2/person', [
                'name' => 'yq-' . bin2hex(random_bytes(16)),
                'photos' => $photo,
                'store' => '0',
                'unique' => '1',
                'collections' => $config['collection']
            ]);
            $newId = $response['data']['uuid'] ?? null;
            if (!$this->validFaceId($newId)) {
                throw new \RuntimeException('Invalid enrollment response.');
            }
            $exists = $this->db->prepare('SELECT 1 FROM utilisateur WHERE face_id = :face');
            $exists->execute(['face' => $newId]);
            if ($exists->fetchColumn() !== false) {
                return 'Cette référence est déjà associée à un compte.';
            }
            $safeToCleanup = true;
            $stmt = $this->db->prepare("UPDATE utilisateur SET face_id = :face
                WHERE id_utilisateur = :id AND face_id IS NULL
<<<<<<< HEAD
                AND role IN ('user', 'admin') AND (statut IS NULL OR statut <> 'bloque')");
=======
                AND role IN ('user', 'admin', 'super_admin') AND (statut IS NULL OR statut <> 'bloque')");
>>>>>>> origin/main
            $stmt->execute(['face' => $newId, 'id' => $userId]);
            if ($stmt->rowCount() !== 1) {
                throw new \RuntimeException('Enrollment not saved.');
            }
            return null;
        } catch (\InvalidArgumentException) {
            return 'Photo invalide. Reprenez la capture.';
        } catch (\Throwable) {
            if ($safeToCleanup && $config !== null && $this->validFaceId($newId)) {
                try {
                    $exists = $this->db->prepare('SELECT 1 FROM utilisateur WHERE face_id = :face');
                    $exists->execute(['face' => $newId]);
                    if ($exists->fetchColumn() === false) {
                        $this->deleteRemoteFace($config, $newId);
                    }
                } catch (\Throwable) {
                    error_log('YallaQuest: facial enrollment cleanup requires manual reconciliation.');
                }
            }
            error_log('YallaQuest: facial enrollment failed.');
            return 'Configuration faciale indisponible. Réessayez plus tard.';
        }
    }

    // Dorra: Identifier un seul membre inscrit et finaliser sa connexion sans mot de passe
    public function loginWithFace(array $post): ?string
    {
        self::getCsrfToken();
        if (self::isAuthenticated()) {
            return 'Vous êtes déjà connecté.';
        }
        if (!$this->allowFaceAttempt('login')) {
            return 'Veuillez patienter avant de réessayer.';
        }
        if (($post['consentement_facial'] ?? null) !== '1') {
            return 'Votre consentement est nécessaire.';
        }
        try {
            $photo = $this->getFacePhoto($post);
            $config = $this->getFaceConfig();
            if (!$this->checkLiveFace($config, $photo)) {
                return 'Vérification faciale impossible.';
            }
            $result = $this->callFaceApi($config, 'POST', '/photo/search/v2', [
                'photo' => $photo,
                'collections' => $config['collection']
            ]);
            $contract = $config['contract'];
            $matches = $this->faceResponseValue($result['data'], $contract['search_path'] ?? null);
            if (!is_array($matches) || !array_is_list($matches) || count($matches) !== 1 || !is_array($matches[0])) {
                return 'Vérification faciale impossible.';
            }
            $faceId = $this->faceResponseValue($matches[0], $contract['uuid_path'] ?? null);
            $score = $this->faceResponseValue($matches[0], $contract['confidence_path'] ?? null);
            $min = $contract['min_confidence'] ?? null;
            $max = $contract['max_confidence'] ?? null;
            if (!$this->validFaceId($faceId) || !is_numeric($score) ||
                !is_numeric($min) || !is_numeric($max) || !is_finite((float) $score) ||
                !is_finite((float) $min) || !is_finite((float) $max) ||
                (float) $min <= 0 || (float) $min > (float) $max ||
                (float) $score < (float) $min || (float) $score > (float) $max) {
                return 'Vérification faciale impossible.';
            }
            $stmt = $this->db->prepare("SELECT id_utilisateur FROM utilisateur
                WHERE face_id = :face AND role IN ('user', 'admin', 'super_admin')
                AND (statut IS NULL OR statut <> 'bloque') LIMIT 1");
            $stmt->execute(['face' => $faceId]);
            $id = $stmt->fetchColumn();
            $user = $id === false ? null : $this->findById((int) $id);
            if (!$user || $user->getStatut() === 'bloque' ||
                !in_array($user->getRole(), Utilisateur::ROLES, true) ||
                $this->getFaceId((int) $id) !== $faceId) {
                return 'Vérification faciale impossible.';
            }
            $this->completeAuthentication($user);
            return null;
        } catch (\Throwable) {
            error_log('YallaQuest: facial login failed.');
            return 'Vérification faciale impossible. Utilisez la connexion habituelle.';
        }
    }

    // Dorra: Supprimer la référence faciale avant la suppression du compte par un administrateur
    public function unenrollFaceForAccountDeletion(int $userId): void
    {
        self::requireRole('admin');
        $faceId = $this->getFaceId($userId);
        if ($faceId === null) {
            return;
        }

        $this->deleteRemoteFace($this->getFaceConfig(), $faceId);
        $stmt = $this->db->prepare('UPDATE utilisateur SET face_id = NULL
            WHERE id_utilisateur = :id AND face_id = :face');
        $stmt->execute(['id' => $userId, 'face' => $faceId]);
        if ($stmt->rowCount() !== 1) {
            throw new \RuntimeException('Local face deletion not confirmed.');
        }
    }

    // Dorra: Supprimer uniquement la référence faciale de l’utilisateur connecté
    public function disableFace(): ?string
    {
        self::requireAuth();
        if (!$this->allowFaceAttempt('disable')) {
            return 'Veuillez patienter avant de réessayer.';
        }
        $userId = (int) $_SESSION['user_id'];
        try {
            $faceId = $this->getFaceId($userId);
            if ($faceId === null) {
                return 'La reconnaissance faciale est déjà désactivée.';
            }
            $config = $this->getFaceConfig();
            $this->deleteRemoteFace($config, $faceId);
            $stmt = $this->db->prepare('UPDATE utilisateur SET face_id = NULL
                WHERE id_utilisateur = :id AND face_id = :face');
            $stmt->execute(['id' => $userId, 'face' => $faceId]);
            if ($stmt->rowCount() !== 1) {
                throw new \RuntimeException('Local face deletion not confirmed.');
            }
            return null;
        } catch (\Throwable) {
            error_log('YallaQuest: facial deletion failed or requires reconciliation.');
            return 'Suppression non confirmée. Réessayez ou contactez le support.';
        }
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
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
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
    // définie, sinon localhost / 127.0.0.1 / *.localhost seulement.
    private static function urlSite(): string
    {
        $url = getenv('YQ_URL_SITE');
        if (is_string($url) && $url !== '') {
            return rtrim($url, '/');
        }
        $hote = (string) ($_SERVER['HTTP_HOST'] ?? '');
        // Intégration : *.localhost (ex. yallaquest.localhost:8080) désigne toujours la machine locale.
        if (!preg_match('/^(localhost|127\.0\.0\.1|[a-z0-9-]+\.localhost)(:\d{1,5})?$/i', $hote)) {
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
    // Houssem : le super-admin a aussi les droits « admin » (Utilisateur::roleInclut).
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && Utilisateur::roleInclut((string) ($_SESSION['role'] ?? ''), $role);
    }

    // Houssem : vrai pour admin et super-admin (redirections vers le back-office).
    public static function estRoleAdministration(string $role): bool
    {
        return in_array($role, Utilisateur::ROLES_ADMINISTRATION, true);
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
