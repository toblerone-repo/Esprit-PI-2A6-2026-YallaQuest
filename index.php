<?php
// Amine : routeur. Houssem : en-têtes et CSRF. Intégration : raccordements des vues.
declare(strict_types=1);

/* PARTIE 5.2 : point d'entrée unique (routeur) : index.php?action=...
   Sans action, l'adresse racine ouvre toujours l'accueil du front-office.
   Chemins relatifs : fonctionne aussi dans un sous-dossier (ex. http://localhost/integration/).
   Back-office : Views/back-office/pages/liste_utilisateurs.php (barre latérale vers les autres pages). */

require_once __DIR__ . '/session.php';                       // Partie 5.5 : seul session_start()
require_once __DIR__ . '/Controllers/AuthController.php';

// En-têtes HTTP de sécurité de Houssem : envoyés par Controllers/securite.php (inclus par AuthController).
$csrfToken = AuthController::getCsrfToken();
// Intégration : le compteur d'Amine envoie la déconnexion automatique en POST. Si le serveur a déjà
// fermé la session, son ancien jeton n'est plus valide : personne n'est connecté, on affiche la connexion.
if (($_GET['action'] ?? null) === 'logout' && isset($_GET['expire']) && !AuthController::isAuthenticated()) {
    header('Location: index.php?action=login&expire=1');
    exit;
}
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

// Eya : CAPTCHA puzzle de la connexion et de l'inscription (n'a pas besoin de la base).
// index.php?action=captcha&op=new|verify : réponses JSON, POST protégés par le contrôle CSRF ci-dessus.
require_once __DIR__ . '/Controllers/CaptchaController.php';
if (($_GET['action'] ?? null) === 'captcha') {
    CaptchaController::handle(is_string($_GET['op'] ?? null) ? $_GET['op'] : '');
}

// Les vues appelées par ce routeur vérifient cette constante (accès direct interdit).
define('YQ_ROUTEUR', true);

// Dorra : les actions de vérification n'acceptent que POST.
function yqExigerPost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Méthode non autorisée.');
    }
}

$authController = new AuthController();
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'accueil';

switch ($action) {
    // ---------------- ACCUEIL ----------------
    case 'accueil':
        require __DIR__ . '/Views/front-office/pages/accueil.php';
        break;

    // ---------------- LOGIN ----------------
    case 'login':
        if (AuthController::isAuthenticated()) {
            // Déjà connecté : l'admin retourne au back-office, l'utilisateur à son espace.
            // Houssem : admin et super-admin vont au back-office.
            header('Location: ' . (AuthController::estRoleAdministration((string) ($_SESSION['role'] ?? '')) ? 'Views/back-office/pages/listuser.php' : 'index.php?action=dashboard'));
            exit;
        }
        $errors = [];
        $email = '';
        // Amine : arrivée depuis le compteur d'inactivité (Views/js/session-timeout.js) : la vue affiche un message.
        $sessionExpiree = isset($_GET['expire']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            // Eya : le jeton du CAPTCHA (usage unique) est vérifié avant l'e-mail et le mot de passe.
            $errors = CaptchaController::consumeToken($_POST['captcha_token'] ?? null)
                ? $authController->login($_POST)
                : [CaptchaController::MESSAGE_FORMULAIRE];
            if (empty($errors)) {
                // Dorra : mot de passe correct -> deuxième vérification (e-mail ou Microsoft Authenticator).
                // Une fois validée, retour ici : admin et super-admin au back-office, utilisateur à son espace.
                header('Location: Views/front-office/pages/seconde-auth.php', true, 303);
                exit;
            }
        }
        // Connexion Google / GitHub / Microsoft : message d'échec éventuel et fournisseurs configurés.
        if (isset($_SESSION['oauth_error']) && is_string($_SESSION['oauth_error'])) {
            $errors[] = $_SESSION['oauth_error'];
            unset($_SESSION['oauth_error']);
        }
        require_once __DIR__ . '/Controllers/OAuthController.php';
        $oauthProviders = (new OAuthController())->getConfiguredProviders();
        require __DIR__ . '/Views/front-office/pages/login.php';
        break;

    // ---------------- OAUTH 2.0 / OPENID CONNECT (Google, GitHub, Microsoft) ----------------
    case 'oauth-start':
        require_once __DIR__ . '/Controllers/OAuthController.php';
        $provider = is_string($_GET['provider'] ?? null) ? strtolower(trim($_GET['provider'])) : '';
        // mode=link : relier un compte depuis le profil (utilisateur connecté requis).
        $mode = ($_GET['mode'] ?? '') === 'link' ? 'link' : 'login';
        (new OAuthController())->start($provider, $mode);
        break;

    case 'oauth-callback':
        require_once __DIR__ . '/Controllers/OAuthController.php';
        $provider = is_string($_GET['provider'] ?? null) ? strtolower(trim($_GET['provider'])) : '';
        (new OAuthController())->callback($provider, $_GET);
        break;

    // Premier passage sans pseudo (ou sans e-mail) fourni : le membre le choisit avant la création du compte.
    case 'oauth-complete':
        require_once __DIR__ . '/Controllers/OAuthController.php';
        $oauthComplete = (new OAuthController())->handleCompleteAction();
        require __DIR__ . '/Views/front-office/pages/oauth-complete.php';
        break;

    // Langue du site (Mon profil, et bouton FR / EN du back-office) : cookie yq_langue, voir Controllers/langue.php.
    case 'changer-langue':
        yqExigerPost();
        yqChangerLangue(is_string($_POST['langue'] ?? null) ? $_POST['langue'] : 'fr');
        $retour = is_string($_POST['retour'] ?? null) ? $_POST['retour'] : '';
        // Retour seulement vers une page du site (chemin relatif, sans « // » ni schéma).
        if ($retour === '' || !preg_match('#^(Views/[\w\-/]+\.php|index\.php)(\?[\w\-=&%.]*)?(\#[\w\-]*)?$#', $retour)) {
            $retour = 'Views/front-office/pages/page-profil.php#langue-site';
        }
        header('Location: ' . $retour, true, 303);
        exit;

    // Profil « Comptes liés » : délier Google, GitHub ou Microsoft (POST, CSRF vérifié plus haut).
    case 'oauth-unlink':
        yqExigerPost();
        AuthController::requireAuth();
        require_once __DIR__ . '/Controllers/OAuthController.php';
        $provider = is_string($_POST['provider'] ?? null) ? strtolower(trim($_POST['provider'])) : '';
        $_SESSION['oauth_link_message'] = (new OAuthController())->delierCompte((int) $_SESSION['user_id'], $provider);
        header('Location: Views/front-office/pages/page-profil.php#comptes-lies', true, 303);
        exit;

    // ---------------- DEUXIÈME VÉRIFICATION (Dorra) ----------------
    // Microsoft Authenticator : code à 6 chiffres pendant la connexion.
    case 'verify-authenticator-code':
        yqExigerPost();
        $error = $authController->verifyAuthenticatorAuthentication($_POST);
        if ($error === null) {
            header('Location: index.php?action=login', true, 303);
            exit;
        }
        $_SESSION['totp_login_message'] = $error;
        header('Location: Views/front-office/pages/verification-authenticator.php', true, 303);
        exit;

    // Microsoft Authenticator : désactivation depuis le profil (nouveau code exigé).
    case 'disable-authenticator':
        yqExigerPost();
        $error = $authController->disableAuthenticator($_POST);
        $_SESSION['totp_security_message'] = $error ?? 'Microsoft Authenticator a été désactivé.';
        header('Location: Views/front-office/pages/page-profil.php#securite-compte', true, 303);
        exit;

    // Microsoft Authenticator : premier code après le scan du QR code.
    case 'configure-authenticator':
        yqExigerPost();
        $error = $authController->confirmAuthenticatorSetup($_POST);
        if ($error === null) {
            $_SESSION['totp_security_message'] = 'Microsoft Authenticator est activé.';
            header('Location: Views/front-office/pages/page-profil.php#securite-compte', true, 303);
            exit;
        }
        $_SESSION['totp_setup_message'] = $error;
        header('Location: Views/front-office/pages/configuration-authenticator.php', true, 303);
        exit;

    // Code par e-mail : envoi / renvoi, puis vérification.
    case 'send-email-code':
    case 'verify-email-code':
        yqExigerPost();
        if ($action === 'send-email-code') {
            $_SESSION['email_message'] = $authController->requestEmailCode();
        } else {
            $error = $authController->verifyEmailAuthentication($_POST);
            if ($error === null) {
                header('Location: index.php?action=login', true, 303);
                exit;
            }
            $_SESSION['email_message'] = $error;
        }
        header('Location: Views/front-office/pages/verification-email.php', true, 303);
        exit;

    // ---------------- RECONNAISSANCE FACIALE (Dorra) ----------------
    case 'configure-face':
    case 'login-face':
    case 'disable-face':
        yqExigerPost();
        if ($action === 'configure-face') {
            $error = $authController->configureFace($_POST);
            if ($error === null) {
                $_SESSION['face_security_message'] = 'Reconnaissance faciale activée.';
                header('Location: Views/front-office/pages/page-profil.php#securite-compte', true, 303);
            } else {
                $_SESSION['face_message'] = $error;
                header('Location: Views/front-office/pages/configuration-faciale.php', true, 303);
            }
            exit;
        }
        if ($action === 'login-face') {
            if (AuthController::isAuthenticated()) {
                header('Location: index.php?action=login', true, 303);
                exit;
            }
            $error = $authController->loginWithFace($_POST);
            if ($error === null) {
                header('Location: index.php?action=login', true, 303);
            } else {
                $_SESSION['face_message'] = $error;
                header('Location: Views/front-office/pages/connexion-faciale.php', true, 303);
            }
            exit;
        }
        $error = $authController->disableFace();
        $_SESSION['face_security_message'] = $error ?? 'Reconnaissance faciale désactivée.';
        header('Location: Views/front-office/pages/page-profil.php#securite-compte', true, 303);
        exit;

    // ---------------- LOGOUT ----------------
    case 'logout':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405); header('Allow: POST'); exit('La déconnexion doit être envoyée par POST.');
        }
        $authController->logout();
        // Amine : &expire=1 : déconnexion automatique par le compteur d'inactivité.
        header('Location: index.php?action=login' . (isset($_GET['expire']) ? '&expire=1' : ''));
        exit;

    // ---------------- MOT DE PASSE OUBLIÉ ----------------
    // Darine : demande du lien par e-mail (AuthController::demanderReinitialisation).
    case 'mdp_oublie':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        $errors = [];
        $email = '';
        $demandeEnvoyee = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $errors = $authController->demanderReinitialisation($_POST);
            $demandeEnvoyee = empty($errors);
        }
        require __DIR__ . '/Views/front-office/pages/mot_de_passe_oublie.php';
        break;

    // Darine : lien reçu par e-mail -> choix du nouveau mot de passe.
    case 'reset':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=home');
            exit;
        }
        header('Referrer-Policy: no-referrer');   // le jeton est dans l'adresse : il ne doit pas fuiter
        $errors = [];
        $token = is_string($_POST['token'] ?? $_GET['token'] ?? null) ? ($_POST['token'] ?? $_GET['token']) : '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->reinitialiserMotDePasse($_POST);
            if (empty($errors)) {
                header('Location: index.php?action=login&reset=1', true, 303);
                exit;
            }
        }
        $tokenValide = $authController->verifierTokenReinitialisation($token) !== null;
        require __DIR__ . '/Views/front-office/pages/reinitialiser_mdp.php';
        break;

    // ---------------- PING (compteur d'inactivité) ----------------
    // Amine : bouton « Rester connecté » du compteur. session.php vient déjà de remettre
    // last_activity à maintenant, il suffit donc de répondre si la session est encore valide.
    case 'ping':
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!AuthController::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['connecte' => false]);
            exit;
        }
        echo json_encode(['connecte' => true, 'duree' => $sessionLifetime]);
        exit;

    // ---------------- USER SPACE (role: user - frontoffice) ----------------
    case 'dashboard':
        AuthController::requireRole('user');
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {               // compte supprimé alors que la session est encore active
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        require __DIR__ . '/Views/front-office/pages/user_space.php';
        break;

    case 'admin':
        AuthController::requireRole('admin');
        header('Location: Views/back-office/pages/listuser.php');
        exit;

    case 'home':
        $destination = AuthController::isAuthenticated() ? (AuthController::estRoleAdministration((string) ($_SESSION['role'] ?? '')) ? 'admin' : 'dashboard') : 'login';
        header('Location: index.php?action=' . $destination);
        exit;

    // Eya : inscription conservée dans join_now.php et UtilisateurC.
    case 'register':
        header('Location: Views/front-office/pages/join_now.php', true, ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 307 : 302);
        exit;

    default:
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Page introuvable</title></head>'
           . '<body><h1>404 · Page introuvable</h1><p><a href="index.php">Retour à l\'accueil</a></p></body></html>';
        break;
}
