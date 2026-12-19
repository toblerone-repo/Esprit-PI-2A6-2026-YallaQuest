<?php
// Guildes · vue du métier 5 : membres, badge « inactif », rôles et historique des actions automatiques.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
$nomsRoles = ['chef' => 'Chef', 'officier' => 'Officier', 'membre' => 'Membre'];
?>
    <section class="yq-view" id="membres">
      <?php $enteteMetier('membres', 'Membres', 'Rôles, activité et actions automatiques.'); ?>
      <div class="g-grille">
        <section class="g-principal g-panneau" aria-labelledby="h-membres-liste"><h2 id="h-membres-liste" class="g-panneau-titre">Membres <span class="g-compte"><?= count($inactivite['membres']) ?></span></h2>
          <?php if (!$inactivite['membres']): ?><div class="g-vide g-vide--petit"><p>Aucun membre pour l’instant.</p></div><?php endif; ?>
          <ul class="g-liste">
          <?php foreach ($inactivite['membres'] as $m): $estMoi = (int) $m['id_utilisateur'] === $idUser; ?>
          <li class="g-ligne<?= $estMoi ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span>
            <span class="who"><strong><?= $e($m['nom_affiche']) ?><?= $estMoi ? ' (toi)' : '' ?></strong><span><?= $m['jours'] === 0 ? 'actif aujourd’hui' : 'dernière activité il y a ' . $m['jours'] . ' jour' . ($m['jours'] > 1 ? 's' : '') ?></span></span>
            <?php if ($m['inactif']): ?><span class="g-badge g-badge--rose">inactif</span><?php endif; ?>
            <span class="g-badge<?= ['chef' => ' g-badge--or', 'officier' => ' g-badge--lilas', 'membre' => ''][$m['role']] ?>"><?= $e($nomsRoles[$m['role']]) ?></span>
            <?php if ($monRole === 'chef' && $m['role'] !== 'chef'): ?>
            <details class="g-menu"><summary aria-label="Actions pour <?= $e($m['nom_affiche']) ?>">⋯</summary>
              <form class="g-menu-corps" method="post" action="guildes.php#membres"><?php $champsForm('inactivite', 'role'); ?><input type="hidden" name="id_utilisateur" value="<?= (int) $m['id_utilisateur'] ?>">
                <button class="btn" type="submit" name="role" value="<?= $m['role'] === 'officier' ? 'membre' : 'officier' ?>"><?= $m['role'] === 'officier' ? 'Retirer officier' : 'Nommer officier' ?></button></form>
            </details>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
          </ul>
        </section>
        <aside class="g-cote"><section class="g-panneau" aria-labelledby="h-historique"><h2 id="h-historique" class="g-panneau-titre">Historique</h2>
          <?php $histo = $inactivite['historique']; if (!$histo): ?><p class="g-discret">Aucune action pour l’instant.</p><?php endif; ?>
          <ol class="g-chrono">
          <?php foreach ($histo as $h): ?><li><span><?= $e($h['detail']) ?></span><time><?= $e($dateHeureFr($h['date_action'])) ?></time></li><?php endforeach; ?>
          </ol>
        </section></aside>
      </div>
    </section>
