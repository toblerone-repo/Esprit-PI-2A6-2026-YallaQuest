<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'seconde-auth';
if (
    in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

AuthController::requirePendingAuth();

// Retrieve the pending user's Authenticator status
header('Cache-Control: no-store');
$authTotp = new AuthController();
$authenticatorConfigure = $authTotp->isAuthenticatorEnabled((int) $_SESSION['pending_user_id']);
$authenticatorMessage = $_SESSION['totp_login_message'] ?? '';
unset($_SESSION['totp_login_message']);

?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <?php
    $pageTitle = 'Double Authentification · Yalla Quest';
    require_once __DIR__ . '/../includes/head.php';
    ?>
</head>

<body class="page-2fa">
    <main class="auth-container">
        <section class="auth-card">
            <div class="auth-card-header">
                <i class="bi bi-shield-check auth-icon"></i>
                <h1 class="auth-title">Double Authentification</h1>
                <p class="auth-description">Choisissez votre méthode de vérification.</p>
            </div>

            <div class="auth-methodes">
                <form action="../../../index.php?action=send-email-code" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button type="submit" class="auth-methode">
                        <i class="bi bi-envelope methode-icon"></i>
                        <span class="methode-infos">
                            <span class="methode-titre">
                                Vérification par e-mail
                            </span>
                        </span>
                        <i class="bi bi-chevron-right methode-arrow"></i>
                    </button>
                </form>

                <!-- Microsoft Authenticator login option -->
                <form action="verification-authenticator.php" method="get">
                    <button type="submit" class="auth-methode"<?= !$authenticatorConfigure ? ' disabled' : '' ?>>
                        <i class="bi bi-phone methode-icon"></i>
                        <span class="methode-infos">
                            <span class="methode-titre">
                                Microsoft Authenticator
                            </span>
                            <span class="methode-statut">
                                <?= $authenticatorConfigure ? 'Activé' : 'Non configuré' ?>
                            </span>
                        </span>
                        <i class="bi <?= $authenticatorConfigure ? 'bi-chevron-right' : 'bi-lock' ?> methode-arrow"></i>
                    </button>
                </form>
            </div>

            <!-- Authenticator status message -->
            <?php if ($authenticatorMessage !== ''): ?>
                <p class="auth-message" role="status">
                    <?= htmlspecialchars($authenticatorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form action="../../../index.php?action=logout"
                method="post" class="auth-back-link">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                <button type="submit" class="auth-back-link" style="background: transparent; border: none; cursor: pointer; padding: 0;">
                    Retour à la connexion
                </button>

            </form>

        </section>
    </main>
</body>

</html>
