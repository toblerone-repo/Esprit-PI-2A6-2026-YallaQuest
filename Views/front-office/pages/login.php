<?php
// Amine : connexion via le routeur. Eya : confirmation d’inscription. Houssem : CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'login';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

/* PARTIE 5 : vue de connexion (index.php?action=login).
   Vue seulement : la vérification est faite par AuthController::login(), appelé par le routeur,
   qui fournit $errors (liste des erreurs) et $email (valeur à remettre dans le champ).
   <base> : la page est servie par index.php ; les chemins restent relatifs à ce dossier. */

// Accès direct au fichier : on repasse par le routeur.
if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=login' . (!empty($_GET['registered']) ? '&registered=1' : ''));
    exit();
}

$pageTitle = 'Connexion · Yalla Quest';
$erreur = $errors[0] ?? '';
$email = $email ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="Views/front-office/pages/">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="icon" href="../../img/logo.jpeg">
    <link rel="stylesheet" href="../../css/front-objectifs-styles.css">
    <link rel="stylesheet" href="../../css/session-timeout.css">
    <link rel="stylesheet" href="../../css/portail-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/portail-auth.css') ?>">
    <link rel="stylesheet" href="../../css/seconde-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/seconde-auth.css') ?>">
    <link rel="stylesheet" href="../../css/yq-captcha.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-captcha.css') ?>">
</head>
<body class="yq-portail">
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="yq-p" id="contenu">
        <div class="yq-p-cadre">
            <div class="yq-p-bloc">
                <p class="yq-p-sur">YallaQuest · Portail</p>
                <h1 id="loginTitle" class="yq-p-titre">Connexion</h1>
                <p class="yq-p-sous">« Chaque habitude est une quête. »</p>

                <?php if (!empty($sessionExpiree)): ?>
                <!-- Amine : message après déconnexion par inactivité. -->
                <p class="session-expiree yq-p-annonce" role="status">Ta session a été fermée après une période d'inactivité. Reconnecte-toi.</p>
                <?php endif; ?>

                <?php if (!empty($_GET['reset']) && $erreur === ''): ?>
                <!-- Darine : confirmation après réinitialisation du mot de passe. -->
                <div class="yq-p-annonce yq-p-annonce--ok" role="status">Mot de passe modifié, tu peux te connecter avec le nouveau.</div>
                <?php endif; ?>

                <?php if (!empty($_GET['registered']) && $erreur === ''): ?>
                <!-- Eya : confirmation après inscription. -->
                <div class="yq-p-annonce yq-p-annonce--ok" role="status">Compte créé avec succès, tu peux maintenant te connecter.</div>
                <?php endif; ?>

                <section class="yq-p-panneau" aria-labelledby="loginTitle">
                    <form id="loginForm" class="yq-p-form" data-erreur="loginError" method="post" action="../../../index.php?action=login" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <div class="yq-p-champ">
                            <label for="email">E-mail</label>
                            <input class="yq-p-input" type="email" id="email" name="email" autocomplete="email" placeholder="yassine@esprit.tn" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                        <div class="yq-p-champ">
                            <label for="mot_de_passe">Mot de passe</label>
                            <div class="yq-p-mdp">
                                <input class="yq-p-input" type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password">
                                <button type="button" class="yq-p-oeil" aria-controls="mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="yq-p-barre" d="M4 4l16 16"/></svg></button>
                            </div>
                            <!-- Darine : mot de passe oublié -->
                            <a class="yq-p-lien-oubli" href="../../../index.php?action=mdp_oublie">Mot de passe oublié ?</a>
                        </div>
                        <?php include __DIR__ . '/../includes/captcha.php'; // Eya : CAPTCHA puzzle (jeton vérifié par index.php) ?>
                        <div id="loginError" class="yq-p-erreur" role="alert"<?= $erreur === '' ? ' hidden' : '' ?>><?= htmlspecialchars($erreur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                        <button type="submit" class="yq-p-bouton"><span>Se connecter</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <!-- Dorra : connexion par reconnaissance faciale (une fois activée dans Profil → Sécurité du compte). -->
                    <a class="yq-p-lien-visage" href="connexion-faciale.php">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/><circle cx="12" cy="10" r="3"/><path d="M7 18c.8-2.3 2.7-3.5 5-3.5s4.2 1.2 5 3.5"/></svg>
                        <span>Se connecter par reconnaissance faciale</span>
                    </a>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas">Pas encore membre ? <a href="join_now.php">Créer mon compte</a></p>
                </section>
                <p class="yq-p-legal">En continuant, tu acceptes les conditions · confidentialité</p>
            </div>
        </div>
    </main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/ui.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/validation.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/yq-captcha.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/yq-captcha.js') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/portail-auth.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/portail-auth.js') ?>"></script>
</body>
</html>
