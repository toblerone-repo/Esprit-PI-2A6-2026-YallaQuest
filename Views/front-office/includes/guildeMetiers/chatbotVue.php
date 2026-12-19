<?php
// Guildes · vue du chatbot : l'assistant est un totem 3D (au choix parmi six). Bouton flottant et fenêtre de discussion.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
$suggestions = $maGuilde
    ? ['Sur quoi dois-je voter ?', 'Combien d’XP manque-t-il pour le prochain niveau ?', 'Quels sont les prochains événements ?']
    : ['Quelle guilde me conseilles-tu ?', 'Comment rejoindre une guilde ?', 'Quelles guildes existent ?'];
$totemMembre = (new GuildeChatbotC())->totemDuMembre((int) ($_SESSION['user_id'] ?? 0));
$totems = [];
foreach (GuildeChatbotC::TOTEMS as $cle => [$nomT, $roleT, , $salut, $attente, $couleur]) {
    $totems[$cle] = ['nom' => $nomT, 'role' => $roleT, 'salut' => str_replace('{nom}', $monNom, $salut), 'attente' => $attente, 'couleur' => $couleur,
        'image' => "../../img/guildeTotems/$cle.webp", 'modele' => "../../models/totems/$cle.glb"];
}
$t = $totems[$totemMembre];
?>
<button type="button" class="gchat-bouton" id="gchat-bouton" aria-expanded="false" aria-controls="gchat">
  <span class="gchat-bouton-socle" aria-hidden="true"><img id="gchat-bouton-img" src="<?= $e($t['image']) ?>" alt="" width="128" height="128"></span>
  <span class="gchat-bouton-texte"><span class="gchat-bouton-petit">Assistant · Guildes</span> <span id="gchat-bouton-nom"><?= $e($t['nom']) ?></span></span>
</button>
<section class="panel gchat" id="gchat" role="dialog" aria-labelledby="gchat-titre" data-etat="ecoute" data-csrf="<?= $e($csrfToken) ?>"
         data-totem="<?= $e($totemMembre) ?>" data-totem-membre="<?= $e($totemMembre) ?>" data-module="../../lib/model-viewer/model-viewer.min.js" data-lenis-prevent hidden>
  <script type="application/json" id="gchat-totems"><?= json_encode($totems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <header class="gchat-scene">
    <div class="gchat-socle" aria-hidden="true"><div class="gchat-modele" id="gchat-modele"></div></div>
    <div class="gchat-identite">
      <p class="gchat-kicker">Ton totem-guide</p>
      <h2 id="gchat-titre"><?= $e($t['nom']) ?></h2>
      <p class="gchat-role" id="gchat-role"><?= $e($t['role']) ?></p>
      <p class="gchat-statut" id="gchat-statut" aria-live="polite"><span class="gchat-point" aria-hidden="true"></span><span id="gchat-statut-texte">t’écoute</span></p>
    </div>
    <div class="gchat-actions">
      <button type="button" class="btn gchat-changer" id="gchat-changer" aria-expanded="false" aria-controls="gchat-choix">Changer</button>
      <button type="button" class="btn" id="gchat-fermer" aria-label="Fermer l’assistant">✕</button>
    </div>
  </header>
  <div class="gchat-choix" id="gchat-choix" role="radiogroup" aria-label="Choisir son totem-guide" hidden>
    <?php foreach ($totems as $cle => $x): ?>
    <button type="button" role="radio" class="gchat-carte" style="--totem: <?= $e($x['couleur']) ?>" data-totem="<?= $e($cle) ?>" aria-checked="<?= $cle === $totemMembre ? 'true' : 'false' ?>">
      <img src="<?= $e($x['image']) ?>" alt="" width="64" height="64" loading="lazy">
      <strong><?= $e($x['nom']) ?></strong><span><?= $e($x['role']) ?><?= $cle === $totemMembre && $cle !== GuildeChatbotC::TOTEM_DEFAUT ? ' · ton totem' : '' ?></span>
    </button>
    <?php endforeach; ?>
  </div>
  <div class="gchat-fil" id="gchat-fil" role="log" aria-live="polite" tabindex="0">
    <div class="chips" id="gchat-suggestions"><?php foreach ($suggestions as $s): ?><button type="button" class="chip"><?= $e($s) ?></button><?php endforeach; ?></div>
  </div>
  <form id="gchat-form">
    <label class="sr" for="gchat-question">Votre question</label>
    <input class="input" id="gchat-question" maxlength="<?= GuildeChatbotC::QUESTION_MAX ?>" autocomplete="off" placeholder="Votre question…" required>
    <button class="btn primary" type="submit">Envoyer</button>
  </form>
  <p class="hint">Réponses générées par une IA : elle peut se tromper.</p>
</section>
