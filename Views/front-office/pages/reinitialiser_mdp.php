<?php
// Darine : mot de passe oublié, choix du nouveau mot de passe (index.php?action=reset&token=...).
/* Vue seulement : le routeur fournit $token, $tokenValide et $errors
   (AuthController::verifierTokenReinitialisation / reinitialiserMotDePasse). */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=mdp_oublie');
    exit();
}

$pageTitle = 'Nouveau mot de passe · Yalla Quest';
$erreur = $errors[0] ?? '';
$token = $token ?? '';
$tokenValide = !empty($tokenValide);
$h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <base href="Views/front-office/pages/">
    <title><?= $h($pageTitle) ?></title>
    <link rel="stylesheet" href="../../css/front-objectifs-styles.css">
</head>
<body>
    <main class="auth">
            <section class="panel auth-card" aria-labelledby="resetTitle">
                <div class="auth-brand"><img src="../../img/logo.jpeg" alt="" width="40" height="40">Yalla Quest</div>
                <div>
                    <p class="kicker">Mot de passe oublié</p>
                    <h1 id="resetTitle">Nouveau mot de passe</h1>
                </div>

                <?php if (!$tokenValide): ?>
                <div class="alert" role="alert">
                    Ce lien n'est plus valable : il a expiré, a déjà servi ou a été remplacé par une demande plus récente.
                </div>
                <p class="switch"><a href="../../../index.php?action=mdp_oublie">Faire une nouvelle demande</a></p>
                <?php else: ?>
                <div class="alert" role="alert"<?= $erreur === '' ? ' hidden' : '' ?>><?= $h($erreur) ?></div>

                <form method="post" action="../../../index.php?action=reset">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="token" value="<?= $h($token) ?>">
                    <div class="field">
                        <label for="mot_de_passe">Nouveau mot de passe</label>
                        <input class="input" type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
                               required minlength="8" maxlength="64" aria-describedby="mdpAide">
                        <small id="mdpAide" class="about">8 caractères au moins, dont une lettre et un chiffre.</small>
                    </div>
                    <div class="field">
                        <label for="confirmer_mot_de_passe">Confirme le mot de passe</label>
                        <input class="input" type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe"
                               autocomplete="new-password" required minlength="8" maxlength="64">
                    </div>
                    <button type="submit" class="btn primary block">Enregistrer</button>
                </form>
                <p class="switch"><a href="../../../index.php?action=login">Retour à la connexion</a></p>
                <?php endif; ?>
            </section>
    </main>
</body>
</html>
