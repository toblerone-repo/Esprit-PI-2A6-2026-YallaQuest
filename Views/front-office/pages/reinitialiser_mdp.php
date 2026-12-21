<?php
// Darine : mot de passe oublié, choix du nouveau mot de passe (index.php?action=reset&token=...).
/* Vue seulement : le routeur fournit $token, $tokenValide et $errors
   (AuthController::verifierTokenReinitialisation / reinitialiserMotDePasse).
   Mise en page : celle du portail (includes/portail-haut.php), comme la connexion. */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));

if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=mdp_oublie');
    exit();
}

$erreur = $errors[0] ?? '';
$token = $token ?? '';
$tokenValide = !empty($tokenValide);

$pageTitle = 'Nouveau mot de passe · Yalla Quest';
$portailSur = 'YallaQuest · Mot de passe oublié';
$portailTitre = 'Nouveau mot de passe';
$portailTitreId = 'resetTitle';
$portailRouteur = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="resetTitle">
                    <?php if (!$tokenValide): ?>
                    <p class="yq-p-erreur" role="alert">
                        Ce lien n'est plus valable : il a expiré, a déjà servi ou a été remplacé par une demande plus récente.
                    </p>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas"><a href="../../../index.php?action=mdp_oublie">Faire une nouvelle demande</a></p>
                    <?php else: ?>
                    <form class="yq-p-form" data-erreur="resetErreur" method="post" action="../../../index.php?action=reset">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="token" value="<?= $h($token) ?>">
                        <div class="yq-p-champ">
                            <label for="mot_de_passe">Nouveau mot de passe</label>
                            <div class="yq-p-mdp">
                                <input class="yq-p-input" type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password"
                                       required minlength="8" maxlength="64" aria-describedby="mdpAide">
                                <button type="button" class="yq-p-oeil" aria-controls="mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="yq-p-barre" d="M4 4l16 16"/></svg></button>
                            </div>
                            <span id="mdpAide" class="yq-p-aide">8 caractères au moins, dont une lettre et un chiffre.</span>
                        </div>
                        <div class="yq-p-champ">
                            <label for="confirmer_mot_de_passe">Confirme le mot de passe</label>
                            <div class="yq-p-mdp">
                                <input class="yq-p-input" type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe"
                                       autocomplete="new-password" required minlength="8" maxlength="64">
                                <button type="button" class="yq-p-oeil" aria-controls="confirmer_mot_de_passe" aria-pressed="false" aria-label="Afficher le mot de passe" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="yq-p-barre" d="M4 4l16 16"/></svg></button>
                            </div>
                        </div>
                        <div id="resetErreur" class="yq-p-erreur" role="alert"<?= $erreur === '' ? ' hidden' : '' ?>><?= $h($erreur) ?></div>
                        <button type="submit" class="yq-p-bouton"><span>Enregistrer</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas"><a href="../../../index.php?action=login">Retour à la connexion</a></p>
                    <?php endif; ?>
                </section>
<?php require __DIR__ . '/../includes/portail-bas.php'; ?>
