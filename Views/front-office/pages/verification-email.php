<?php
// Dorra : deuxième vérification par code envoyé par e-mail (5 minutes, 5 essais, renvoi après 60 s).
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

AuthController::requirePendingAuth();
header('Cache-Control: no-store');

$messageEmail = $_SESSION['email_message'] ?? '';
unset($_SESSION['email_message']);
$delaiRenvoi = max(0, 60 - (time() - ($_SESSION['email_last_send'] ?? 0)));

$pageTitle = 'Vérification par e-mail · Yalla Quest';
$portailSur = 'YallaQuest · Sécurité';
$portailTitre = 'Code par e-mail';
$portailTitreId = 'emailTitre';
$portailSous = 'Saisis le code à 6 chiffres envoyé à ton adresse e-mail.';
$portailSecurite = true;
require __DIR__ . '/../includes/portail-haut.php';
?>
                <section class="yq-p-panneau" aria-labelledby="emailTitre">
                    <a href="seconde-auth.php" class="yq-p-retour"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Changer de méthode</a>
                    <form id="verification-email-form" class="yq-p-form verification-form" action="../../../index.php?action=verify-email-code" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <div class="yq-p-code code-inputs">
                            <input type="text" name="code[]" aria-label="Chiffre 1 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" autocomplete="one-time-code" required>
                            <input type="text" name="code[]" aria-label="Chiffre 2 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 3 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 4 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 5 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                            <input type="text" name="code[]" aria-label="Chiffre 6 sur 6" class="code-input" inputmode="numeric" maxlength="1" pattern="[0-9]" required>
                        </div>
                        <button type="submit" class="yq-p-bouton auth-submit-btn" disabled><span>Vérifier le code</span><span class="yq-p-fleche" aria-hidden="true">→</span><span class="yq-p-roue" aria-hidden="true"></span></button>
                    </form>
                    <p class="yq-p-message" data-code-message role="status"<?= $messageEmail === '' ? ' hidden' : '' ?>><?= $h($messageEmail) ?></p>

                    <hr class="yq-p-filet">
                    <div class="yq-p-bas">Rien reçu ? Regarde dans les spams, ou
                        <form action="../../../index.php?action=send-email-code" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <button type="submit" class="yq-p-lien-bouton renvoyer-code" data-delai="<?= (int) $delaiRenvoi ?>"<?= $delaiRenvoi > 0 ? ' disabled' : '' ?>>Renvoyer le code</button>
                        </form>
                    </div>
                </section>
<?php
$portailScripts = ['../../js/profil.js'];
require __DIR__ . '/../includes/portail-bas.php';
