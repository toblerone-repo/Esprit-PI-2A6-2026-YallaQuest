<?php
// CAPTCHA « Puzzle Slider » : bloc à inclure DANS un formulaire (connexion, inscription).
// Variables facultatives avant l'include :
//   $yqCaptchaEndpoint : adresse du routeur (par défaut, depuis Views/front-office/pages/).
// Le formulaire envoie le jeton dans le champ caché « captcha_token », vérifié côté serveur
// par CaptchaController::consumeToken(). Styles : Views/css/yq-captcha.css ; script : Views/js/yq-captcha.js.
require_once __DIR__ . '/../../../Controllers/CaptchaController.php';
if (!CaptchaController::ACTIF) {
    return;
}
$yqCaptchaEndpoint = $yqCaptchaEndpoint ?? '../../../index.php?action=captcha';
$yqCaptchaId = 'yqc-' . bin2hex(random_bytes(4));
?>
<div class="yqc" data-yq-captcha data-endpoint="<?= htmlspecialchars($yqCaptchaEndpoint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <input type="hidden" name="captcha_token" value="">

    <button type="button" class="yqc-check" aria-expanded="false" aria-controls="<?= $yqCaptchaId ?>-panneau">
        <span class="yqc-case" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path class="yqc-coche" d="M5 12.5l4.2 4.2L19 7"/></svg>
            <span class="yqc-roue"></span>
        </span>
        <span class="yqc-libelle">
            <span class="yqc-titre">Je suis un aventurier humain</span>
            <span class="yqc-etat" aria-live="polite">Résous le puzzle pour continuer</span>
        </span>
        <span class="yqc-sceau" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M9 3h4a2 2 0 0 1 2 2v1.5a2 2 0 1 0 0 4V12h1.5a2 2 0 1 1 0 4H15v3a2 2 0 0 1-2 2H9v-1.5a2 2 0 1 0-4 0V21H5a2 2 0 0 1-2-2v-4h1.5a2 2 0 1 0 0-4H3V5a2 2 0 0 1 2-2h4z"/></svg>
            <span>YQ·Guard</span>
        </span>
    </button>

    <div class="yqc-panneau" id="<?= $yqCaptchaId ?>-panneau" role="group" aria-label="Puzzle anti-robot" hidden>
        <div class="yqc-interieur">
            <div class="yqc-tete">
                <span class="yqc-consigne">Glisse la pièce à sa place</span>
                <button type="button" class="yqc-renouveler" aria-label="Nouveau puzzle" title="Nouveau puzzle">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></svg>
                </button>
            </div>
            <div class="yqc-scene">
                <img class="yqc-fond" alt="Illustration YallaQuest avec l'empreinte d'une pièce de puzzle" draggable="false">
                <img class="yqc-piece" alt="" draggable="false">
                <span class="yqc-eclat" aria-hidden="true"></span>
                <span class="yqc-chargement" aria-hidden="true"><span></span></span>
                <span class="yqc-bravo" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12.5l4.2 4.2L19 7"/></svg>
                </span>
            </div>
            <div class="yqc-piste">
                <span class="yqc-trainee"></span>
                <span class="yqc-indice">Glisse pour compléter le puzzle</span>
                <button type="button" class="yqc-poignee" role="slider" aria-label="Position de la pièce"
                        aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-valuetext="Début" disabled>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
                </button>
            </div>
            <p class="yqc-message" role="status" aria-live="polite"></p>
        </div>
    </div>
    <noscript><p class="yqc-noscript">Active JavaScript pour résoudre le puzzle anti-robot.</p></noscript>
</div>
