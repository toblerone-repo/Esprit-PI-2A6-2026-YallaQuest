<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'verification-email';
if (
    in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

AuthController::requirePendingAuth();

?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <?php
    $pageTitle = 'Vérification par e-mail · Yalla Quest';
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
                <i class="bi bi-envelope auth-icon"></i>
                <h1 class="auth-title">Vérification par e-mail</h1>
                <p class="auth-description">Saisissez le code à 6 chiffres envoyé à votre adresse e-mail.</p>
            </div>

            <form method="post" class="verification-form">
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
            <p class="auth-message" data-code-message role="status" hidden></p>

            <button type="button" class="renvoyer-code">
                Renvoyer le code
            </button>
            <p class="auth-message" data-renvoi-message role="status" hidden></p>

        </section>
    </main>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>

</html>
