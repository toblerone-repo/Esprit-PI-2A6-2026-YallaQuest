<?php
declare(strict_types=1);

/*
 * Authentification OAuth 2.0 / OpenID Connect (Google, GitHub, Microsoft).
 *
 * Choix d'implémentation : cURL + OpenSSL natifs PHP (sans dépendance Composer
 * supplémentaire) afin de rester cohérent avec les intégrations existantes du
 * projet (Luxand, Gemini), éviter les conflits de versions et garder un contrôle
 * complet sur PKCE (S256), state, nonce, la validation RS256 des id_token via
 * JWKS et la récupération des e-mails vérifiés GitHub (/user/emails).
 *
 * Création de compte sans mot de passe connu : mot_de_passe_hash reçoit la valeur
 * « oauth:<256 bits aléatoires en hexadécimal> », qui n'est pas un hachage reconnu :
 * password_verify() échoue donc toujours, et possedeMotDePasse() le détecte.
 *
 * Intégration : identifiants lus hors du dépôt (ConfigPrivee : yallaquest-oauth.php dans
 * C:/xampp, ~/.yallaquest ou YQ_CONFIG_DIR), puis oauth.config.php à la racine (ignoré par Git).
 * Un identifiant laissé en gabarit (« VOTRE_CLIENT_ID ») compte comme absent : le bouton reste caché.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/utilisateur.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/configPrivee.php';
require_once __DIR__ . '/utilisateurC.php';

class OAuthController
{
    public const PROVIDERS = ['google', 'github', 'microsoft'];
    private const STATE_TTL_SECONDS = 600;
    private const PENDING_PROFILE_TTL_SECONDS = 600;
    private const JWT_CLOCK_SKEW_SECONDS = 60;
    private const PSEUDO_REGEX = '/^[a-zA-Z0-9_\-]{3,50}$/';

    private PDO $db;
    private AuthController $authController;
    /** @var array<string, string>|null */
    private ?array $fileConfig = null;
    private bool $fileConfigLoaded = false;

    public function __construct(?PDO $db = null, ?AuthController $authController = null)
    {
        $this->db = $db ?? config::getConnexion();
        $this->authController = $authController ?? new AuthController();
    }

    // ------------------------------------------------------------------
    // Configuration
    // ------------------------------------------------------------------

    private function loadFileConfig(): array
    {
        if ($this->fileConfigLoaded) {
            return $this->fileConfig ?? [];
        }
        $this->fileConfigLoaded = true;
        // Intégration : fichier privé (ConfigPrivee) d'abord, puis oauth.config.php à la racine du projet.
        $prive = ConfigPrivee::lire('yallaquest-oauth.php');
        if (is_array($prive)) {
            $this->fileConfig = $prive;
            return $this->fileConfig;
        }
        $path = __DIR__ . '/../oauth.config.php';
        if (is_readable($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $this->fileConfig = $loaded;
            }
        }
        return $this->fileConfig ?? [];
    }

    private function getEnvValue(string $name): string
    {
        $valeur = $this->lireValeur($name);
        // Intégration : un gabarit (majuscules et « _ » seulement, ex. VOTRE_CLIENT_ID,
        // PLACEHOLDER_..., ou <...>) n'est pas un identifiant.
        if (preg_match('/^[A-Z_]+$/', $valeur) === 1
            || stripos($valeur, 'PLACEHOLDER_') === 0
            || preg_match('/^<[^>]+>$/', $valeur) === 1) {
            return '';
        }
        return $valeur;
    }

    private function lireValeur(string $name): string
    {
        $val = getenv($name);
        if (is_string($val) && $val !== '') {
            return trim($val);
        }
        if (isset($_ENV[$name]) && is_string($_ENV[$name]) && $_ENV[$name] !== '') {
            return trim($_ENV[$name]);
        }
        if (isset($_SERVER[$name]) && is_string($_SERVER[$name]) && $_SERVER[$name] !== '') {
            return trim($_SERVER[$name]);
        }
        $fileCfg = $this->loadFileConfig();
        if (isset($fileCfg[$name]) && is_string($fileCfg[$name]) && $fileCfg[$name] !== '') {
            return trim($fileCfg[$name]);
        }
        return '';
    }

    public function isValidProvider(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true);
    }

    public function getBaseUrl(): string
    {
        $baseUrl = rtrim($this->getEnvValue('OAUTH_BASE_URL'), '/');
        if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        return $baseUrl;
    }

    public function getProviderConfig(string $provider): ?array
    {
        if (!$this->isValidProvider($provider)) {
            return null;
        }
        $baseUrl = $this->getBaseUrl();
        if ($baseUrl === '') {
            return null;
        }
        $prefix = 'OAUTH_' . strtoupper($provider) . '_';
        $clientId = $this->getEnvValue($prefix . 'CLIENT_ID');
        $clientSecret = $this->getEnvValue($prefix . 'CLIENT_SECRET');
        if ($clientId === '' || $clientSecret === '') {
            return null;
        }

        // Liste blanche stricte des redirect_uri calculée uniquement côté serveur.
        // Microsoft refuse les paramètres « ? » dans l'URI : son retour passe par oauth-microsoft.php.
        $redirectUri = $provider === 'microsoft'
            ? $baseUrl . '/oauth-microsoft.php'
            : $baseUrl . '/index.php?action=oauth-callback&provider=' . $provider;

        return match ($provider) {
            'google' => [
                'provider' => 'google',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
                'token_url' => 'https://oauth2.googleapis.com/token',
                'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
                'jwks_url' => 'https://www.googleapis.com/oauth2/v3/certs',
                'scope' => 'openid email profile',
                'oidc' => true,
            ],
            'github' => [
                'provider' => 'github',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'auth_url' => 'https://github.com/login/oauth/authorize',
                'token_url' => 'https://github.com/login/oauth/access_token',
                'userinfo_url' => 'https://api.github.com/user',
                'emails_url' => 'https://api.github.com/user/emails',
                'scope' => 'read:user user:email',
                'oidc' => false,
            ],
            'microsoft' => [
                'provider' => 'microsoft',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'authority' => 'https://login.microsoftonline.com/common/v2.0',
                'auth_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize', // Intégration : adresses du document de découverte Microsoft
                'token_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token',
                'userinfo_url' => 'https://graph.microsoft.com/oidc/userinfo',
                'jwks_url' => 'https://login.microsoftonline.com/common/discovery/v2.0/keys',
                'scope' => 'openid email profile',
                'oidc' => true,
            ],
        };
    }

    /** @return string[] */
    public function getConfiguredProviders(): array
    {
        $configured = [];
        foreach (self::PROVIDERS as $provider) {
            if ($this->getProviderConfig($provider) !== null) {
                $configured[] = $provider;
            }
        }
        return $configured;
    }

    public function getAllowedRedirectUri(string $provider): ?string
    {
        $config = $this->getProviderConfig($provider);
        return $config['redirect_uri'] ?? null;
    }

    // ------------------------------------------------------------------
    // Flux OAuth : démarrage & callback
    // ------------------------------------------------------------------

    public function buildAuthorizationUrl(string $provider, string $mode = 'login'): ?string
    {
        $config = $this->getProviderConfig($provider);
        if ($config === null) {
            return null;
        }

        $state = bin2hex(random_bytes(32));
        $codeVerifier = self::base64UrlEncode(random_bytes(48));
        $codeChallenge = self::base64UrlEncode(hash('sha256', $codeVerifier, true));
        $nonce = $config['oidc'] ? bin2hex(random_bytes(32)) : '';

        $_SESSION['oauth_state'] = [
            'provider' => $provider,
            'state' => $state,
            'code_verifier' => $codeVerifier,
            'nonce' => $nonce,
            'redirect_uri' => $config['redirect_uri'],
            'mode' => $mode,
            'user_id' => $mode === 'link' ? (int) ($_SESSION['user_id'] ?? 0) : 0,
            'created_at' => time(),
        ];

        $params = [
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => $config['scope'],
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ];

        if ($config['oidc']) {
            $params['nonce'] = $nonce;
        }
        if ($provider === 'microsoft') {
            $params['response_mode'] = 'query';
        }

        return $config['auth_url'] . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function start(string $provider, string $mode = 'login'): void
    {
        if ($mode === 'link') {
            // Liaison depuis le profil : il faut être connecté, et le retour revient sur le profil.
            if (!AuthController::isAuthenticated()) {
                $this->setFlashError('Connecte-toi pour relier un compte.');
                $this->redirect('index.php?action=login');
            }
        } elseif (AuthController::isAuthenticated()) {
            $this->redirectAuthenticatedUser();
        }
        $url = $this->buildAuthorizationUrl($provider, $mode);
        if ($url === null) {
            $message = isset(self::NOMS_FOURNISSEURS[$provider])
                ? 'La connexion avec ' . self::NOMS_FOURNISSEURS[$provider] . ' n\'est pas encore configurée sur ce site.'
                : 'Ce fournisseur de connexion n\'est pas disponible.';
            if ($mode === 'link') {
                $this->echecLien($message);
            }
            $this->setFlashError($message);
            $this->redirect('index.php?action=login');
        }
        header('Location: ' . $url, true, 302);
        exit;
    }

    public function callback(string $provider, array $query): void
    {
        $savedState = $_SESSION['oauth_state'] ?? null;
        // Usage unique : on invalide immédiatement le state en session.
        unset($_SESSION['oauth_state']);

        // Liaison depuis le profil : traitée à part, la session reste celle de l'utilisateur connecté.
        if (is_array($savedState) && ($savedState['mode'] ?? '') === 'link') {
            $this->callbackLien($provider, $query, $savedState);
        }

        if (AuthController::isAuthenticated()) {
            $this->redirectAuthenticatedUser();
        }

        if (!$this->isValidProvider($provider)) {
            $this->setFlashError('Fournisseur de connexion invalide.');
            $this->redirect('index.php?action=login');
        }

        if (isset($query['error']) && is_string($query['error'])) {
            $msg = $query['error'] === 'access_denied'
                ? 'Connexion annulée auprès du fournisseur.'
                : 'Le fournisseur a refusé la connexion. Réessaie.';
            $this->setFlashError($msg);
            $this->redirect('index.php?action=login');
        }

        $code = is_string($query['code'] ?? null) ? trim($query['code']) : '';
        $state = is_string($query['state'] ?? null) ? trim($query['state']) : '';

        if (!$this->validateState($savedState, $provider, $state) || $code === '') {
            $this->setFlashError('La session de connexion a expiré ou est invalide. Réessaie.');
            $this->redirect('index.php?action=login');
        }

        $config = $this->getProviderConfig($provider);
        if ($config === null || !hash_equals($config['redirect_uri'], (string) ($savedState['redirect_uri'] ?? ''))) {
            $this->setFlashError('Configuration OAuth invalide.');
            $this->redirect('index.php?action=login');
        }

        try {
            $tokens = $this->exchangeCodeForTokens($config, $code, (string) $savedState['code_verifier']);
            $identity = $provider === 'github'
                ? $this->fetchGitHubIdentity($config, $tokens)
                : $this->fetchOidcIdentity($config, $tokens, (string) ($savedState['nonce'] ?? ''));

            $result = $this->resolveIdentity($identity);
        } catch (\Throwable $e) {
            error_log('YallaQuest OAuth (' . $provider . ') : échec de l\'authentification.');
            $this->setFlashError('Impossible de finaliser la connexion avec ' . ucfirst($provider) . '. Réessaie.');
            $this->redirect('index.php?action=login');
        }

        $this->applyResolutionResult($result);
    }

    /**
     * Valide le paramètre state OAuth (présent, même fournisseur, non expiré, égalité constante).
     */
    public function validateState(mixed $savedState, string $provider, string $receivedState): bool
    {
        if (!is_array($savedState) || $receivedState === '') {
            return false;
        }
        $expectedState = $savedState['state'] ?? null;
        $savedProvider = $savedState['provider'] ?? null;
        $createdAt = $savedState['created_at'] ?? null;
        $verifier = $savedState['code_verifier'] ?? null;

        if (!is_string($expectedState) || $expectedState === ''
            || !is_string($savedProvider) || $savedProvider !== $provider
            || !is_int($createdAt) || (time() - $createdAt) > self::STATE_TTL_SECONDS
            || !is_string($verifier) || $verifier === '') {
            return false;
        }

        return hash_equals($expectedState, $receivedState);
    }

    // ------------------------------------------------------------------
    // Échange de code et vérification d'identité
    // ------------------------------------------------------------------

    private function exchangeCodeForTokens(array $config, string $code, string $codeVerifier): array
    {
        $postFields = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $config['redirect_uri'],
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'code_verifier' => $codeVerifier,
        ];

        $headers = ['Accept: application/json'];
        $response = $this->httpRequest('POST', $config['token_url'], $headers, http_build_query($postFields, '', '&', PHP_QUERY_RFC3986));

        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new \RuntimeException('Token exchange failed with HTTP ' . $response['status']);
        }

        $data = json_decode($response['body'], true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !empty($data['error']) || !is_string($data['access_token'] ?? null) || $data['access_token'] === '') {
            throw new \RuntimeException('Invalid token response.');
        }

        return $data;
    }

    private function fetchOidcIdentity(array $config, array $tokens, string $expectedNonce): array
    {
        $idToken = $tokens['id_token'] ?? null;
        if (!is_string($idToken) || $idToken === '') {
            throw new \RuntimeException('Missing id_token.');
        }

        $claims = $this->verifyIdToken($config, $idToken, $expectedNonce);

        // Récupération complémentaire du profil via userinfo en HTTPS si disponible.
        $userInfo = [];
        try {
            $resp = $this->httpRequest('GET', $config['userinfo_url'], [
                'Authorization: Bearer ' . $tokens['access_token'],
                'Accept: application/json',
            ]);
            if ($resp['status'] >= 200 && $resp['status'] < 300) {
                $decoded = json_decode($resp['body'], true, 32);
                if (is_array($decoded)) {
                    $userInfo = $decoded;
                }
            }
        } catch (\Throwable) {
            // Les claims validés du id_token suffisent en cas d'indisponibilité de userinfo.
        }

        $sub = (string) $claims['sub'];
        if (isset($userInfo['sub']) && is_string($userInfo['sub']) && !hash_equals($sub, $userInfo['sub'])) {
            throw new \RuntimeException('UserInfo sub mismatch.');
        }

        $email = null;
        $emailVerified = false;

        if ($config['provider'] === 'google') {
            $candidate = $claims['email'] ?? $userInfo['email'] ?? null;
            if (is_string($candidate) && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(trim($candidate));
            }
            $verifiedClaim = $claims['email_verified'] ?? $userInfo['email_verified'] ?? false;
            $emailVerified = ($verifiedClaim === true || $verifiedClaim === 'true');
        } else {
            // Microsoft v2.0 (common) : email peut être absent ou non vérifié.
            $candidate = $claims['email'] ?? $userInfo['email'] ?? null;
            if (!is_string($candidate) || !filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $preferred = $claims['preferred_username'] ?? null;
                if (is_string($preferred) && filter_var($preferred, FILTER_VALIDATE_EMAIL)) {
                    $candidate = $preferred;
                }
            }
            if (is_string($candidate) && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $email = strtolower(trim($candidate));
            }
            // Sécurité anti-prise de contrôle : ne considérer l'e-mail vérifié que si Microsoft l'atteste explicitement.
            $ev = $claims['email_verified'] ?? $userInfo['email_verified'] ?? null;
            $xmsEdov = $claims['xms_edov'] ?? null;
            $emailVerified = ($ev === true || $ev === 'true' || $xmsEdov === true || $xmsEdov === 'true' || $xmsEdov === 1 || $xmsEdov === '1');
        }

        $prenom = $this->cleanName((string) ($claims['given_name'] ?? $userInfo['given_name'] ?? ''));
        $nom = $this->cleanName((string) ($claims['family_name'] ?? $userInfo['family_name'] ?? ''));
        $fullName = $this->cleanName((string) ($claims['name'] ?? $userInfo['name'] ?? ''));
        if ($prenom === '' && $nom === '' && $fullName !== '') {
            [$prenom, $nom] = $this->splitFullName($fullName);
        }

        $rawPseudo = (string) ($claims['preferred_username'] ?? $userInfo['preferred_username'] ?? '');
        if ($rawPseudo !== '' && str_contains($rawPseudo, '@')) {
            $rawPseudo = strstr($rawPseudo, '@', true) ?: '';
        }

        return [
            'provider' => $config['provider'],
            'provider_user_id' => $sub,
            'email' => $email,
            'email_verified' => $emailVerified,
            'prenom' => $prenom !== '' ? $prenom : 'Aventurier',
            'nom' => $nom !== '' ? $nom : ucfirst($config['provider']),
            'suggested_pseudo' => $this->suggestPseudo($rawPseudo, $prenom, $email),
        ];
    }

    private function fetchGitHubIdentity(array $config, array $tokens): array
    {
        $headers = [
            'Authorization: Bearer ' . $tokens['access_token'],
            'Accept: application/vnd.github+json',
            'User-Agent: YallaQuest-OAuth/1.0',
        ];

        $userResp = $this->httpRequest('GET', $config['userinfo_url'], $headers);
        if ($userResp['status'] < 200 || $userResp['status'] >= 300) {
            throw new \RuntimeException('GitHub user request failed.');
        }
        $user = json_decode($userResp['body'], true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($user) || !isset($user['id']) || !is_scalar($user['id'])) {
            throw new \RuntimeException('Invalid GitHub user payload.');
        }

        $providerUserId = (string) $user['id'];
        if ($providerUserId === '' || strlen($providerUserId) > 255) {
            throw new \RuntimeException('Invalid GitHub user id.');
        }

        // Scope user:email : récupération explicite des e-mails vérifiés via /user/emails.
        $email = null;
        $emailVerified = false;
        $emailsResp = $this->httpRequest('GET', $config['emails_url'], $headers);
        if ($emailsResp['status'] >= 200 && $emailsResp['status'] < 300) {
            $emails = json_decode($emailsResp['body'], true, 32);
            if (is_array($emails)) {
                $fallbackVerified = null;
                foreach ($emails as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    $addr = $entry['email'] ?? null;
                    $isVerified = ($entry['verified'] ?? false) === true;
                    $isPrimary = ($entry['primary'] ?? false) === true;
                    if (!is_string($addr) || !filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }
                    if ($isPrimary && $isVerified) {
                        $email = strtolower(trim($addr));
                        $emailVerified = true;
                        break;
                    }
                    if ($isVerified && $fallbackVerified === null) {
                        $fallbackVerified = strtolower(trim($addr));
                    }
                }
                if ($email === null && $fallbackVerified !== null) {
                    $email = $fallbackVerified;
                    $emailVerified = true;
                }
            }
        }

        $login = is_string($user['login'] ?? null) ? trim($user['login']) : '';
        $fullName = $this->cleanName((string) ($user['name'] ?? ''));
        [$prenom, $nom] = $fullName !== '' ? $this->splitFullName($fullName) : [$login, 'GitHub'];

        return [
            'provider' => 'github',
            'provider_user_id' => $providerUserId,
            'email' => $email,
            'email_verified' => $emailVerified,
            'prenom' => $prenom !== '' ? $prenom : 'Aventurier',
            'nom' => $nom !== '' ? $nom : 'GitHub',
            'suggested_pseudo' => $this->suggestPseudo($login, $prenom, $email),
        ];
    }

    /**
     * Valide signature RS256 (JWKS), iss, aud, exp, nbf et nonce d'un id_token OIDC.
     */
    public function verifyIdToken(array $config, string $jwt, string $expectedNonce, ?array $jwksOverride = null): array
    {
        if ($expectedNonce === '') {
            throw new \RuntimeException('Missing expected nonce.');
        }

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new \RuntimeException('Malformed JWT.');
        }
        [$headerB64, $payloadB64, $sigB64] = $parts;

        $header = json_decode(self::base64UrlDecode($headerB64), true, 16, JSON_THROW_ON_ERROR);
        $claims = json_decode(self::base64UrlDecode($payloadB64), true, 32, JSON_THROW_ON_ERROR);
        $signature = self::base64UrlDecode($sigB64);

        if (!is_array($header) || !is_array($claims) || $signature === '') {
            throw new \RuntimeException('Invalid JWT segments.');
        }
        if (($header['alg'] ?? '') !== 'RS256') {
            throw new \RuntimeException('Unsupported JWT algorithm.');
        }

        $jwks = $jwksOverride ?? $this->fetchJwks($config['jwks_url']);
        $publicKeyPem = $this->findJwkPublicKeyPem($jwks, $header['kid'] ?? null);
        if ($publicKeyPem === null) {
            throw new \RuntimeException('Matching JWK not found.');
        }

        $verified = openssl_verify($headerB64 . '.' . $payloadB64, $signature, $publicKeyPem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new \RuntimeException('Invalid JWT signature.');
        }

        $this->validateOidcClaims($config, $claims, $expectedNonce);

        return $claims;
    }

    /**
     * Vérifie les claims OIDC obligatoires : iss, aud, exp, nonce et sub.
     */
    public function validateOidcClaims(array $config, array $claims, string $expectedNonce, ?int $now = null): void
    {
        $now = $now ?? time();

        $iss = $claims['iss'] ?? null;
        if (!is_string($iss) || $iss === '') {
            throw new \RuntimeException('Missing iss claim.');
        }
        if ($config['provider'] === 'google') {
            if (!in_array($iss, ['https://accounts.google.com', 'accounts.google.com'], true)) {
                throw new \RuntimeException('Invalid Google issuer.');
            }
        } elseif ($config['provider'] === 'microsoft') {
            $tid = $claims['tid'] ?? null;
            if (!is_string($tid) || !preg_match('/^[0-9a-fA-F-]{36}$/', $tid)) {
                throw new \RuntimeException('Invalid Microsoft tenant claim.');
            }
            if ($iss !== 'https://login.microsoftonline.com/' . $tid . '/v2.0') {
                throw new \RuntimeException('Invalid Microsoft issuer.');
            }
        } else {
            throw new \RuntimeException('Unsupported OIDC provider.');
        }

        $aud = $claims['aud'] ?? null;
        $clientId = (string) $config['client_id'];
        if (is_string($aud)) {
            if (!hash_equals($clientId, $aud)) {
                throw new \RuntimeException('Invalid audience.');
            }
        } elseif (is_array($aud)) {
            if (!in_array($clientId, $aud, true)) {
                throw new \RuntimeException('Invalid audience list.');
            }
            $azp = $claims['azp'] ?? null;
            if (count($aud) > 1 && (!is_string($azp) || !hash_equals($clientId, $azp))) {
                throw new \RuntimeException('Invalid authorized party.');
            }
        } else {
            throw new \RuntimeException('Missing audience.');
        }

        $exp = $claims['exp'] ?? null;
        if (!is_int($exp) && !is_float($exp)) {
            throw new \RuntimeException('Missing exp claim.');
        }
        if ((int) $exp <= ($now - self::JWT_CLOCK_SKEW_SECONDS)) {
            throw new \RuntimeException('Expired id_token.');
        }

        if (isset($claims['nbf']) && (is_int($claims['nbf']) || is_float($claims['nbf']))) {
            if ((int) $claims['nbf'] > ($now + self::JWT_CLOCK_SKEW_SECONDS)) {
                throw new \RuntimeException('id_token not yet valid.');
            }
        }

        $nonce = $claims['nonce'] ?? null;
        if (!is_string($nonce) || !hash_equals($expectedNonce, $nonce)) {
            throw new \RuntimeException('Invalid nonce.');
        }

        $sub = $claims['sub'] ?? null;
        if (!is_string($sub) || $sub === '' || strlen($sub) > 255) {
            throw new \RuntimeException('Invalid sub claim.');
        }
    }

    // ------------------------------------------------------------------
    // Résolution métier et persistance
    // ------------------------------------------------------------------

    /**
     * Applique les règles métier 1 à 8 à partir d'une identité OAuth normalisée.
     * Retourne un tableau d'action : ['status' => 'login'|'needs_completion'|'error', ...].
     */
    public function resolveIdentity(array $identity): array
    {
        $provider = (string) ($identity['provider'] ?? '');
        $providerUserId = (string) ($identity['provider_user_id'] ?? '');
        $email = is_string($identity['email'] ?? null) && filter_var($identity['email'], FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($identity['email']))
            : null;
        $emailVerified = ($identity['email_verified'] ?? false) === true;

        if (!$this->isValidProvider($provider) || $providerUserId === '') {
            return ['status' => 'error', 'message' => 'Identité du fournisseur invalide.'];
        }

        // Règle 2 : liaison existante (fournisseur, id_fournisseur).
        $linkedUser = $this->findLinkedUser($provider, $providerUserId);
        if ($linkedUser !== null) {
            if ($linkedUser->getStatut() === 'bloque') {
                return ['status' => 'error', 'message' => 'Ce compte est indisponible.'];
            }
            return ['status' => 'login', 'user' => $linkedUser];
        }

        // Règle 3 : compte local avec le même e-mail.
        if ($email !== null) {
            $existingUser = $this->findUserByEmail($email);
            if ($existingUser !== null) {
                if (!$emailVerified) {
                    // Ne jamais lier un e-mail non vérifié (prévention prise de contrôle de compte).
                    return [
                        'status' => 'error',
                        'message' => 'Un compte existe déjà avec cet e-mail non vérifié. Connecte-toi avec ton mot de passe ou utilise un e-mail vérifié.',
                    ];
                }
                if ($existingUser->getStatut() === 'bloque') {
                    return ['status' => 'error', 'message' => 'Ce compte est indisponible.'];
                }
                $this->linkOAuthAccount($existingUser->getId(), $provider, $providerUserId, $email);
                return ['status' => 'login', 'user' => $existingUser];
            }
        }

        // Règles 4, 5 et 6 : création d'un nouveau compte.
        $pseudo = (string) ($identity['suggested_pseudo'] ?? '');
        $pseudoValide = $pseudo !== '' && preg_match(self::PSEUDO_REGEX, $pseudo) === 1 && !$this->pseudoExists($pseudo);
        $emailValide = $email !== null;

        if (!$emailValide || !$pseudoValide) {
            return [
                'status' => 'needs_completion',
                'pending' => [
                    'provider' => $provider,
                    'provider_user_id' => $providerUserId,
                    'email' => $email,
                    'email_verified' => $emailVerified,
                    'prenom' => (string) ($identity['prenom'] ?? 'Aventurier'),
                    'nom' => (string) ($identity['nom'] ?? ucfirst($provider)),
                    'suggested_pseudo' => $pseudo,
                    'created_at' => time(),
                ],
            ];
        }

        $newUser = $this->createOAuthUser(
            $provider,
            $providerUserId,
            $email,
            $pseudo,
            (string) ($identity['prenom'] ?? 'Aventurier'),
            (string) ($identity['nom'] ?? ucfirst($provider))
        );

        return ['status' => 'login', 'user' => $newUser];
    }

    /**
     * Finalise la création du compte depuis la page oauth-complete.
     * Retourne null en cas de succès (utilisateur stocké dans $createdUser) ou un tableau d'erreurs.
     */
    public function completePendingProfile(array $post, ?Utilisateur &$createdUser = null): ?array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return ['Jeton de sécurité invalide. Rechargez la page.'];
        }

        $pending = $_SESSION['oauth_pending_profile'] ?? null;
        if (!is_array($pending)
            || !is_int($pending['created_at'] ?? null)
            || (time() - $pending['created_at']) > self::PENDING_PROFILE_TTL_SECONDS
            || !$this->isValidProvider((string) ($pending['provider'] ?? ''))
            || !is_string($pending['provider_user_id'] ?? null)
            || $pending['provider_user_id'] === '') {
            unset($_SESSION['oauth_pending_profile']);
            return ['Ta session d\'inscription OAuth a expiré. Recommence la connexion.'];
        }

        $pseudo = is_string($post['pseudo'] ?? null) ? trim($post['pseudo']) : '';
        $errors = [];

        if (!preg_match(self::PSEUDO_REGEX, $pseudo)) {
            $errors[] = 'Le pseudo doit contenir de 3 à 50 caractères (lettres, chiffres, _ ou -).';
        } elseif ($this->pseudoExists($pseudo)) {
            $errors[] = 'Ce pseudo est déjà utilisé. Choisis-en un autre.';
        }

        $email = is_string($pending['email'] ?? null) && filter_var($pending['email'], FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($pending['email']))
            : null;
        $needsEmail = ($email === null);

        if ($needsEmail) {
            $submittedEmail = is_string($post['email'] ?? null) ? strtolower(trim($post['email'])) : '';
            if ($submittedEmail === '' || !filter_var($submittedEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($submittedEmail) > 254) {
                $errors[] = 'Saisis une adresse e-mail valide.';
            } elseif ($this->findUserByEmail($submittedEmail) !== null) {
                // Règle de sécurité : un e-mail saisi manuellement n'est jamais lié à un compte existant.
                $errors[] = 'Un compte existe déjà avec cette adresse e-mail. Connecte-toi avec ton mot de passe.';
            } else {
                $email = $submittedEmail;
            }
        }

        if (!empty($errors)) {
            return $errors;
        }

        try {
            $createdUser = $this->createOAuthUser(
                (string) $pending['provider'],
                (string) $pending['provider_user_id'],
                (string) $email,
                $pseudo,
                (string) ($pending['prenom'] ?? 'Aventurier'),
                (string) ($pending['nom'] ?? ucfirst((string) $pending['provider']))
            );
            unset($_SESSION['oauth_pending_profile']);
            return null;
        } catch (\Throwable) {
            error_log('YallaQuest OAuth : impossible de finaliser la création du compte.');
            return ['Impossible de créer le compte pour le moment. Réessaie.'];
        }
    }

    public function handleCompleteAction(): array
    {
        if (AuthController::isAuthenticated()) {
            $this->redirectAuthenticatedUser();
        }

        $pending = $_SESSION['oauth_pending_profile'] ?? null;
        if (!is_array($pending)
            || !is_int($pending['created_at'] ?? null)
            || (time() - $pending['created_at']) > self::PENDING_PROFILE_TTL_SECONDS) {
            unset($_SESSION['oauth_pending_profile']);
            $this->setFlashError('Ta session d\'inscription OAuth a expiré. Recommence la connexion.');
            $this->redirect('index.php?action=login');
        }

        $errors = [];
        $pseudo = (string) ($pending['suggested_pseudo'] ?? '');
        $email = is_string($pending['email'] ?? null) ? $pending['email'] : '';
        $needsEmail = ($email === '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $pseudo = is_string($_POST['pseudo'] ?? null) ? trim($_POST['pseudo']) : '';
            if ($needsEmail) {
                $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            }
            $createdUser = null;
            $errors = $this->completePendingProfile($_POST, $createdUser) ?? [];
            if (empty($errors) && $createdUser instanceof Utilisateur) {
                $this->finalizeLogin($createdUser);
            }
        }

        return [
            'provider' => (string) $pending['provider'],
            'pseudo' => $pseudo,
            'email' => $email,
            'needsEmail' => $needsEmail,
            'errors' => $errors,
        ];
    }

    /**
     * Règles 7, 9 et 10 : bloque si statut='bloque', passe par seconde-auth si 2FA active,
     * sinon réutilise AuthController::completeAuthentication().
     */
    private function finalizeLogin(Utilisateur $user): void
    {
        if ($user->getStatut() === 'bloque') {
            $this->setFlashError('Ce compte est indisponible.');
            $this->redirect('index.php?action=login');
        }

        unset($_SESSION['oauth_state'], $_SESSION['oauth_pending_profile']);

        // Intégration : un compte admin ou super-admin passe toujours par la deuxième vérification,
        // comme avec le mot de passe ; un membre seulement s'il a activé Authenticator ou le visage.
        $has2fa = AuthController::estRoleAdministration($user->getRole())
            || $this->authController->isAuthenticatorEnabled($user->getId())
            || $this->authController->isFaceEnabled($user->getId());

        if ($has2fa) {
            $this->authController->beginPendingAuthentication($user);
            $this->redirect('Views/front-office/pages/seconde-auth.php');
        }

        $this->authController->completeAuthentication($user);
        $this->redirectAuthenticatedUser();
    }

    private function applyResolutionResult(array $result): void
    {
        if ($result['status'] === 'login' && ($result['user'] ?? null) instanceof Utilisateur) {
            $this->finalizeLogin($result['user']);
        }
        if ($result['status'] === 'needs_completion' && is_array($result['pending'] ?? null)) {
            $_SESSION['oauth_pending_profile'] = $result['pending'];
            $this->redirect('index.php?action=oauth-complete');
        }
        $this->setFlashError((string) ($result['message'] ?? 'Connexion impossible.'));
        $this->redirect('index.php?action=login');
    }

    // ------------------------------------------------------------------
    // Comptes liés depuis le profil (« Sécurité du compte »)
    // ------------------------------------------------------------------

    private const RETOUR_COMPTES_LIES = 'Views/front-office/pages/page-profil.php#comptes-lies';
    private const NOMS_FOURNISSEURS = ['google' => 'Google', 'github' => 'GitHub', 'microsoft' => 'Microsoft'];

    /** Fournisseurs reliés au compte : [fournisseur => e-mail chez le fournisseur ou null]. */
    public function listerComptesLies(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT fournisseur, email_fournisseur FROM compte_oauth WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $userId]);
        $liste = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $liste[(string) $ligne['fournisseur']] = $ligne['email_fournisseur'] !== null ? (string) $ligne['email_fournisseur'] : null;
        }
        return $liste;
    }

    /** Vrai si le compte possède un mot de passe utilisable (hachage reconnu par password_get_info). */
    public function possedeMotDePasse(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $hachage = $stmt->fetchColumn();
        return is_string($hachage) && password_get_info($hachage)['algo'] !== null;
    }

    /** Délie un fournisseur. Refuse si c'est le dernier moyen de connexion du compte. @return array{ok: bool, message: string} */
    public function delierCompte(int $userId, string $provider): array
    {
        if (!$this->isValidProvider($provider)) {
            return ['ok' => false, 'message' => 'Fournisseur inconnu.'];
        }
        $comptes = $this->listerComptesLies($userId);
        if (!array_key_exists($provider, $comptes)) {
            return ['ok' => false, 'message' => 'Ce compte n\'est pas relié à ton profil.'];
        }
        if (count($comptes) <= 1 && !$this->possedeMotDePasse($userId)) {
            return ['ok' => false, 'message' => 'Impossible de délier : c\'est ton seul moyen de connexion.'];
        }
        $stmt = $this->db->prepare('DELETE FROM compte_oauth WHERE id_utilisateur = :id AND fournisseur = :fournisseur');
        $stmt->execute(['id' => $userId, 'fournisseur' => $provider]);
        return ['ok' => true, 'message' => self::NOMS_FOURNISSEURS[$provider] . ' a été délié de ton profil.'];
    }

    /** Traite le retour OAuth d'une demande de liaison. Se termine toujours par une redirection. */
    private function callbackLien(string $provider, array $query, array $savedState): never
    {
        if (!AuthController::isAuthenticated()) {
            $this->setFlashError('Connecte-toi pour relier un compte.');
            $this->redirect('index.php?action=login');
        }
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ((int) ($savedState['user_id'] ?? 0) !== $userId || ($savedState['provider'] ?? '') !== $provider) {
            $this->echecLien('La demande de liaison a expiré. Réessaie.');
        }
        if (isset($query['error']) && is_string($query['error'])) {
            $this->echecLien('Liaison annulée auprès du fournisseur.');
        }

        $code = is_string($query['code'] ?? null) ? trim($query['code']) : '';
        $state = is_string($query['state'] ?? null) ? trim($query['state']) : '';
        if (!$this->validateState($savedState, $provider, $state) || $code === '') {
            $this->echecLien('La demande de liaison a expiré ou est invalide. Réessaie.');
        }

        $config = $this->getProviderConfig($provider);
        if ($config === null || !hash_equals($config['redirect_uri'], (string) ($savedState['redirect_uri'] ?? ''))) {
            $this->echecLien('Configuration OAuth invalide.');
        }

        try {
            $tokens = $this->exchangeCodeForTokens($config, $code, (string) $savedState['code_verifier']);
            $identity = $provider === 'github'
                ? $this->fetchGitHubIdentity($config, $tokens)
                : $this->fetchOidcIdentity($config, $tokens, (string) ($savedState['nonce'] ?? ''));
        } catch (\Throwable $e) {
            error_log('YallaQuest OAuth liaison (' . $provider . ') : échec de l\'authentification.');
            $this->echecLien('Impossible de relier le compte ' . self::NOMS_FOURNISSEURS[$provider] . '. Réessaie.');
        }

        $providerUserId = (string) ($identity['provider_user_id'] ?? '');
        $email = is_string($identity['email'] ?? null) && filter_var($identity['email'], FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($identity['email']))
            : null;
        if ($providerUserId === '') {
            $this->echecLien('Identité du fournisseur invalide.');
        }

        $resultat = $this->lierAuCompteConnecte($userId, $provider, $providerUserId, $email);
        $this->setLinkMessage($resultat['message'], $resultat['ok']);
        $this->redirect(self::RETOUR_COMPTES_LIES);
    }

    /** @return array{ok: bool, message: string} */
    private function lierAuCompteConnecte(int $userId, string $provider, string $providerUserId, ?string $email): array
    {
        $nom = self::NOMS_FOURNISSEURS[$provider];
        $existant = $this->findLinkedUser($provider, $providerUserId);
        if ($existant !== null) {
            return $existant->getId() === $userId
                ? ['ok' => true, 'message' => $nom . ' est déjà relié à ton profil.']
                : ['ok' => false, 'message' => 'Ce compte ' . $nom . ' est déjà relié à un autre compte YallaQuest.'];
        }
        if (array_key_exists($provider, $this->listerComptesLies($userId))) {
            return ['ok' => false, 'message' => 'Un compte ' . $nom . ' est déjà relié à ton profil. Délie-le d\'abord.'];
        }
        try {
            $this->linkOAuthAccount($userId, $provider, $providerUserId, $email);
        } catch (\PDOException $e) {
            // Course entre deux requêtes : la contrainte d'unicité de compte_oauth fait foi.
            return ['ok' => false, 'message' => 'Ce compte ' . $nom . ' vient d\'être relié ailleurs. Réessaie.'];
        }
        return ['ok' => true, 'message' => $nom . ' est maintenant relié à ton profil.'];
    }

    private function echecLien(string $message): never
    {
        $this->setLinkMessage($message, false);
        $this->redirect(self::RETOUR_COMPTES_LIES);
    }

    private function setLinkMessage(string $message, bool $ok): void
    {
        $_SESSION['oauth_link_message'] = ['ok' => $ok, 'message' => $message];
    }

    // ------------------------------------------------------------------
    // Requêtes PDO préparées
    // ------------------------------------------------------------------

    private function findLinkedUser(string $provider, string $providerUserId): ?Utilisateur
    {
        $stmt = $this->db->prepare(
            'SELECT u.* FROM utilisateur u
             INNER JOIN compte_oauth o ON o.id_utilisateur = u.id_utilisateur
             WHERE o.fournisseur = :fournisseur AND o.id_fournisseur = :id_fournisseur
             LIMIT 1'
        );
        $stmt->execute([
            'fournisseur' => $provider,
            'id_fournisseur' => $providerUserId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Utilisateur::fromArray($row) : null;
    }

    private function findUserByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Utilisateur::fromArray($row) : null;
    }

    private function pseudoExists(string $pseudo): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM utilisateur WHERE pseudo = :pseudo LIMIT 1');
        $stmt->execute(['pseudo' => $pseudo]);
        return $stmt->fetchColumn() !== false;
    }

    private function linkOAuthAccount(int $userId, string $provider, string $providerUserId, ?string $email): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO compte_oauth (id_utilisateur, fournisseur, id_fournisseur, email_fournisseur)
             VALUES (:id_utilisateur, :fournisseur, :id_fournisseur, :email_fournisseur)'
        );
        $stmt->execute([
            'id_utilisateur' => $userId,
            'fournisseur' => $provider,
            'id_fournisseur' => $providerUserId,
            'email_fournisseur' => $email,
        ]);
    }

    private function createOAuthUser(
        string $provider,
        string $providerUserId,
        string $email,
        string $pseudo,
        string $prenom,
        string $nom
    ): Utilisateur {
        // Règle 4 & 8 : rôle toujours 'user', statut 'actif'. Aucun mot de passe connu : la valeur n'est
        // pas un hachage reconnu, donc password_verify() échoue toujours.
        $randomPasswordHash = 'oauth:' . bin2hex(random_bytes(32));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO utilisateur (nom, prenom, pseudo, mail, mot_de_passe_hash, role, statut, img_profil)
                 VALUES (:nom, :prenom, :pseudo, :mail, :mot_de_passe_hash, 'user', 'actif', :img_profil)"
            );
            $stmt->execute([
                'nom' => mb_substr($nom, 0, 100),
                'prenom' => mb_substr($prenom, 0, 100),
                'pseudo' => $pseudo,
                'mail' => $email,
                'mot_de_passe_hash' => $randomPasswordHash,
                'img_profil' => UtilisateurC::AVATAR_PAR_DEFAUT, // Intégration : même avatar par défaut qu'à l'inscription
            ]);
            $userId = (int) $this->db->lastInsertId();
            $this->linkOAuthAccount($userId, $provider, $providerUserId, $email);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $user = $this->authController->findById($userId);
        if (!$user) {
            throw new \RuntimeException('Created user could not be loaded.');
        }
        return $user;
    }

    // ------------------------------------------------------------------
    // Utilitaires HTTP, JWKS et encodage
    // ------------------------------------------------------------------

    /** @return array{status: int, body: string} */
    private function httpRequest(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new \RuntimeException('cURL initialization failed.');
        }

        try {
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if ($body !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            }
            $responseBody = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if (!is_string($responseBody)) {
                throw new \RuntimeException('HTTP request failed.');
            }
            return ['status' => $status, 'body' => $responseBody];
        } finally {
            unset($curl);
        }
    }

    private function fetchJwks(string $jwksUrl): array
    {
        $resp = $this->httpRequest('GET', $jwksUrl, ['Accept: application/json']);
        if ($resp['status'] < 200 || $resp['status'] >= 300) {
            throw new \RuntimeException('JWKS fetch failed.');
        }
        $data = json_decode($resp['body'], true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data) || !is_array($data['keys'] ?? null)) {
            throw new \RuntimeException('Invalid JWKS payload.');
        }
        return $data;
    }

    private function findJwkPublicKeyPem(array $jwks, mixed $kid): ?string
    {
        $keys = $jwks['keys'] ?? [];
        if (!is_array($keys)) {
            return null;
        }
        foreach ($keys as $jwk) {
            if (!is_array($jwk) || ($jwk['kty'] ?? '') !== 'RSA') {
                continue;
            }
            if (is_string($kid) && $kid !== '' && ($jwk['kid'] ?? '') !== $kid) {
                continue;
            }
            if (is_string($jwk['n'] ?? null) && is_string($jwk['e'] ?? null)) {
                return self::jwkRsaToPem($jwk['n'], $jwk['e']);
            }
        }
        return null;
    }

    /** Convertit une clé publique RSA JWK (n, e en base64url) en format PEM X.509. */
    public static function jwkRsaToPem(string $nB64, string $eB64): string
    {
        $modulus = self::base64UrlDecode($nB64);
        $exponent = self::base64UrlDecode($eB64);
        if ($modulus === '' || $exponent === '') {
            throw new \RuntimeException('Invalid RSA JWK parameters.');
        }

        $rsaPublicKey = self::asn1Sequence(
            self::asn1Integer($modulus) . self::asn1Integer($exponent)
        );
        // OID rsaEncryption (1.2.840.113549.1.1.1) + NULL
        $algorithmIdentifier = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $subjectPublicKeyInfo = self::asn1Sequence(
            $algorithmIdentifier . self::asn1BitString($rsaPublicKey)
        );

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private static function asn1Length(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }
        $temp = ltrim(pack('N', $length), "\x00");
        return chr(0x80 | strlen($temp)) . $temp;
    }

    private static function asn1Integer(string $value): string
    {
        if (ord($value[0]) > 0x7f) {
            $value = "\x00" . $value;
        }
        return "\x02" . self::asn1Length(strlen($value)) . $value;
    }

    private static function asn1Sequence(string $value): string
    {
        return "\x30" . self::asn1Length(strlen($value)) . $value;
    }

    private static function asn1BitString(string $value): string
    {
        $value = "\x00" . $value;
        return "\x03" . self::asn1Length(strlen($value)) . $value;
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? '' : $decoded;
    }

    private function suggestPseudo(string $raw, string $prenom, ?string $email): string
    {
        $candidates = [$raw, $prenom, $email ? (strstr($email, '@', true) ?: '') : ''];
        foreach ($candidates as $candidate) {
            $cleaned = preg_replace('/[^a-zA-Z0-9_\-]/', '_', trim($candidate)) ?? '';
            $cleaned = trim($cleaned, '_-');
            $cleaned = substr($cleaned, 0, 50);
            if (strlen($cleaned) >= 3 && preg_match(self::PSEUDO_REGEX, $cleaned) === 1) {
                return $cleaned;
            }
        }
        return '';
    }

    private function cleanName(string $value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        return mb_substr($value, 0, 100);
    }

    /** @return array{0: string, 1: string} */
    private function splitFullName(string $fullName): array
    {
        $parts = preg_split('/\s+/u', $fullName, 2);
        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    private function setFlashError(string $message): void
    {
        $_SESSION['oauth_error'] = $message;
    }

    private function redirectAuthenticatedUser(): never
    {
        // Intégration : admin et super-admin vont au back-office.
        $destination = AuthController::estRoleAdministration((string) ($_SESSION['role'] ?? ''))
            ? 'Views/back-office/pages/listuser.php'
            : 'index.php?action=dashboard';
        $this->redirect($destination);
    }

    private function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }
}
