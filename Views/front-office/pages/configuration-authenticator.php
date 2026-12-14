<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
AuthController::requireAuth();

// Prepare Authenticator configuration data
header('Cache-Control: no-store');

$authTotp = new AuthController();
$configurationTotp = $authTotp->prepareAuthenticatorSetup();

$messageTotp = $_SESSION['totp_setup_message']
    ?? $configurationTotp['error']
    ?? '';

unset($_SESSION['totp_setup_message']);

$currentPage = 'configuration-authenticator';
$pageTitle = 'Configuration de Microsoft Authenticator · Yalla Quest';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="page-2fa page-configuration-auth">
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="auth-container">
        <section class="auth-card">
            <a href="page-profil.php#securite-compte" class="changer-methode">
                <i class="bi bi-arrow-left"></i>
                Retour au profil
            </a>

            <div class="auth-card-header">
                <i class="bi bi-phone auth-icon"></i>
                <h1 class="auth-title">Configurer Microsoft Authenticator</h1>
                <p class="auth-description">Associez votre compte à votre application d’authentification.</p>
            </div>

            <ol class="configuration-etapes">
                <li>Ouvrez Microsoft Authenticator sur votre téléphone.</li>
                <li>Ajoutez un compte et scannez le QR code.</li>
                <li>Saisissez le code à 6 chiffres affiché dans l’application.</li>
            </ol>

            <!-- Microsoft Authenticator configuration -->
            <?php if (!$configurationTotp['enabled'] && $configurationTotp['qr'] !== null): ?>

                <div class="qr-container">
                    <img
                        src="<?= htmlspecialchars($configurationTotp['qr'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="QR code Microsoft Authenticator"
                        width="200"
                        height="200"
                        style="background: white; padding: 10px; border-radius: 8px;"
                    >
                </div>

                <form id="configuration-authenticator-form"
                    action="../../../index.php?action=configure-authenticator"
                    method="post" class="verification-form">

                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="code-inputs">
                        <input type="text" name="code[]" aria-label="Chiffre 1 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        <input type="text" name="code[]" aria-label="Chiffre 2 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        <input type="text" name="code[]" aria-label="Chiffre 3 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        <input type="text" name="code[]" aria-label="Chiffre 4 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        <input type="text" name="code[]" aria-label="Chiffre 5 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                        <input type="text" name="code[]" aria-label="Chiffre 6 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]">
                    </div>

                    <button type="submit" class="auth-submit-btn" disabled>
                        Activer Microsoft Authenticator
                    </button>
                </form>

            <?php elseif ($configurationTotp['enabled']): ?>

                <p class="auth-message">
                    Microsoft Authenticator est déjà configuré.
                </p>

            <?php endif; ?>

            <p class="auth-message" data-code-message role="status"
                <?= $messageTotp === '' ? 'hidden' : '' ?>>
                <?= htmlspecialchars($messageTotp, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </section>
    </main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>
</html>
