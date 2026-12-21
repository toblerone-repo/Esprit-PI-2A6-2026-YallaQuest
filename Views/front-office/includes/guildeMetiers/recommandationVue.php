<?php
// Guildes · vue du métier 2 : guildes recommandées et préférences du joueur.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['preferences' => $pref, 'guildes' => $recos, 'candidatures' => $mes] = $recommandation;
// Raisons du score, lues dans les critères déjà calculés (1 = critère rempli, null = inconnu).
$raisons = static function (array $c): array {
    $r = [];
    if (($c['langue'] ?? null) === 1) { $r[] = 'Même langue'; }
    if (($c['niveau'] ?? null) !== null && $c['niveau'] >= 0.6) { $r[] = 'Niveau proche'; }
    if (($c['interets'] ?? null) !== null && $c['interets'] > 0) { $r[] = 'Intérêts communs'; }
    if (($c['activite'] ?? 0) >= 0.5) { $r[] = 'Guilde active'; }
    if (($c['places'] ?? 0) >= 0.3) { $r[] = 'Places libres'; }
    return $r;
};
?>
    <section class="yq-view<?= $vueParDefaut === 'recommandations' ? ' yq-default' : '' ?>" id="recommandations">
      <?php $enteteMetier('recommandations', 'Guildes recommandées pour toi', 'Choisies selon ta langue, ton niveau, tes intérêts, leur activité et leurs places.'); ?>
      <div class="g-grille">
        <section class="g-principal">
          <?php if (!$recos): ?><div class="g-vide"><p>Aucune guilde avec des places libres.</p><a class="btn primary" href="#creer-guilde">Créer une guilde</a></div><?php endif; ?>
          <?php if ($recos): ?><h2 class="sr">Guildes recommandées pour toi</h2><?php endif; ?>
          <div class="g-cartes g-cartes--deux">
          <?php foreach ($recos as $r): $id = (int) $r['id_guilde']; ?>
          <article class="g-gcarte greco" aria-labelledby="reco-<?= $id ?>">
            <div class="g-gcarte-tete"><?= $blason($id) ?><div class="g-gcarte-titre"><h3 id="reco-<?= $id ?>"><a class="g-lien-carte" href="#g<?= $id ?>"><?= $e($r['nom']) ?></a></h3><span class="g-badge g-badge--or">Pour toi</span></div></div>
            <?php if ((string) $r['description'] !== ''): ?><p class="g-gcarte-desc"><?= $e((string) $r['description']) ?></p><?php endif; ?>
            <div class="g-capacite g-capacite--or"><span><b><?= $r['score'] ?> %</b> compatible</span><span class="g-barre g-barre--or"><i data-w="<?= $r['score'] ?>" style="width:<?= $r['score'] ?>%"></i></span></div>
            <p class="g-gcarte-meta">Niveau <?= $r['niveau'] ?> · <?= $r['nb_membres'] ?> / <?= $r['capacite'] ?> membres</p>
            <?php $rs = $raisons($r['criteres'] ?? []); if ($rs): ?><p class="g-puces"><?php foreach ($rs as $x): ?><span class="g-badge"><?= $e($x) ?></span><?php endforeach; ?></p><?php endif; ?>
            <div class="g-gcarte-actions row-actions"><a class="btn" href="#g<?= $id ?>">Voir</a><?php $boutonRejoindre(['id_guilde' => $id, 'nb_membres' => $r['nb_membres']], 'btn primary'); ?></div>
          </article>
          <?php endforeach; ?>
          </div>
        </section>
        <aside class="g-cote">
          <section class="g-panneau" aria-labelledby="h-pref"><h2 id="h-pref" class="g-panneau-titre">Mes préférences</h2>
            <form class="gform" method="post" action="guildes.php#recommandations">
              <?php $champsForm('recommandation', 'joueur'); ?>
              <div class="field"><label for="pref-langue">Langue</label><select class="input" id="pref-langue" name="langue"><option value="">Non précisée</option>
                <?php foreach (GuildeRecommandationC::LANGUES as $k => $l): ?><option value="<?= $k ?>"<?= $pref['langue'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select></div>
              <fieldset class="field gchoix"><legend>Centres d’intérêt</legend>
                <?php foreach ($categories as $c): ?><label><input type="checkbox" name="interets[]" value="<?= (int) $c['id_categorie'] ?>"<?= in_array((int) $c['id_categorie'], $pref['interets'], true) ? ' checked' : '' ?>> <?= $e($c['nom']) ?></label><?php endforeach; ?></fieldset>
              <div class="gform-actions"><button class="btn primary" type="submit">Enregistrer</button></div>
            </form></section>
          <?php if ($mes): ?>
          <section class="g-panneau" aria-labelledby="h-mes-cand"><h2 id="h-mes-cand" class="g-panneau-titre">Mes candidatures</h2><ul class="g-liste">
            <?php foreach ($mes as $c): ?><li class="g-ligne"><span class="who"><strong><?= $e($c['nom']) ?></strong><span><?= $e($dateHeureFr($c['date_candidature'])) ?></span></span><span class="g-badge<?= ['en_attente' => ' g-badge--lilas', 'acceptee' => ' g-badge--sauge', 'refusee' => ' g-badge--rose', 'annulee' => ''][$c['statut']] ?>"><?= $e(['en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée', 'annulee' => 'Annulée'][$c['statut']]) ?></span></li><?php endforeach; ?>
          </ul></section>
          <?php endif; ?>
        </aside>
      </div>
    </section>
