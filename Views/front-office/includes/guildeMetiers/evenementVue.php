<?php
// Guildes · vue du métier 10 : calendrier (FullCalendar), réponses et création.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['liste' => $evts, 'calendrier' => $cal, 'adversaires' => $adversaires] = $evenement;
?>
    <section class="yq-view" id="evenements">
      <?php $enteteMetier('evenements', 'Événements', 'Défis entre guildes et rendez-vous internes.'); ?>
      <div class="stack">
        <div class="panel"><div id="calendrier-guilde"></div></div>
        <script type="application/json" id="donnees-evenements"><?= $jsonMetier($cal) ?></script>
        <?php if (!$evts): ?><div class="empty">Aucun événement pour l’instant.</div><?php endif; ?>
        <?php foreach ($evts as $ev): $eid = (int) $ev['id_evenement']; $recu = $ev['recu']; $ouvert = $ev['ouvert']; ?>
        <article class="proposal" id="evt-<?= $eid ?>" aria-labelledby="t-evt<?= $eid ?>">
          <img class="art" src="../../img/competences/<?= $e(GuildeC::image(null, $eid)) ?>" alt="" loading="lazy">
          <div class="body">
            <p class="qline"><?= $e($ev['adversaire'] !== null ? $ev['guilde'] . ' contre ' . $ev['adversaire'] : 'Événement de guilde') ?><span class="flag"><?= $e(GuildeEvenementC::STATUTS[$ev['statut']]) ?></span></p>
            <h3 id="t-evt<?= $eid ?>"><?= $e($ev['titre']) ?></h3>
            <?php if ($ev['description'] !== ''): ?><p class="qdesc"><?= $e($ev['description']) ?></p><?php endif; ?>
            <div class="pfoot"><p class="deadline">Du <strong><?= $e($dateHeureFr($ev['date_debut'])) ?></strong> au <strong><?= $e($dateHeureFr($ev['date_fin'])) ?></strong></p>
              <?php if ($ev['statut'] === 'termine' && $ev['adversaire'] !== null): ?><span class="result <?= (int) $ev['id_vainqueur'] === $idG ? 'yes' : 'no' ?>"><?= (int) $ev['score_guilde'] ?> – <?= (int) $ev['score_adversaire'] ?> · <?= $ev['vainqueur'] !== null ? 'victoire de ' . $e($ev['vainqueur']) : 'égalité' ?></span><?php endif; ?>
              <?php if ($ouvert && !($recu && $ev['statut'] === 'propose')): ?>
              <form class="choice" method="post" action="guildes.php#evenements"><?php $champsForm('evenement', 'rsvp'); ?><input type="hidden" name="id_evenement" value="<?= $eid ?>">
                <?php foreach (array_reverse(GuildeEvenementC::REPONSES, true) as $k => $l): ?><button type="submit" name="reponse" value="<?= $k ?>" aria-pressed="<?= $ev['ma_reponse'] === $k ? 'true' : 'false' ?>"><?= $e($l) ?></button><?php endforeach; ?></form>
              <?php endif; ?>
              <?php if ($ouvert && $jeSuisOfficier && $recu && $ev['statut'] === 'propose'): ?>
              <form class="choice" method="post" action="guildes.php#evenements"><input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>"><input type="hidden" name="form" value="evenement"><input type="hidden" name="id_evenement" value="<?= $eid ?>">
                <button type="submit" name="action" value="refuser">Refuser</button><button type="submit" name="action" value="accepter">Accepter le défi</button></form>
              <?php elseif ($ouvert && $jeSuisOfficier && !$recu): ?>
              <form class="choice" method="post" action="guildes.php#evenements"><?php $champsForm('evenement', 'annuler'); ?><input type="hidden" name="id_evenement" value="<?= $eid ?>"><button type="submit">Annuler l’événement</button></form>
              <?php endif; ?>
            </div>
            <p class="mine"><?= (int) $ev['nb_oui'] ?> participe<?= (int) $ev['nb_oui'] > 1 ? 'nt' : '' ?> · <?= (int) $ev['nb_peut_etre'] ?> peut-être</p>
          </div>
        </article>
        <?php endforeach; ?>
        <?php if ($jeSuisOfficier): ?>
        <form class="gform panel" method="post" action="guildes.php#evenements">
          <?php $champsForm('evenement', 'creer'); ?>
          <div class="field full"><label for="evt-titre">Titre <span class="req">*</span></label><input class="input" id="evt-titre" name="titre" required minlength="3" maxlength="150" value="<?= $val('evenement', 'titre') ?>"></div>
          <div class="field full"><label for="evt-desc">Description</label><textarea class="input" id="evt-desc" name="description" rows="2" maxlength="500"><?= $val('evenement', 'description') ?></textarea></div>
          <div class="field full"><label for="evt-adv">Guilde adverse</label><select class="input" id="evt-adv" name="id_adversaire"><option value="">Aucune (événement interne)</option>
            <?php foreach ($adversaires as $a): ?><option value="<?= (int) $a['id_guilde'] ?>"<?= $val('evenement', 'id_adversaire') === (string) $a['id_guilde'] ? ' selected' : '' ?>><?= $e($a['nom']) ?></option><?php endforeach; ?></select>
            <span class="hint">Les officiers adverses doivent accepter. La victoire va à la guilde dont les participants gagnent le plus d’XP (quêtes et messages) entre le jour de début et le jour de fin.</span></div>
          <div class="field"><label for="evt-debut">Début <span class="req">*</span></label><input class="input" type="datetime-local" id="evt-debut" name="date_debut" required value="<?= $val('evenement', 'date_debut') ?>"></div>
          <div class="field"><label for="evt-fin">Fin <span class="req">*</span></label><input class="input" type="datetime-local" id="evt-fin" name="date_fin" required value="<?= $val('evenement', 'date_fin') ?>"></div>
          <div class="gform-actions full"><button class="btn primary" type="submit">Créer l’événement</button></div>
        </form>
        <?php endif; ?>
      </div>
    </section>
