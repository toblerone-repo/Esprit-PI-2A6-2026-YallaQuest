<?php
// Guildes · vue du métier 5 : membres, badge « inactif », rôles et historique des actions automatiques.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
$nomsRoles = ['chef' => 'Chef', 'officier' => 'Officier', 'membre' => 'Membre'];
?>
    <section class="yq-view" id="membres">
      <?php $enteteMetier('membres', 'Membres', 'Rôles, activité et actions automatiques.'); ?>
      <div class="split">
        <section class="stack"><div class="panel yq-st-2"><div class="rows">
          <?php foreach ($inactivite['membres'] as $m): $estMoi = (int) $m['id_utilisateur'] === $idUser; ?>
          <div class="row<?= $estMoi ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span>
            <span class="who"><strong><?= $e($m['nom_affiche']) ?><?= $estMoi ? ' (vous)' : '' ?></strong><span><?= $e($nomsRoles[$m['role']]) ?> · <?= $m['jours'] === 0 ? 'actif aujourd’hui' : 'dernière activité il y a ' . $m['jours'] . ' jour' . ($m['jours'] > 1 ? 's' : '') ?></span></span>
            <?php if ($m['inactif']): ?><span class="pill full">inactif</span><?php endif; ?>
            <?php if ($monRole === 'chef' && $m['role'] !== 'chef'): ?><form class="inline-form" method="post" action="guildes.php#membres"><?php $champsForm('inactivite', 'role'); ?><input type="hidden" name="id_utilisateur" value="<?= (int) $m['id_utilisateur'] ?>">
              <button class="btn" type="submit" name="role" value="<?= $m['role'] === 'officier' ? 'membre' : 'officier' ?>"><?= $m['role'] === 'officier' ? 'Retirer officier' : 'Nommer officier' ?></button></form><?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div></div></section>
        <aside class="rail"><section><h2>Historique</h2><div class="panel yq-st-2"><div class="rows">
          <?php $histo = $inactivite['historique']; if (!$histo): ?><div class="row"><span class="who"><span>Aucune action pour l’instant.</span></span></div><?php endif; ?>
          <?php foreach ($histo as $h): ?><div class="row"><span class="who"><strong><?= $e($h['detail']) ?></strong><span><?= $e($dateHeureFr($h['date_action'])) ?></span></span></div><?php endforeach; ?>
        </div></div></section></aside>
      </div>
    </section>
