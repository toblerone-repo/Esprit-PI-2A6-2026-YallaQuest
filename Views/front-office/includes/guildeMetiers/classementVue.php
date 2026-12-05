<?php
// Guildes · vue du métier 3 : classements et tableau de bord (Chart.js).
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
?>
    <section class="yq-view" id="classement">
      <?php $enteteMetier('classement', 'Classement', 'Guildes et membres, cette semaine et depuis le début.'); ?>
      <div class="split gsplit-egal">
        <?php foreach (['semaine' => 'Cette semaine', 'total' => 'Depuis le début'] as $periode => $libelle): $lignes = $classement[$periode]['guildes']; ?>
        <section class="stack"><div class="sheet"><div class="table-wrap"><table>
          <caption class="sr">Guildes, <?= $e(mb_strtolower($libelle)) ?></caption>
          <thead><tr><th><?= $e($libelle) ?></th><th class="n">XP</th><th class="n">Actions</th><th class="n">Victoires</th></tr></thead><tbody>
          <?php if (!$lignes): ?><tr><td colspan="4" class="second">Pas encore calculé : la tâche planifiée n’a pas encore tourné.</td></tr><?php endif; ?>
          <?php foreach ($lignes as $l): ?><tr><td><?= (int) $l['rang'] ?>. <a class="glink" href="#g<?= (int) $l['id_guilde'] ?>"><strong><?= $e($l['nom']) ?></strong></a><?php if ((int) $l['id_guilde'] === $idG): ?> <span class="pill lilac">vous</span><?php endif; ?></td><td class="n"><?= (int) $l['xp'] ?></td><td class="n"><?= (int) $l['activite'] ?></td><td class="n"><?= (int) $l['victoires'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div>
        <div class="panel yq-st-2"><div class="rows">
          <?php foreach ($classement[$periode]['membres'] as $m): ?><div class="row<?= (int) $m['id_utilisateur'] === $idUser ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span><span class="who"><strong><?= (int) $m['rang'] ?>. <?= $e($m['nom_affiche']) ?></strong><span><?= (int) $m['activite'] ?> action<?= (int) $m['activite'] > 1 ? 's' : '' ?></span></span><span class="num"><?= (int) $m['xp'] ?> <small>XP</small></span></div><?php endforeach; ?>
        </div></div></section>
        <?php endforeach; ?>
        <?php foreach (['actifs' => 'Membres actifs par jour', 'xp' => 'Évolution de l’XP', 'top' => 'Meilleurs contributeurs'] as $k => $t): ?>
        <div class="panel"><div class="chart-head"><h3><?= $e($t) ?></h3></div><div class="chart gchart"><canvas data-graphique="<?= $k ?>" role="img" aria-label="<?= $e($t) ?>"></canvas></div></div>
        <?php endforeach; ?>
      </div>
      <script type="application/json" id="donnees-classement"><?= $jsonMetier($classement['graphiques']) ?></script>
    </section>
