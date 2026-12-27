<?php
// Connexion Google / GitHub / Microsoft : dernière étape de l'inscription (choix du pseudo, et de l'e-mail
// si le fournisseur n'en a pas transmis de vérifié). Vue seulement : le routeur fournit $oauthComplete
// (OAuthController::handleCompleteAction). Mise en page : celle du portail, comme la connexion.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));

if (!defined('YQ_ROUTEUR')) {
    header('Location: ../../../index.php?action=oauth-complete');
    exit();
}

$donnees = is_array($oauthComplete ?? null) ? $oauthComplete : [];
$fournisseurs = ['google' => 'Google', 'github' => 'GitHub', 'microsoft' => 'Microsoft'];
$fournisseur = $fournisseurs[(string) ($donnees['provider'] ?? '')] ?? 'ton compte';
$pseudo = (string) ($donnees['pseudo'] ?? '');
$email = (string) ($donnees['email'] ?? '');
$besoinEmail = !empty($donnees['needsEmail']);
$erreurs = is_array($donnees['errors'] ?? null) ? $donnees['errors'] : [];

$pageTitle = 'Choisis ton pseudo · Yalla Quest';
$portailSur = 'YallaQuest · Inscription via ' . $fournisseur;
$portailTitre = 'Choisis ton pseudo';
$portailTitreId = 'oauthCompleteTitle';
$portailSous = 'Dernière étape avant de commencer ta quête.';
$portailRouteur = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="oauthCompleteTitle">
                    <form class="yq-p-form" data-erreur="oauthCompleteError" method="post" action="../../../index.php?action=oauth-complete" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <?php if ($besoinEmail): ?>
                        <div class="yq-p-champ">
                            <label for="email">E-mail</label>
                            <input class="yq-p-input" type="email" id="email" name="email" autocomplete="email" placeholder="yassine@esprit.tn" required aria-describedby="emailHint" value="<?= $h($email) ?>">
                            <span class="yq-p-aide" id="emailHint"><?= $h($fournisseur) ?> n'a pas partagé d'adresse e-mail vérifiée.</span>
                        </div>
                        <?php endif; ?>
                        <div class="yq-p-champ">
                            <label for="pseudo">Pseudo de quête</label>
                            <input class="yq-p-input" type="text" id="pseudo" name="pseudo" autocomplete="nickname" placeholder="YassineLeLynx" required aria-describedby="pseudoHint" value="<?= $h($pseudo) ?>">
                            <span class="yq-p-aide" id="pseudoHint">Visible par les autres aventuriers. 3 à 50 caractères : lettres, chiffres, _ ou -.</span>
                        </div>
                        <div id="oauthCompleteError" class="yq-p-erreur" role="alert"<?= $erreurs === [] ? ' hidden' : '' ?>><?= $h((string) ($erreurs[0] ?? '')) ?></div>
                        <button type="submit" class="yq-p-bouton"><span>Finaliser mon compte</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <hr class="yq-p-filet">
                    <p class="yq-p-bas"><a href="../../../index.php?action=login">Retour à la connexion</a></p>
                </section>
<?php require __DIR__ . '/../includes/portail-bas.php'; ?>
