<?php
// Guildes · vue du métier 4 (officiers) : candidatures à valider.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
?>
    <section class="yq-view" id="candidatures">
      <?php $enteteMetier('candidatures', 'Candidatures', 'Les candidatures qui ne respectent pas toutes les règles attendent ta décision.'); ?>
      <div class="g-pile">
        <?php if (!$attente): ?><div class="g-vide"><p>Aucune candidature en attente.</p><a class="btn" href="#reglages">Régler le recrutement</a></div><?php endif; ?>
        <?php foreach ($attente as $c): ?>
        <article class="g-panneau g-candidature" aria-labelledby="cand-<?= (int) $c['id_candidature'] ?>">
          <div class="g-ligne"><span class="avatar" aria-hidden="true"><?= $e(GuildeC::initiales($c['nom_affiche'])) ?></span><span class="who"><strong id="cand-<?= (int) $c['id_candidature'] ?>"><?= $e($c['nom_affiche']) ?></strong><span>Niveau <?= (int) $c['niveau'] ?> · reçue le <?= $e($dateHeureFr($c['date_candidature'])) ?><?= $c['motif'] !== '' ? ' · ' . $e($c['motif']) : '' ?></span></span>
            <form class="inline-form row-actions" method="post" action="guildes.php#candidatures"><?php $champsForm('candidature', 'decider'); ?><input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
              <button class="btn" type="submit" name="decision" value="refuser">Refuser</button><button class="btn primary" type="submit" name="decision" value="accepter">Accepter</button></form></div>
          <?php if ($c['reponses']): ?><dl class="g-reponses"><?php foreach ($c['reponses'] as $r): ?><div><dt><?= $e($r['question']) ?></dt><dd><?= $r['reponse'] !== '' ? nl2br($e($r['reponse'])) : '—' ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
        </article>
        <?php endforeach; ?>
      </div>
    </section>
