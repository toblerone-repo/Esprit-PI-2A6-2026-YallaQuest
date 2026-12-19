<?php
// Darine : mot de passe oublié, demande du lien (index.php?action=mdp_oublie).
/* Vue seulement : AuthController::demanderReinitialisation(), appelé par le routeur, fournit
   $errors, $email et $demandeEnvoyee. Le message de réussite est le même que le compte existe ou non. */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=mdp_oublie');
    exit();
}

$pageTitle = 'Mot de passe oublié · Yalla Quest';
$erreur = $errors[0] ?? '';
$email = $email ?? '';
$demandeEnvoyee = !empty($demandeEnvoyee);
$h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="Views/front-office/pages/">
    <title><?= $h($pageTitle) ?></title>
    <link rel="stylesheet" href="../../css/front-objectifs-styles.css">
</head>
<body>
    <main class="auth">
            <section class="panel auth-card" aria-labelledby="oubliTitle">
                <div class="auth-brand"><img src="../../img/logo.jpeg" alt="" width="40" height="40">Yalla Quest</div>
                <div>
                    <p class="kicker">Pas de panique</p>
                    <h1 id="oubliTitle">Mot de passe oublié</h1>
                    <p class="about">Saisis l'e-mail de ton compte : on t'envoie un lien pour choisir un nouveau mot de passe.</p>
                </div>

                <?php if ($demandeEnvoyee): ?>
                <div class="alert success" role="status">
                    Si un compte existe avec cette adresse, un e-mail vient d'être envoyé.
                    Le lien est valable 30 minutes. Pense à regarder dans les spams.
                </div>
                <?php else: ?>
                <div class="alert" role="alert"<?= $erreur === '' ? ' hidden' : '' ?>><?= $h($erreur) ?></div>

                <form method="post" action="../../../index.php?action=mdp_oublie">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <div class="field">
                        <label for="email">E-mail</label>
                        <input class="input" type="email" id="email" name="email" autocomplete="email" required maxlength="254" value="<?= $h($email) ?>">
                    </div>
                    <button type="submit" class="btn primary block">Envoyer le lien</button>
                </form>
                <?php endif; ?>

                <p class="switch"><a href="../../../index.php?action=login">Retour à la connexion</a></p>
            </section>
    </main>
</body>
</html>
