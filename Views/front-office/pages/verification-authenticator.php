<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'verification-authenticator';
if (
    in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

AuthController::requirePendingAuth();

// Prepare the Authenticator verification page
header('Cache-Control: no-store');
$authTotp = new AuthController();

if (!$authTotp->isAuthenticatorEnabled((int) $_SESSION['pending_user_id'])) {
    $_SESSION['totp_login_message'] = 'Microsoft Authenticator n’est pas configuré pour ce compte.';
    header('Location: seconde-auth.php', true, 303);
    exit;
}

$messageTotp = $_SESSION['totp_login_message'] ?? '';
unset($_SESSION['totp_login_message']);

?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <?php
    $pageTitle = 'Microsoft Authenticator · Yalla Quest';
    require_once __DIR__ . '/../includes/head.php';
    ?>
</head>

<body class="page-2fa">
    <main class="auth-container">
        <section class="auth-card">
            <a href="seconde-auth.php" class="changer-methode">
                <i class="bi bi-arrow-left"></i>
                Changer de méthode
            </a>

            <div class="auth-card-header">
                <i class="bi bi-phone auth-icon"></i>
                <h1 class="auth-title">Microsoft Authenticator</h1>
                <p class="auth-description">Saisissez le code à 6 chiffres affiché dans votre application Microsoft Authenticator.</p>
            </div>


            <!-- Submit the Authenticator login code -->
            <form id="verification-authenticator-form"
                action="../../../index.php?action=verify-authenticator-code"
                method="post" class="verification-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                <div class="code-inputs">
                    <input type="text" name="code[]" aria-label="Chiffre 1 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>

                    <input type="text" name="code[]" aria-label="Chiffre 2 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>

                    <input type="text" name="code[]" aria-label="Chiffre 3 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>

                    <input type="text" name="code[]" aria-label="Chiffre 4 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>

                    <input type="text" name="code[]" aria-label="Chiffre 5 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>

                    <input type="text" name="code[]" aria-label="Chiffre 6 sur 6" class="code-input"
                        inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                </div>

                <button type="submit" class="auth-submit-btn" disabled>
                    Vérifier le code
                </button>
            </form>
            <!-- Display verification errors -->
            <p class="auth-message" data-code-message role="status"
                <?= $messageTotp === '' ? 'hidden' : '' ?>>
                <?= htmlspecialchars($messageTotp, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>

        </section>
    </main>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>

</html>
