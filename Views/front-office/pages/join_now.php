<?php
// Mohamed : template. Eya : inscription. Amine : REGEX. Houssem : CSRF/XSS.
// [INSCRIPTION] Traitement du formulaire (même principe que login.php).
// Toute la validation et l'accès à la base sont dans UtilisateurC::register().
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { http_response_code(403); exit('Jeton de sécurité invalide.'); }

include_once __DIR__ . '/../../../Controllers/utilisateurC.php';
require_once __DIR__ . '/../../../Controllers/CaptchaController.php';

// Déjà connecté : pas besoin de créer un compte.
if (UtilisateurC::isAuthenticated()) {
    header('Location: page-profil.php');
    exit();
}

$currentPage = 'join_now';
$pageTitle = 'Créer mon compte · Yalla Quest';
$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Eya : CAPTCHA puzzle, jeton à usage unique vérifié avant toute validation ou écriture en base.
    if (!CaptchaController::consumeToken($_POST['captcha_token'] ?? null)) {
        $errors = [CaptchaController::MESSAGE_FORMULAIRE];
    } else {
        $utilisateurC = new UtilisateurC();
        $errors = $utilisateurC->register($_POST);
    }

    // Valeurs réaffichées en cas d'erreur (jamais les mots de passe)
    $old = [
        'prenom' => is_string($_POST['prenom'] ?? null) ? $_POST['prenom'] : '',
        'nom' => is_string($_POST['nom'] ?? null) ? $_POST['nom'] : '',
        'pseudo' => is_string($_POST['pseudo'] ?? null) ? $_POST['pseudo'] : '',
        'email' => is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
        'img_profil' => is_string($_POST['img_profil'] ?? null) ? $_POST['img_profil'] : '',
    ];

    if (empty($errors)) {
        header('Location: login.php?registered=1');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="icon" href="../../img/logo.jpeg">
    <link rel="stylesheet" href="../../css/front-objectifs-styles.css">
    <link rel="stylesheet" href="../../css/portail-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/portail-auth.css') ?>">
    <link rel="stylesheet" href="../../css/yq-captcha.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-captcha.css') ?>">
</head>
<body class="yq-portail">
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="yq-p" id="contenu">
        <div class="yq-p-cadre">
            <div class="yq-p-bloc yq-p-bloc--large">
                <p class="yq-p-sur">Nouvelle aventure</p>
                <h1 id="joinTitle" class="yq-p-titre">Inscription</h1>
                <p class="yq-p-sous">« Chaque habitude est une quête. »</p>

                <section class="yq-p-panneau" aria-labelledby="joinTitle">
                    <form id="joinForm" class="yq-p-form" data-erreur="joinError" method="post" action="join_now.php" novalidate>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <div class="yq-p-grille">
                            <div class="yq-p-champ">
                                <label for="prenom">Prénom</label>
                                <input class="yq-p-input" type="text" id="prenom" name="prenom" autocomplete="given-name" placeholder="Yassine" required value="<?= htmlspecialchars($old['prenom'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <div class="yq-p-champ">
                                <label for="nom">Nom</label>
                                <input class="yq-p-input" type="text" id="nom" name="nom" autocomplete="family-name" placeholder="Trabelsi" required value="<?= htmlspecialchars($old['nom'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <div class="yq-p-champ yq-p-plein">
                                <label for="pseudo">Pseudo de quête</label>
                                <input class="yq-p-input" type="text" id="pseudo" name="pseudo" autocomplete="nickname" placeholder="YassineLeLynx" required aria-describedby="pseudoHint" value="<?= htmlspecialchars($old['pseudo'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <span class="yq-p-aide" id="pseudoHint">Visible par les autres aventuriers. 3 à 50 caractères : lettres, chiffres, _ ou -.</span>
                            </div>
                            <div class="yq-p-champ yq-p-plein">
                                <label for="email">E-mail</label>
                                <input class="yq-p-input" type="email" id="email" name="email" autocomplete="email" placeholder="yassine@esprit.tn" required value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <div class="yq-p-champ">
                                <label for="mot_de_passe">Mot de passe</label>
                                <div class="yq-p-mdp">
                                    <input class="yq-p-input" type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" required aria-describedby="mdpHint">
                                    <button type="button" class="yq-p-oeil" aria-controls="mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="yq-p-barre" d="M4 4l16 16"/></svg></button>
                                </div>
                                <span class="yq-p-aide" id="mdpHint">8 caractères au moins.</span>
                            </div>
                            <div class="yq-p-champ">
                                <label for="confirmer_mot_de_passe">Confirmer le mot de passe</label>
                                <div class="yq-p-mdp">
                                    <input class="yq-p-input" type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" autocomplete="new-password" required>
                                    <button type="button" class="yq-p-oeil" aria-controls="confirmer_mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="yq-p-barre" d="M4 4l16 16"/></svg></button>
                                </div>
                            </div>
                        </div>
                        <?php
                        // Avatars proposés : l'aventurier choisit son image de profil dès l'inscription.
                        $avatarsProposes = (new UtilisateurC())->listerImagesProfil();
                        $avatarChoisi = ($old['img_profil'] ?? '') !== '' ? $old['img_profil'] : UtilisateurC::AVATAR_PAR_DEFAUT;
                        $legendeAvatar = 'Image de profil';
                        require __DIR__ . '/../includes/choix-avatar.php';
                        ?>
                        <?php include __DIR__ . '/../includes/captcha.php'; // Eya : CAPTCHA puzzle ?>
                        <div id="joinError" class="yq-p-erreur" role="alert"<?= empty($errors) ? ' hidden' : '' ?>>
                            <?php if (!empty($errors)): ?>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="yq-p-bouton"><span>Créer mon compte</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas">Déjà membre de Yalla Quest ? <a href="login.php">Se connecter</a></p>
                </section>
                <p class="yq-p-legal">En continuant, tu acceptes les conditions · confidentialité</p>
            </div>
        </div>
    </main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/ui.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/validation.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/yq-captcha.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/yq-captcha.js') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/portail-auth.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/portail-auth.js') ?>"></script>
</body>
</html>
