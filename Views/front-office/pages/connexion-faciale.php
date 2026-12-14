<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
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

            <!-- Aperçu vidéo et capture locale, sans envoi au serveur. -->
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

            <button type="button" class="auth-submit-btn" data-camera-valider disabled>Vérifier mon identité</button>
            <p class="auth-message" data-camera-message role="status" hidden></p>
        </section>
    </main>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>
</html>
