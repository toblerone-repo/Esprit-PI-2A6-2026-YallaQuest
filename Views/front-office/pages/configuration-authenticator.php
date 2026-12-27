<?php
// Dorra : activation de Microsoft Authenticator depuis le profil (QR code, puis premier code).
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

AuthController::requireAuth();
header('Cache-Control: no-store');

$authTotp = new AuthController();
$configurationTotp = $authTotp->prepareAuthenticatorSetup();
$messageTotp = $_SESSION['totp_setup_message'] ?? $configurationTotp['error'] ?? '';
unset($_SESSION['totp_setup_message']);

$pageTitle = 'Configurer Microsoft Authenticator · Yalla Quest';
$portailSur = 'Profil · Sécurité du compte';
$portailTitre = 'Microsoft Authenticator';
$portailTitreId = 'configTotpTitre';
$portailSous = 'Associe ton compte à ton application d’authentification.';
$portailSecurite = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="configTotpTitre">
                    <a href="page-profil.php#securite-compte" class="yq-p-retour"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Retour au profil</a>
                    <?php if (!$configurationTotp['enabled'] && $configurationTotp['qr'] !== null): ?>
                    <ol class="yq-p-etapes">
                        <li>Ouvre Microsoft Authenticator sur ton téléphone.</li>
                        <li>Ajoute un compte et scanne le QR code.</li>
                        <li>Saisis le code à 6 chiffres affiché dans l’application.</li>
                    </ol>
                    <div class="yq-p-qr">
                        <img src="<?= $h($configurationTotp['qr']) ?>" alt="QR code à scanner avec Microsoft Authenticator" width="200" height="200">
                    </div>
                    <form id="configuration-authenticator-form" class="yq-p-form verification-form" action="../../../index.php?action=configure-authenticator" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <div class="yq-p-code code-inputs">
                            <input type="text" name="code[]" aria-label="Chiffre 1 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" autocomplete="one-time-code">
                            <input type="text" name="code[]" aria-label="Chiffre 2 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                            <input type="text" name="code[]" aria-label="Chiffre 3 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                            <input type="text" name="code[]" aria-label="Chiffre 4 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                            <input type="text" name="code[]" aria-label="Chiffre 5 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                            <input type="text" name="code[]" aria-label="Chiffre 6 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        </div>
                        <button type="submit" class="yq-p-bouton auth-submit-btn" disabled><span>Activer Microsoft Authenticator</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <?php elseif ($configurationTotp['enabled']): ?>
                    <p class="yq-p-annonce yq-p-annonce--ok yq-p-annonce--seule">Microsoft Authenticator est déjà configuré.</p>
                    <?php endif; ?>
                    <p class="yq-p-message" data-code-message role="status"<?= $messageTotp === '' ? ' hidden' : '' ?>><?= $h($messageTotp) ?></p>
                </section>
<?php
$portailScripts = ['../../js/profil.js'];
require __DIR__ . '/../includes/portail-bas.php';
