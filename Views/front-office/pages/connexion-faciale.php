<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

// Prepare independent facial login
header('Cache-Control: no-store');
if (AuthController::isAuthenticated()) {
    header('Location: ' . AuthController::basePath() . '/index.php?action=login');
    exit;
}
$messageFace = $_SESSION['face_message'] ?? '';
unset($_SESSION['face_message']);

$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'connexion-faciale';
$pageTitle = 'Connexion faciale · Yalla Quest';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="page-2fa">
    <main class="auth-container">
        <section class="auth-card">
            <a href="../../../index.php?action=login" class="changer-methode">
                <i class="bi bi-arrow-left"></i>
                Retour à la connexion
            </a>

            <div class="auth-card-header">
                <i class="bi bi-person-bounding-box auth-icon"></i>
                <h1 class="auth-title">Connexion par reconnaissance faciale</h1>
                <p class="auth-description">Identifiez-vous à l’aide de votre visage.</p>
            </div>

            <!-- Independent facial login -->
            <form id="login-face-form" action="../../../index.php?action=login-face"
                method="post" data-face-form>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="face_photo" value="">
                <p class="configuration-note">Votre capture sera transmise à Luxand.cloud pour vérifier votre visage. Cette connexion est réservée aux comptes membres ayant activé cette méthode.</p>
                <label class="consentement-facial">
                    <input type="checkbox" name="consentement_facial" value="1" required>
                    J’accepte le traitement de ma capture pour cette connexion.
                </label>
                <div class="camera-container">
                    <div class="camera-cadre" data-camera-placeholder>
                        <i class="bi bi-person-bounding-box"></i>
                    </div>
                    <video class="camera-apercu" autoplay playsinline muted hidden></video>
                    <canvas class="camera-apercu" hidden></canvas>
                    <p>Positionnez votre visage face à la caméra.</p>
                    <span data-camera-statut role="status">Caméra inactive</span>
                    <div class="camera-actions">
                        <button type="button" class="camera-btn" data-camera-activer>Activer la caméra</button>
                        <button type="button" class="camera-btn" data-camera-capturer hidden>Capturer</button>
                        <button type="button" class="camera-btn" data-camera-reprendre hidden>Reprendre la photo</button>
                    </div>
                </div>
                <button type="submit" class="auth-submit-btn" data-camera-valider disabled>Vérifier mon identité</button>
            </form>
            <p class="auth-message" data-camera-message role="status" hidden></p>
            <p class="auth-message" role="status" <?= $messageFace === '' ? 'hidden' : '' ?>>
                <?= htmlspecialchars($messageFace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
        </section>
    </main>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>
</html>
