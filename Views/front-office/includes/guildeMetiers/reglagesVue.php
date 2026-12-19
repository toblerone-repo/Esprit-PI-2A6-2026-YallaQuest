<?php
// Guildes · réglages de la guilde : profil (métier 2), candidature (métier 4), inactivité (métier 5).
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['profil' => $profilG, 'candidature' => $rc, 'questions' => $qsts, 'inactivite' => $ri] = $reglages;
?>
    <section class="yq-view" id="reglages">
      <?php $enteteMetier('reglages', 'Réglages', 'Profil, candidatures et inactivité.'); ?>
      <div class="stack">
        <form class="gform panel" method="post" action="guildes.php#reglages">
          <?php $champsForm('recommandation', 'guilde'); ?>
          <div class="field full"><label for="pg-langue">Langue de la guilde</label><select class="input" id="pg-langue" name="langue"><option value="">Non précisée</option>
            <?php foreach (GuildeRecommandationC::LANGUES as $k => $l): ?><option value="<?= $k ?>"<?= $profilG['langue'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select></div>
          <fieldset class="field full gchoix"><legend>Centres d’intérêt</legend>
            <?php foreach ($categories as $c): ?><label><input type="checkbox" name="interets[]" value="<?= (int) $c['id_categorie'] ?>"<?= in_array((int) $c['id_categorie'], $profilG['interets'], true) ? ' checked' : '' ?>> <?= $e($c['nom']) ?></label><?php endforeach; ?></fieldset>
          <div class="gform-actions full"><button class="btn primary" type="submit">Enregistrer le profil</button></div>
        </form>
        <?php if ($monRole === 'chef'): ?>
        <form class="gform panel" method="post" action="guildes.php#reglages">
          <?php $champsForm('candidature', 'regles'); ?>
          <div class="field full gchoix"><label><input type="checkbox" name="sur_candidature" value="1"<?= $rc['sur_candidature'] ? ' checked' : '' ?>> Recruter sur candidature (sinon, l’adhésion est libre)</label></div>
          <div class="field"><label for="rc-niveau">Niveau minimum</label><input class="input" type="number" id="rc-niveau" name="niveau_min" min="1" max="50" required value="<?= (int) $rc['niveau_min'] ?>"></div>
          <div class="field"><label for="rc-anc">Ancienneté du compte (jours)</label><input class="input" type="number" id="rc-anc" name="anciennete_min" min="0" max="365" required value="<?= (int) $rc['anciennete_min'] ?>"></div>
          <?php for ($i = 0; $i < GuildeCandidatureC::QUESTIONS_MAX; $i++): ?>
          <div class="field full gchoix"><label for="rc-q<?= $i ?>">Question <?= $i + 1 ?></label><input class="input" id="rc-q<?= $i ?>" name="questions[<?= $i ?>]" maxlength="200" value="<?= $e($qsts[$i]['libelle'] ?? '') ?>">
            <label><input type="checkbox" name="obligatoires[<?= $i ?>]" value="1"<?= ($qsts[$i]['obligatoire'] ?? 1) ? ' checked' : '' ?>> Réponse obligatoire</label></div>
          <?php endfor; ?>
          <div class="gform-actions full"><button class="btn primary" type="submit">Enregistrer les règles</button></div>
        </form>
        <form class="gform panel" method="post" action="guildes.php#reglages">
          <?php $champsForm('inactivite', 'regles'); ?>
          <div class="field full gchoix"><label><input type="checkbox" name="actif" value="1"<?= $ri['actif'] ? ' checked' : '' ?>> Gérer automatiquement les membres inactifs</label></div>
          <div class="field"><label for="ri-x">Inactif après (jours)</label><input class="input" type="number" id="ri-x" name="jours_inactif" min="3" max="365" required value="<?= (int) $ri['jours_inactif'] ?>"></div>
          <div class="field"><label for="ri-d">Délai après l’avertissement (jours)</label><input class="input" type="number" id="ri-d" name="jours_delai" min="1" max="90" required value="<?= (int) $ri['jours_delai'] ?>"></div>
          <div class="field full"><label for="ri-a">Action</label><select class="input" id="ri-a" name="mesure"><?php foreach (GuildeInactiviteC::ACTIONS as $k => $l): ?><option value="<?= $k ?>"<?= $ri['action'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select>
            <span class="hint">Si le chef est inactif, son rôle passe à l’officier le plus actif.</span></div>
          <div class="gform-actions full"><button class="btn primary" type="submit">Enregistrer</button></div>
        </form>
        <?php endif; ?>
      </div>
    </section>
