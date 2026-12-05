<?php
// Guildes · affichage des métiers : onglets de « Ma guilde » et une vue par métier.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
// En-tête commun aux vues des métiers (titre, navigation existante, onglets existants).
$enteteMetier = static function (string $route, string $titre, string $texte) use ($e, $nav, $kicker, $idG, $maGuilde, $onglets): void { ?>
      <div class="title-row"><div><p class="kicker"><?= $e($kicker) ?><?= $maGuilde ? ' · ' . $e($maGuilde['nom']) : '' ?></p><h1><?= $e($titre) ?></h1><p class="about"><?= $e($texte) ?></p></div></div>
      <?php $nav($maGuilde ? 'g' . $idG : $route); $onglets($route);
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
