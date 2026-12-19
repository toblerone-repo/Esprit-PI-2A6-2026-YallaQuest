<?php
// Guildes · vue du métier 3 : classements et tableau de bord (Chart.js).
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
?>
    <section class="yq-view" id="classement">
      <?php $enteteMetier('classement', 'Classement', 'Guildes et membres, cette semaine et depuis le début.'); ?>
      <div class="g-deux">
        <?php foreach (['semaine' => 'Cette semaine', 'total' => 'Depuis le début'] as $periode => $libelle): $lignes = $classement[$periode]['guildes']; ?>
        <section class="g-panneau" aria-labelledby="h-cl-<?= $periode ?>">
          <h2 id="h-cl-<?= $periode ?>" class="g-panneau-titre"><?= $e($libelle) ?></h2>
          <div class="table-wrap"><table class="g-table">
            <caption class="sr">Guildes, <?= $e(mb_strtolower($libelle)) ?></caption>
            <thead><tr><th scope="col">Guilde</th><th scope="col" class="n">XP</th><th scope="col" class="n">Actions</th><th scope="col" class="n">Victoires</th></tr></thead><tbody>
            <?php if (!$lignes): ?><tr><td colspan="4" class="g-discret">Pas encore calculé : la tâche planifiée n’a pas encore tourné.</td></tr><?php endif; ?>
            <?php foreach ($lignes as $l): $moi = (int) $l['id_guilde'] === $idG; ?><tr<?= $moi ? ' class="g-moi"' : '' ?>><td><span class="g-rang"><?= (int) $l['rang'] ?></span><a class="g-lien-texte" href="#g<?= (int) $l['id_guilde'] ?>"><?= $e($l['nom']) ?></a><?php if ($moi): ?> <span class="g-badge g-badge--lilas">toi</span><?php endif; ?></td><td class="n g-or"><?= (int) $l['xp'] ?></td><td class="n"><?= (int) $l['activite'] ?></td><td class="n"><?= (int) $l['victoires'] ?></td></tr><?php endforeach; ?>
          </tbody></table></div>
          <h3 class="g-sous-titre">Membres</h3>
          <ul class="g-liste">
            <?php if (!$classement[$periode]['membres']): ?><li class="g-discret">Aucune action pour l’instant.</li><?php endif; ?>
            <?php foreach ($classement[$periode]['membres'] as $m): ?><li class="g-ligne<?= (int) $m['id_utilisateur'] === $idUser ? ' me' : '' ?>"><span class="g-rang"><?= (int) $m['rang'] ?></span><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span><span class="who"><strong><?= $e($m['nom_affiche']) ?></strong><span><?= (int) $m['activite'] ?> action<?= (int) $m['activite'] > 1 ? 's' : '' ?></span></span><b class="g-xp"><?= (int) $m['xp'] ?> XP</b></li><?php endforeach; ?>
          </ul>
        </section>
        <?php endforeach; ?>
      </div>
      <div class="g-graphiques">
        <?php foreach (['actifs' => 'Membres actifs par jour', 'xp' => 'Évolution de l’XP', 'top' => 'Meilleurs contributeurs'] as $k => $t): ?>
        <section class="g-panneau"><h2 class="g-panneau-titre"><?= $e($t) ?></h2><div class="chart gchart"><canvas data-graphique="<?= $k ?>" role="img" aria-label="<?= $e($t) ?>"></canvas></div></section>
        <?php endforeach; ?>
      </div>
      <script type="application/json" id="donnees-classement"><?= $jsonMetier($classement['graphiques']) ?></script>
    </section>
