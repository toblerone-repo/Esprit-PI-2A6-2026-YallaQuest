<?php
// Guildes · réglages de la guilde : profil (métier 2), candidature (métier 4), inactivité (métier 5).
// Mise en page en deux colonnes : le libellé et l'aide à gauche, le formulaire à droite.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['profil' => $profilG, 'candidature' => $rc, 'questions' => $qsts, 'inactivite' => $ri] = $reglages;
?>
    <section class="yq-view" id="reglages">
      <?php $enteteMetier('reglages', 'Réglages', 'Profil, candidatures et inactivité.'); ?>
      <div class="g-pile">
        <section class="g-panneau g-reglage" aria-labelledby="h-reg-reco">
          <div class="g-reglage-aide"><h2 id="h-reg-reco" class="g-panneau-titre">Recommandations</h2><p>La langue et les centres d’intérêt de la guilde servent à la proposer aux joueurs qui lui ressemblent (« Pour toi »).</p></div>
          <form class="gform" method="post" action="guildes.php#reglages">
            <?php $champsForm('recommandation', 'guilde'); ?>
            <div class="field"><label for="pg-langue">Langue de la guilde</label><select class="input" id="pg-langue" name="langue"><option value="">Non précisée</option>
              <?php foreach (GuildeRecommandationC::LANGUES as $k => $l): ?><option value="<?= $k ?>"<?= $profilG['langue'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select></div>
            <fieldset class="field gchoix"><legend>Centres d’intérêt</legend>
              <?php foreach ($categories as $c): ?><label><input type="checkbox" name="interets[]" value="<?= (int) $c['id_categorie'] ?>"<?= in_array((int) $c['id_categorie'], $profilG['interets'], true) ? ' checked' : '' ?>> <?= $e($c['nom']) ?></label><?php endforeach; ?></fieldset>
            <div class="gform-actions"><button class="btn primary" type="submit">Enregistrer le profil</button></div>
          </form>
        </section>
        <?php if ($monRole === 'chef'): ?>
        <section class="g-panneau g-reglage" aria-labelledby="h-reg-recru">
          <div class="g-reglage-aide"><h2 id="h-reg-recru" class="g-panneau-titre">Recrutement</h2><p>Adhésion libre, ou candidature avec jusqu’à <?= GuildeCandidatureC::QUESTIONS_MAX ?> questions. Un candidat qui remplit toutes les règles est accepté automatiquement ; sinon, un officier décide.</p></div>
          <form class="gform" method="post" action="guildes.php#reglages">
            <?php $champsForm('candidature', 'regles'); ?>
            <div class="field gchoix"><label><input type="checkbox" name="sur_candidature" value="1"<?= $rc['sur_candidature'] ? ' checked' : '' ?>> Recruter sur candidature (sinon, l’adhésion est libre)</label></div>
            <div class="g-champs-deux">
              <div class="field"><label for="rc-niveau">Niveau minimum</label><input class="input" type="number" id="rc-niveau" name="niveau_min" min="1" max="50" required value="<?= (int) $rc['niveau_min'] ?>"></div>
              <div class="field"><label for="rc-anc">Ancienneté du compte (jours)</label><input class="input" type="number" id="rc-anc" name="anciennete_min" min="0" max="365" required value="<?= (int) $rc['anciennete_min'] ?>"></div>
            </div>
            <?php for ($i = 0; $i < GuildeCandidatureC::QUESTIONS_MAX; $i++): ?>
            <div class="field gchoix"><label for="rc-q<?= $i ?>">Question <?= $i + 1 ?></label><input class="input" id="rc-q<?= $i ?>" name="questions[<?= $i ?>]" maxlength="200" value="<?= $e($qsts[$i]['libelle'] ?? '') ?>">
              <label><input type="checkbox" name="obligatoires[<?= $i ?>]" value="1"<?= ($qsts[$i]['obligatoire'] ?? 1) ? ' checked' : '' ?>> Réponse obligatoire</label></div>
            <?php endfor; ?>
            <div class="gform-actions"><button class="btn primary" type="submit">Enregistrer les règles</button></div>
          </form>
        </section>
        <section class="g-panneau g-reglage" aria-labelledby="h-reg-inact">
          <div class="g-reglage-aide"><h2 id="h-reg-inact" class="g-panneau-titre">Inactivité</h2><p>Un membre inactif reçoit d’abord un avertissement, puis l’action choisie s’applique après le délai.</p></div>
          <form class="gform" method="post" action="guildes.php#reglages">
            <?php $champsForm('inactivite', 'regles'); ?>
            <div class="field gchoix"><label><input type="checkbox" name="actif" value="1"<?= $ri['actif'] ? ' checked' : '' ?>> Gérer automatiquement les membres inactifs</label></div>
            <div class="g-champs-deux">
              <div class="field"><label for="ri-x">Inactif après (jours)</label><input class="input" type="number" id="ri-x" name="jours_inactif" min="3" max="365" required value="<?= (int) $ri['jours_inactif'] ?>"></div>
              <div class="field"><label for="ri-d">Délai après l’avertissement (jours)</label><input class="input" type="number" id="ri-d" name="jours_delai" min="1" max="90" required value="<?= (int) $ri['jours_delai'] ?>"></div>
            </div>
            <div class="field"><label for="ri-a">Action</label><select class="input" id="ri-a" name="mesure"><?php foreach (GuildeInactiviteC::ACTIONS as $k => $l): ?><option value="<?= $k ?>"<?= $ri['action'] === $k ? ' selected' : '' ?>><?= $e($l) ?></option><?php endforeach; ?></select>
              <span class="hint">Si le chef est inactif, son rôle passe à l’officier le plus actif.</span></div>
            <div class="gform-actions"><button class="btn primary" type="submit">Enregistrer</button></div>
          </form>
        </section>
        <?php endif; ?>
      </div>
    </section>
