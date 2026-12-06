<?php
// Guildes · vue du métier 4 (officiers) : candidatures à valider.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
?>
    <section class="yq-view" id="candidatures">
      <?php $enteteMetier('candidatures', 'Candidatures', 'Les candidatures qui ne respectent pas toutes les règles attendent votre décision.'); ?>
      <div class="stack">
        <?php if (!$attente): ?><div class="empty">Aucune candidature en attente.</div><?php endif; ?>
        <?php foreach ($attente as $c): ?>
        <div class="panel"><div class="rows">
          <div class="row"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($c['nom_affiche'])) ?></span><span class="who"><strong><?= $e($c['nom_affiche']) ?></strong><span>Niveau <?= (int) $c['niveau'] ?> · reçue le <?= $e($dateHeureFr($c['date_candidature'])) ?><?= $c['motif'] !== '' ? ' · ' . $e($c['motif']) : '' ?></span></span>
            <form class="inline-form row-actions" method="post" action="guildes.php#candidatures"><?php $champsForm('candidature', 'decider'); ?><input type="hidden" name="id_candidature" value="<?= (int) $c['id_candidature'] ?>">
              <button class="btn" type="submit" name="decision" value="refuser">Refuser</button><button class="btn primary" type="submit" name="decision" value="accepter">Accepter</button></form></div>
          <?php foreach ($c['reponses'] as $r): ?><div class="row"><span class="who"><span><?= $e($r['question']) ?></span><strong><?= $r['reponse'] !== '' ? nl2br($e($r['reponse'])) : '—' ?></strong></span></div><?php endforeach; ?>
        </div></div>
        <?php endforeach; ?>
      </div>
    </section>
