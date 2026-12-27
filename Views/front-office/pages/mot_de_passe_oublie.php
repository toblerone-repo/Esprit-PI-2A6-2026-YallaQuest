<?php
// Darine : mot de passe oublié, demande du lien (index.php?action=mdp_oublie).
/* Vue seulement : AuthController::demanderReinitialisation(), appelé par le routeur, fournit
   $errors, $email et $demandeEnvoyee. Le message de réussite est le même que le compte existe ou non.
   Mise en page : celle du portail (includes/portail-haut.php), comme la connexion. */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));

if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=mdp_oublie');
    exit();
}

$erreur = $errors[0] ?? '';
$email = $email ?? '';
$demandeEnvoyee = !empty($demandeEnvoyee);

$pageTitle = 'Mot de passe oublié · Yalla Quest';
$portailSur = 'YallaQuest · Pas de panique';
$portailTitre = 'Mot de passe oublié';
$portailTitreId = 'oubliTitle';
$portailSous = "Saisis l'e-mail de ton compte : on t'envoie un lien pour choisir un nouveau mot de passe.";
$portailRouteur = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="oubliTitle">
                    <?php if ($demandeEnvoyee): ?>
                    <p class="yq-p-annonce yq-p-annonce--ok yq-p-annonce--seule" role="status">
                        Si un compte existe avec cette adresse, un e-mail vient d'être envoyé.
                        Le lien est valable 30 minutes. Pense à regarder dans les spams.
                    </p>
                    <?php else: ?>
                    <form class="yq-p-form" data-erreur="oubliErreur" method="post" action="../../../index.php?action=mdp_oublie">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <div class="yq-p-champ">
                            <label for="email">E-mail</label>
                            <input class="yq-p-input" type="email" id="email" name="email" autocomplete="email" placeholder="yassine@esprit.tn" required maxlength="254" value="<?= $h($email) ?>">
                        </div>
                        <div id="oubliErreur" class="yq-p-erreur" role="alert"<?= $erreur === '' ? ' hidden' : '' ?>><?= $h($erreur) ?></div>
                        <button type="submit" class="yq-p-bouton"><span>Envoyer le lien</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <?php endif; ?>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas"><a href="../../../index.php?action=login">Retour à la connexion</a></p>
                </section>
<?php require __DIR__ . '/../includes/portail-bas.php'; ?>
