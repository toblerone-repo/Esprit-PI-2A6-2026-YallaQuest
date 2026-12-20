<?php
// Dorra : deuxième vérification par Microsoft Authenticator.
/* Intégration : mise en page du portail (includes/portail-haut.php), comme la connexion ;
   les classes et attributs data-* utilisés par profil.js (Dorra) sont conservés. */
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

AuthController::requirePendingAuth();
header('Cache-Control: no-store');

$authTotp = new AuthController();
if (!$authTotp->isAuthenticatorEnabled((int) $_SESSION['pending_user_id'])) {
    $_SESSION['totp_login_message'] = 'Microsoft Authenticator n’est pas configuré pour ce compte.';
    header('Location: seconde-auth.php', true, 303);
    exit;
}
$messageTotp = $_SESSION['totp_login_message'] ?? '';
unset($_SESSION['totp_login_message']);

$pageTitle = 'Microsoft Authenticator · Yalla Quest';
$portailSur = 'YallaQuest · Sécurité';
$portailTitre = 'Microsoft Authenticator';
$portailTitreId = 'totpTitre';
$portailSous = 'Saisis le code à 6 chiffres affiché dans ton application.';
$portailSecurite = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="totpTitre">
                    <a href="seconde-auth.php" class="yq-p-retour"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Changer de méthode</a>
                    <form id="verification-authenticator-form" class="yq-p-form verification-form" action="../../../index.php?action=verify-authenticator-code" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <div class="yq-p-code code-inputs">
                            <input type="text" name="code[]" aria-label="Chiffre 1 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" autocomplete="one-time-code" required>
                            <input type="text" name="code[]" aria-label="Chiffre 2 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 3 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 4 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 5 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 6 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                        </div>
                        <button type="submit" class="yq-p-bouton auth-submit-btn" disabled><span>Vérifier le code</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <p class="yq-p-message" data-code-message role="status"<?= $messageTotp === '' ? ' hidden' : '' ?>><?= $h($messageTotp) ?></p>
                </section>
<?php
$portailScripts = ['../../js/profil.js'];
require __DIR__ . '/../includes/portail-bas.php';
