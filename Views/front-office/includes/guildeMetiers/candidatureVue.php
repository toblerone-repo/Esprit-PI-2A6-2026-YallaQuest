<?php
// Guildes · vue du métier 4 (candidat) : un formulaire par guilde qui recrute sur candidature.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
foreach ($postuler as $id => $g):
    $regles = $g['regles'];
    $anciennes = (int) ($ancien['id_guilde'] ?? 0) === $id && is_array($ancien['reponses'] ?? null) ? $ancien['reponses'] : [];
?>
    <section class="yq-view" id="postuler-<?= $id ?>">
      <?php $nav('recommandations'); ?>
      <div class="g-colonne">
      <header class="g-entete g-entete--page">
        <div class="g-entete-ident"><?= $blason((int) $id, 'md') ?><div class="g-entete-texte"><p class="g-surtitre"><?= $e($kicker) ?> · candidature</p><h1>Postuler</h1><p class="g-entete-phrase">Candidature à la guilde « <?= $e($g['nom']) ?> ».</p></div></div>
      </header>
      <form class="gform g-formulaire" method="post" action="guildes.php#postuler-<?= $id ?>">
        <?php $champsForm('candidature', 'postuler'); ?>
        <input type="hidden" name="id_guilde" value="<?= $id ?>">
        <p class="hint g-encadre">Acceptation automatique : niveau <?= (int) $regles['niveau_min'] ?> ou plus, compte de <?= (int) $regles['anciennete_min'] ?> jour(s) ou plus, réponses obligatoires remplies. Sinon, un officier décide.</p>
        <?php foreach ($g['questions'] as $qid => $qst): ?>
        <div class="field"><label for="rep-<?= $id ?>-<?= $e($qid) ?>"><?= $e($qst['libelle']) ?><?php if ($qst['obligatoire']): ?> <span class="req">*</span><?php endif; ?></label>
          <textarea class="input" id="rep-<?= $id ?>-<?= $e($qid) ?>" name="reponses[<?= $e($qid) ?>]" rows="2" maxlength="500"><?= $e(is_string($anciennes[$qid] ?? null) ? $anciennes[$qid] : '') ?></textarea></div>
        <?php endforeach; ?>
        <div class="gform-actions"><button class="btn primary" type="submit">Envoyer ma candidature</button><a class="btn" href="#g<?= $id ?>">Annuler</a></div>
      </form>
      </div>
    </section>
<?php endforeach; ?>
