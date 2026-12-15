<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
AuthController::requireAuth();

// Prepare facial enrollment status
header('Cache-Control: no-store');
$authFace = new AuthController();
$faceConfigure = $authFace->isFaceEnabled((int) $_SESSION['user_id']);
$faceAutorisee = in_array($_SESSION['role'] ?? '', ['user', 'admin'], true);
$messageFace = $_SESSION['face_message'] ?? '';
unset($_SESSION['face_message']);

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

            <!-- Facial enrollment -->
            <?php if ($faceConfigure): ?>
                <p class="auth-message">La reconnaissance faciale est déjà configurée.</p>
            <?php elseif (!$faceAutorisee): ?>
                <p class="auth-message">Configuration réservée aux comptes membres et administrateurs.</p>
            <?php else: ?>
                <form id="configuration-face-form" action="../../../index.php?action=configure-face"
                    method="post" data-face-form>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="face_photo" value="">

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
                        <p class="configuration-note">Votre capture sera transmise à Luxand.cloud pour vérifier la présence d'un visage réel et enregistrer une référence biométrique. YallaQuest ne conserve que l'identifiant de cette référence. Cette méthode facultative peut être désactivée depuis votre profil. Vous pouvez continuer à utiliser la connexion habituelle.</p>
                        <label class="consentement-facial">
                            <input type="checkbox" name="consentement_facial" value="1" required>
                            J’accepte le traitement de ma capture par Luxand.cloud et l’enregistrement de ma référence biométrique pour la connexion faciale.
                        </label>
                        <button type="submit" class="auth-submit-btn" data-camera-valider disabled>Activer la reconnaissance faciale</button>
                    </div>
                </form>
                <p class="auth-message" data-camera-message role="status" hidden></p>
            <?php endif; ?>
            <p class="auth-message" role="status" <?= $messageFace === '' ? 'hidden' : '' ?>>
                <?= htmlspecialchars($messageFace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
        </section>
    </main>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
    <script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/profil.js"></script>
</body>
</html>
