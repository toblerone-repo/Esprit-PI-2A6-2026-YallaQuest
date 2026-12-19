<?php
// Guildes · affichage des métiers : onglets de « Ma guilde » et une vue par métier.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
// En-tête commun aux vues des métiers : sous-barre, en-tête compact (blason de ma guilde), onglets.
$enteteMetier = static function (string $route, string $titre, string $texte) use ($e, $nav, $kicker, $idG, $maGuilde, $onglets, $blason): void { ?>
      <?php $nav($maGuilde ? 'g' . $idG : $route); ?>
      <header class="g-entete g-entete--metier">
        <div class="g-entete-ident">
          <?php if ($maGuilde) { echo $blason((int) $idG, 'md'); } ?>
          <div class="g-entete-texte"><p class="g-surtitre"><?= $e($kicker) ?><?= $maGuilde ? ' · ' . $e($maGuilde['nom']) : '' ?></p><h1><?= $e($titre) ?></h1><p class="g-entete-phrase"><?= $e($texte) ?></p></div>
        </div>
      </header>
      <?php $onglets($route);
};
if ($maGuilde && $monRole !== null) {
    require __DIR__ . '/niveauXpVue.php';
    require __DIR__ . '/classementVue.php';
    require __DIR__ . '/evenementVue.php';
    require __DIR__ . '/inactiviteVue.php';
    if ($jeSuisOfficier) {
        require __DIR__ . '/candidatureOfficierVue.php';
        require __DIR__ . '/reglagesVue.php';
    }
} elseif (!$maGuilde) {
    require __DIR__ . '/recommandationVue.php';
    require __DIR__ . '/candidatureVue.php';
}
