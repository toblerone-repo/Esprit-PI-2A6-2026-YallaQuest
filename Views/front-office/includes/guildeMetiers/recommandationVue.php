<?php
// Guildes · vue du métier 2 : guildes recommandées et préférences du joueur.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['preferences' => $pref, 'guildes' => $recos, 'candidatures' => $mes] = $recommandation;
?>
    <section class="yq-view<?= $vueParDefaut === 'recommandations' ? ' yq-default' : '' ?>" id="recommandations">
      <?php $enteteMetier('recommandations', 'Guildes recommandées pour toi', 'Choisies selon votre langue, votre niveau, vos intérêts, leur activité et leurs places.'); ?>
      <div class="split">
        <section class="stack">
          <?php if (!$recos): ?><div class="empty">Aucune guilde avec des places libres.</div><?php endif; ?>
          <?php if ($recos): ?><h2 class="sr">Guildes recommandées pour toi</h2><?php endif; ?>
          <?php foreach ($recos as $r): $id = (int) $r['id_guilde']; ?>
          <div class="panel greco">
            <div class="gcell"><img src="../../img/competences/<?= $e(GuildeC::image(null, $id)) ?>" alt=""><span><a class="glink" href="#g<?= $id ?>"><strong><?= $e($r['nom']) ?></strong></a><span class="hint"><?= $e((string) $r['description']) ?></span></span></div>
            <div class="cap"><span><b><?= $r['score'] ?> % compatible</b> · niveau <?= $r['niveau'] ?> · <?= $r['nb_membres'] ?> / <?= $r['capacite'] ?> membres</span><div class="capbar"><i data-w="<?= $r['score'] ?>" style="width:<?= $r['score'] ?>%"></i></div></div>
            <div class="row-actions"><a class="btn" href="#g<?= $id ?>">Voir</a><?php $boutonRejoindre(['id_guilde' => $id, 'nb_membres' => $r['nb_membres']], 'btn primary'); ?></div>
          </div>
          <?php endforeach; ?>
        </section>
        <aside class="rail">
          <section><h2>Mes préférences</h2>
            <form class="gform panel gform-1" method="post" action="guildes.php#recommandations">
              <?php $champsForm('recommandation', 'joueur'); ?>
              <div class="field full"><label for="pref-langue">Langue</label><select class="input" id="pref-langue" name="langue"><option value="">Non précisée</option>
                <?php foreach (GuildeRecommandationC::LANGUES as $k => $l): ?><option value="<?= $k ?>"<?= $pref['langue'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select></div>
              <fieldset class="field full gchoix"><legend>Centres d’intérêt</legend>
                <?php foreach ($categories as $c): ?><label><input type="checkbox" name="interets[]" value="<?= (int) $c['id_categorie'] ?>"<?= in_array((int) $c['id_categorie'], $pref['interets'], true) ? ' checked' : '' ?>> <?= $e($c['nom']) ?></label><?php endforeach; ?></fieldset>
              <div class="gform-actions full"><button class="btn primary" type="submit">Enregistrer</button></div>
            </form></section>
          <?php if ($mes): ?>
          <section><h2>Mes candidatures</h2><div class="panel yq-st-2"><div class="rows">
            <?php foreach ($mes as $c): ?><div class="row"><span class="who"><strong><?= $e($c['nom']) ?></strong><span><?= $e($dateHeureFr($c['date_candidature'])) ?></span></span><span class="pill"><?= $e(['en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée', 'annulee' => 'Annulée'][$c['statut']]) ?></span></div><?php endforeach; ?>
          </div></div></section>
          <?php endif; ?>
        </aside>
      </div>
    </section>
