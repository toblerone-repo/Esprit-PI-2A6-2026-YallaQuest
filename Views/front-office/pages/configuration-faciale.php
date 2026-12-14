<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
AuthController::requireAuth();
$currentPage = 'configuration-faciale';
$pageTitle = 'Configuration de la reconnaissance faciale · Yalla Quest';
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
                <i class="bi bi-person-bounding-box auth-icon"></i>
                <h1 class="auth-title">Configurer la reconnaissance faciale</h1>
                <p class="auth-description">Enregistrez votre visage pour vous connecter sans mot de passe.</p>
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

            <div class="verification-form">
                <p class="configuration-note">Votre référence biométrique sera utilisée pour vous identifier lors de vos connexions. Vous pourrez la supprimer depuis les paramètres de votre profil.</p>
                <label class="consentement-facial">
                    <input type="checkbox" name="consentement_facial">
                    J’accepte l’enregistrement de ma référence biométrique pour la connexion faciale.
                </label>
                <button type="button" class="auth-submit-btn" data-camera-valider disabled>Activer la reconnaissance faciale</button>
            </div>
            <p class="auth-message" data-camera-message role="status" hidden></p>
        </section>
    </main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>
</html>
