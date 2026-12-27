<?php
// Guildes · vue du métier 10 : calendrier (FullCalendar), réponses et création.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['liste' => $evts, 'calendrier' => $cal, 'adversaires' => $adversaires] = $evenement;
$statutEvt = ['propose' => 'en_vote', 'accepte' => 'adoptee', 'refuse' => 'rejetee', 'annule' => 'rejetee', 'termine' => 'termine'];
?>
    <section class="yq-view" id="evenements">
      <?php $enteteMetier('evenements', 'Événements', 'Défis entre guildes et rendez-vous internes.'); ?>
      <div class="g-grille<?= $jeSuisOfficier ? '' : ' g-grille--pleine' ?>">
        <div class="g-principal">
          <div class="g-panneau g-calendrier"><div id="calendrier-guilde"></div></div>
          <script type="application/json" id="donnees-evenements"><?= $jsonMetier($cal) ?></script>
          <h2 class="g-titre-section">À venir et passés</h2>
          <?php if (!$evts): ?><div class="g-vide"><p>Aucun événement pour l’instant.</p><?php if ($jeSuisOfficier): ?><a class="btn primary" href="#evt-titre">Créer le premier</a><?php endif; ?></div><?php endif; ?>
          <?php foreach ($evts as $ev): $eid = (int) $ev['id_evenement']; $recu = $ev['recu']; $ouvert = $ev['ouvert']; ?>
          <?php $autre = $ev['adversaire'] === null ? (int) $idG : ((int) $ev['id_guilde'] === (int) $idG ? (int) $ev['id_adversaire'] : (int) $ev['id_guilde']); /* image de l'autre guilde */ ?>
          <article class="g-prop g-prop--carte" id="evt-<?= $eid ?>" aria-labelledby="t-evt<?= $eid ?>">
            <img class="g-prop-art" src="../../img/competences/<?= $e(GuildeC::image(null, $autre)) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../../img/competences/' . GuildeC::image(null, $autre)) ?>" alt="" loading="lazy">
            <div class="g-prop-corps">
            <div class="g-prop-tete">
              <p class="g-meta"><?= $e($ev['adversaire'] !== null ? $ev['guilde'] . ' contre ' . $ev['adversaire'] : 'Événement de guilde') ?></p>
              <span class="g-statut g-statut--<?= $statutEvt[$ev['statut']] ?? 'en_vote' ?>"><?= $e(GuildeEvenementC::STATUTS[$ev['statut']]) ?></span>
            </div>
            <h3 id="t-evt<?= $eid ?>"><?= $e($ev['titre']) ?></h3>
            <?php if ($ev['description'] !== ''): ?><p class="qdesc"><?= $e($ev['description']) ?></p><?php endif; ?>
            <p class="g-cloture">Du <strong><?= $e($dateHeureFr($ev['date_debut'])) ?></strong> au <strong><?= $e($dateHeureFr($ev['date_fin'])) ?></strong></p>
            <div class="g-prop-pied">
              <?php if ($ev['statut'] === 'termine' && $ev['adversaire'] !== null): ?><span class="g-badge <?= (int) $ev['id_vainqueur'] === $idG ? 'g-badge--or' : '' ?>"><?= (int) $ev['score_guilde'] ?> – <?= (int) $ev['score_adversaire'] ?> · <?= $ev['vainqueur'] !== null ? 'victoire de ' . $e($ev['vainqueur']) : 'égalité' ?></span><?php endif; ?>
              <?php if ($ouvert && !($recu && $ev['statut'] === 'propose')): ?>
              <form class="choice g-segment" method="post" action="guildes.php#evenements" aria-label="Ta réponse à « <?= $e($ev['titre']) ?> »"><?php $champsForm('evenement', 'rsvp'); ?><input type="hidden" name="id_evenement" value="<?= $eid ?>">
                <?php foreach (GuildeEvenementC::REPONSES as $k => $l): ?><button type="submit" name="reponse" value="<?= $k ?>" aria-pressed="<?= $ev['ma_reponse'] === $k ? 'true' : 'false' ?>"><?= $e($l) ?></button><?php endforeach; ?></form>
              <?php endif; ?>
              <?php if ($ouvert && $jeSuisOfficier && $recu && $ev['statut'] === 'propose'): ?>
              <form class="choice g-segment" method="post" action="guildes.php#evenements"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="form" value="evenement"><input type="hidden" name="id_evenement" value="<?= $eid ?>">
                <button type="submit" name="action" value="accepter">Accepter le défi</button><button type="submit" name="action" value="refuser">Refuser</button></form>
              <?php elseif ($ouvert && $jeSuisOfficier && !$recu): ?>
              <form class="inline-form" method="post" action="guildes.php#evenements"><?php $champsForm('evenement', 'annuler'); ?><input type="hidden" name="id_evenement" value="<?= $eid ?>"><button class="btn btn--danger" type="submit">Annuler l’événement</button></form>
              <?php endif; ?>
            </div>
            <p class="mine"><?= (int) $ev['nb_oui'] ?> participe<?= (int) $ev['nb_oui'] > 1 ? 'nt' : '' ?> · <?= (int) $ev['nb_peut_etre'] ?> peut-être</p>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <?php if ($jeSuisOfficier): ?>
        <aside class="g-cote">
        <form class="gform g-panneau" method="post" action="guildes.php#evenements">
          <?php $champsForm('evenement', 'creer'); ?>
          <h2 class="g-panneau-titre">Créer un événement</h2>
          <div class="field"><label for="evt-titre">Titre <span class="req">*</span></label><input class="input" id="evt-titre" name="titre" required minlength="3" maxlength="150" value="<?= $val('evenement', 'titre') ?>"></div>
          <div class="field"><label for="evt-desc">Description</label><textarea class="input" id="evt-desc" name="description" rows="2" maxlength="500"><?= $val('evenement', 'description') ?></textarea></div>
          <div class="field"><label for="evt-adv">Guilde adverse</label><select class="input" id="evt-adv" name="id_adversaire"><option value="">Aucune (événement interne)</option>
            <?php foreach ($adversaires as $a): ?><option value="<?= (int) $a['id_guilde'] ?>"<?= $val('evenement', 'id_adversaire') === (string) $a['id_guilde'] ? ' selected' : '' ?>><?= $e($a['nom']) ?></option><?php endforeach; ?></select>
            <span class="hint">Les officiers adverses doivent accepter. La victoire va à la guilde dont les participants gagnent le plus d’XP (quêtes et messages) entre le jour de début et le jour de fin.</span></div>
          <div class="field"><label for="evt-debut">Début <span class="req">*</span></label><input class="input" type="datetime-local" id="evt-debut" name="date_debut" required value="<?= $val('evenement', 'date_debut') ?>"></div>
          <div class="field"><label for="evt-fin">Fin <span class="req">*</span></label><input class="input" type="datetime-local" id="evt-fin" name="date_fin" required value="<?= $val('evenement', 'date_fin') ?>"></div>
          <div class="gform-actions"><button class="btn primary" type="submit">Créer l’événement</button></div>
        </form>
        </aside>
        <?php endif; ?>
      </div>
    </section>
