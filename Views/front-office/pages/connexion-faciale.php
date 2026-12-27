<?php
// Dorra : connexion par reconnaissance faciale (Luxand.cloud), pour les comptes qui l'ont activée.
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

header('Cache-Control: no-store');
if (AuthController::isAuthenticated()) {
    header('Location: ' . AuthController::basePath() . '/index.php?action=login');
    exit;
}
$messageFace = $_SESSION['face_message'] ?? '';
unset($_SESSION['face_message']);

$pageTitle = 'Connexion faciale · Yalla Quest';
$portailSur = 'YallaQuest · Portail';
$portailTitre = 'Connexion faciale';
$portailTitreId = 'faceTitre';
$portailSous = 'Identifie-toi à l’aide de ton visage.';
$portailSecurite = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="faceTitre">
                    <a href="../../../index.php?action=login" class="yq-p-retour"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Retour à la connexion</a>
                    <form id="login-face-form" class="yq-p-form" action="../../../index.php?action=login-face" method="post" data-face-form>
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="face_photo" value="">
                        <p class="yq-p-note">Ta capture est transmise à Luxand.cloud pour vérifier ton visage. Cette connexion est réservée aux comptes qui ont activé cette méthode dans leur profil.</p>
                        <label class="yq-p-consentement">
                            <input type="checkbox" name="consentement_facial" value="1" required>
                            <span>J’accepte le traitement de ma capture pour cette connexion.</span>
                        </label>
                        <div class="camera-container">
                            <div class="camera-cadre" data-camera-placeholder><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/><circle cx="12" cy="10" r="3"/><path d="M7 18c.8-2.3 2.7-3.5 5-3.5s4.2 1.2 5 3.5"/></svg></div>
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
                        <button type="submit" class="yq-p-bouton auth-submit-btn" data-camera-valider disabled><span>Vérifier mon identité</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <p class="yq-p-message" data-camera-message role="status" hidden></p>
                    <p class="yq-p-message" role="status"<?= $messageFace === '' ? ' hidden' : '' ?>><?= $h($messageFace) ?></p>
                </section>
<?php
$portailScripts = ['../../js/profil.js'];
require __DIR__ . '/../includes/portail-bas.php';
