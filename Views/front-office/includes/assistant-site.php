<?php
// Assistant du site : bouton flottant et fenêtre de discussion avec le totem-guide, sur les pages des sections
// (Quêtes, Journal, Smart Journal, Objectifs, Compétences, Communauté, Profil, accueil). Inclus par includes/footer.php.
// Seulement pour un membre connecté ; la page Guildes garde son propre assistant.
if (!isset($_SESSION['user_id']) || !class_exists('AuthController')) {
    return;
}
(function () {
    require_once __DIR__ . '/../../../Controllers/AssistantSiteC.php';
    $section = AssistantSiteC::sectionDePage($_SERVER['SCRIPT_NAME'] ?? '');
    if ($section === null) {
        return;
    }
    $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    [$nomSection, , $suggestions] = AssistantSiteC::SECTIONS[$section];
    try {
        $totemMembre = (new GuildeChatbotC())->totemDuMembre((int) $_SESSION['user_id']);
    } catch (Throwable $err) {
        $totemMembre = GuildeChatbotC::TOTEM_DEFAUT;
    }
    $totems = [];
    foreach (GuildeChatbotC::TOTEMS as $cle => [$nomT, $roleT, , , $attente, $couleur, $tic]) {
        $totems[$cle] = ['nom' => $nomT, 'role' => $roleT, 'couleur' => $couleur, 'attente' => $attente, 'image' => "../../img/guildeTotems/$cle.webp",
            'salut' => "$tic Je suis $nomT, ton guide. Une question sur " . ($section === 'general' ? 'YallaQuest' : 'la section ' . $nomSection) . ' ? Je te réponds avec tes propres données.'];
    }
    $t = $totems[$totemMembre];
    $version = static fn (string $f) => $f . '?v=' . (@filemtime(__DIR__ . '/../../' . $f) ?: 1);
    $nonce = $e($GLOBALS['cspNonce'] ?? '');
    $cote = '';
    ?>
<link rel="stylesheet" href="../../<?= $e($version('css/yq-assistant.css')) ?>">
<button type="button" class="yq-assist-bouton<?= $cote ?>" id="yq-assist-bouton" aria-expanded="false" aria-controls="yq-assist" aria-label="Ouvrir l’assistant : <?= $e($t['nom']) ?>">
  <img id="yq-assist-bouton-img" src="<?= $e($t['image']) ?>" alt="" width="48" height="48">
  <span class="yq-assist-bouton-texte"><span class="yq-assist-petit">Assistant · <?= $e($nomSection) ?></span> <span id="yq-assist-bouton-nom"><?= $e($t['nom']) ?></span></span>
</button>
<section class="yq-assist<?= $cote ?>" id="yq-assist" role="dialog" aria-labelledby="yq-assist-titre" data-section="<?= $e($section) ?>"
         data-csrf="<?= $e(AuthController::getCsrfToken()) ?>" data-totem="<?= $e($totemMembre) ?>" data-lenis-prevent hidden>
  <script type="application/json" id="yq-assist-totems"><?= json_encode($totems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <!-- Même fenêtre que le chatbot de la page Guildes : scène du totem, identité, « Changer » et fermer. -->
  <header class="yq-assist-scene">
    <!-- Totem en 3D (model-viewer, chargé à la première ouverture) comme sur la page Guildes ; l'image reste si la 3D ne charge pas. -->
    <div class="yq-assist-socle" aria-hidden="true"><div class="yq-assist-modele" id="yq-assist-modele"></div><img id="yq-assist-portrait" src="<?= $e($t['image']) ?>" alt="" width="170" height="170"></div>
    <div class="yq-assist-identite">
      <p class="yq-assist-kicker">Ton totem-guide · <?= $e($nomSection) ?></p>
      <h2 id="yq-assist-titre"><?= $e($t['nom']) ?></h2>
      <p class="yq-assist-role" id="yq-assist-role"><?= $e($t['role']) ?></p>
      <p class="yq-assist-statut" aria-live="polite"><span class="yq-assist-point" aria-hidden="true"></span><span id="yq-assist-statut">t’écoute</span></p>
    </div>
    <div class="yq-assist-actions">
      <button type="button" class="yq-assist-bt" id="yq-assist-changer" aria-expanded="false" aria-controls="yq-assist-choix">Changer</button>
      <button type="button" class="yq-assist-bt yq-assist-fermer" id="yq-assist-fermer" aria-label="Fermer l’assistant">✕</button>
    </div>
  </header>
  <div class="yq-assist-choix" id="yq-assist-choix" role="radiogroup" aria-label="Choisir son totem-guide" hidden>
    <?php foreach ($totems as $cle => $x): ?>
    <button type="button" role="radio" class="yq-assist-carte" style="--totem: <?= $e($x['couleur']) ?>" data-totem="<?= $e($cle) ?>" aria-checked="<?= $cle === $totemMembre ? 'true' : 'false' ?>">
      <img src="<?= $e($x['image']) ?>" alt="" width="64" height="64" loading="lazy"><strong><?= $e($x['nom']) ?></strong><span><?= $e($x['role']) ?></span>
    </button>
    <?php endforeach; ?>
  </div>
  <?php if ($section === 'objectifs'): // un seul assistant sur Objectifs : les questions et la préparation d'un objectif ?>
  <div class="yq-assist-modes" role="group" aria-label="Que veux-tu faire ?">
    <button type="button" aria-pressed="true" data-mode="questions">Questions</button>
    <button type="button" aria-pressed="false" data-mode="objectif" id="yq-assist-vers-objectif">Préparer un objectif</button>
  </div>
  <?php endif; ?>
  <div class="yq-assist-fil" id="yq-assist-fil" role="log" aria-live="polite" tabindex="0">
    <div class="yq-assist-chips" id="yq-assist-suggestions"><?php foreach ($suggestions as $s): ?><button type="button"><?= $e($s) ?></button><?php endforeach; ?></div>
  </div>
  <form class="yq-assist-form" id="yq-assist-form">
    <label class="yq-assist-sr" for="yq-assist-question">Ta question</label>
    <input id="yq-assist-question" maxlength="<?= AssistantSiteC::QUESTION_MAX ?>" autocomplete="off" placeholder="Ta question…" required>
    <button type="submit">Envoyer</button>
  </form>
  <p class="yq-assist-note">Réponses générées par une IA locale : elle peut se tromper.</p>
</section>
<script nonce="<?= $nonce ?>" src="../../<?= $e($version('js/yq-assistant.js')) ?>"></script>
<?php
})();
