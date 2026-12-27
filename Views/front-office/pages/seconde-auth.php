<?php
<<<<<<< HEAD
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'seconde-auth';
if (
    in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
) {
=======
// Dorra : deuxième vérification après le mot de passe : choix de la méthode (e-mail ou Microsoft Authenticator).
/* Intégration : mise en page du portail (includes/portail-haut.php), comme la connexion ;
   les classes et attributs data-* utilisés par profil.js (Dorra) sont conservés. */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
>>>>>>> origin/main
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

AuthController::requirePendingAuth();
header('Cache-Control: no-store');

$authTotp = new AuthController();
$authenticatorConfigure = $authTotp->isAuthenticatorEnabled((int) $_SESSION['pending_user_id']);
$authenticatorMessage = $_SESSION['totp_login_message'] ?? '';
unset($_SESSION['totp_login_message']);

$pageTitle = 'Double authentification · Yalla Quest';
$portailSur = 'YallaQuest · Sécurité';
$portailTitre = 'Double authentification';
$portailTitreId = 'secondeTitre';
$portailSous = 'Choisis comment confirmer que c\'est bien toi.';
$portailSecurite = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="secondeTitre">
                    <div class="yq-p-methodes">
                        <form action="../../../index.php?action=send-email-code" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <button type="submit" class="yq-p-methode">
                                <span class="yq-p-methode-icone"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
                                <span class="yq-p-methode-texte">
                                    <span class="yq-p-methode-titre">Vérification par e-mail</span>
                                    <span class="yq-p-methode-statut">Code à 6 chiffres</span>
                                </span>
                                <span class="yq-p-methode-fleche" aria-hidden="true">→</span>
                            </button>
                        </form>

                        <!-- Microsoft Authenticator : seulement s'il a été activé dans le profil -->
                        <form action="verification-authenticator.php" method="get">
                            <button type="submit" class="yq-p-methode"<?= !$authenticatorConfigure ? ' disabled' : '' ?>>
                                <span class="yq-p-methode-icone"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg></span>
                                <span class="yq-p-methode-texte">
                                    <span class="yq-p-methode-titre">Microsoft Authenticator</span>
                                    <span class="yq-p-methode-statut"><?= $authenticatorConfigure ? 'Activé' : 'Non configuré' ?></span>
                                </span>
                                <span class="yq-p-methode-fleche" aria-hidden="true"><?= $authenticatorConfigure ? '→' : '' ?></span>
                            </button>
                        </form>
                    </div>

                    <?php if ($authenticatorMessage !== ''): ?>
                    <p class="yq-p-message" role="status"><?= $h($authenticatorMessage) ?></p>
                    <?php endif; ?>

                    <hr class="yq-p-filet">
                    <div class="yq-p-bas">
                        <form action="../../../index.php?action=logout" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <button type="submit" class="yq-p-lien-bouton">Retour à la connexion</button>
                        </form>
                    </div>
                </section>
<?php
$portailScripts = ['../../js/profil.js'];
require __DIR__ . '/../includes/portail-bas.php';
