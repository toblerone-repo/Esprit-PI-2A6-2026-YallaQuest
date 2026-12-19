<?php
// Guildes · vue du métier 1 : niveau, XP, avantages, dons et messages.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['prog' => $prog, 'donMax' => $donMax, 'messages' => $messages] = $niveauXp;
$anneau = 2 * M_PI * 52;   // périmètre du cercle de l'anneau (rayon 52)
?>
    <section class="yq-view<?= $vueParDefaut === 'niveau' ? ' yq-default' : '' ?>" id="niveau">
      <?php $enteteMetier('niveau', 'Niveau ' . $prog['niveau'], 'Quêtes, messages, dons et événements font progresser la guilde.'); ?>
      <div class="g-grille">
        <div class="g-principal">
          <section class="g-panneau g-niveau" aria-label="Progression de la guilde">
            <svg class="g-anneau" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52"></circle><circle class="g-anneau-plein" cx="60" cy="60" r="52" stroke-dasharray="<?= round($anneau, 2) ?>" stroke-dashoffset="<?= round($anneau * (1 - $prog['pct'] / 100), 2) ?>"></circle><text x="60" y="58">Niv.</text><text class="g-anneau-chiffre" x="60" y="82"><?= (int) $prog['niveau'] ?></text></svg>
            <div class="g-niveau-detail">
              <p class="g-surtitre">Vers le niveau <?= $prog['niveau'] + 1 ?></p>
              <p class="g-niveau-xp"><b class="g-xp"><?= $prog['dans'] ?></b> / <?= $prog['requise'] ?> XP <span class="g-discret">· <?= $prog['xp'] ?> XP au total</span></p>
              <div class="capbar g-barre g-barre--or" role="progressbar" aria-label="Progression vers le niveau suivant" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $prog['pct'] ?>"><i data-w="<?= $prog['pct'] ?>" style="width:<?= $prog['pct'] ?>%"></i></div>
              <p class="g-puces"><?php if ($prog['badge'] !== ''): ?><span class="g-badge g-badge--or">Badge <?= $e($prog['badge']) ?></span><?php endif; ?>
                <span class="g-badge"><?= GuildeC::MEMBRES_MAX + $prog['places'] ?> places</span><?php if ($prog['bonus'] > 0): ?><span class="g-badge g-badge--lilas">+<?= $prog['bonus'] ?> % d’XP</span><?php endif; ?></p>
            </div>
          </section>
          <div class="g-deux">
            <form class="gform g-panneau" method="post" action="guildes.php#niveau">
              <?php $champsForm('niveau', 'don'); ?>
              <h2 class="g-panneau-titre">Faire un don</h2>
              <div class="field"><label for="don-montant">XP à donner</label>
                <input class="input" type="number" id="don-montant" name="montant" min="1" max="<?= max(1, $donMax) ?>" step="1" required<?= $donMax < 1 ? ' disabled' : '' ?>>
                <span class="hint">Tu peux donner <?= $donMax ?> XP aujourd’hui. Ton XP personnelle ne baisse pas, mais chaque point ne se donne qu’une fois.</span></div>
              <div class="gform-actions"><button class="btn primary" type="submit"<?= $donMax < 1 ? ' disabled' : '' ?>>Donner</button></div>
            </form>
            <form class="gform g-panneau" method="post" action="guildes.php#niveau">
              <?php $champsForm('niveau', 'message'); ?>
              <h2 class="g-panneau-titre">Message à la guilde</h2>
              <div class="field"><label for="msg-contenu">Ton message</label>
                <textarea class="input" id="msg-contenu" name="contenu" rows="3" required minlength="2" maxlength="500"><?= $val('niveau', 'contenu') ?></textarea>
                <span class="hint">+<?= GuildeNiveauXpC::XP_MESSAGE ?> XP par message, <?= GuildeNiveauXpC::PLAFONDS['message'] ?> XP par jour au plus.</span></div>
              <div class="gform-actions"><button class="btn primary" type="submit">Publier</button></div>
            </form>
          </div>
          <section class="g-panneau" aria-labelledby="h-messages"><h2 id="h-messages" class="g-panneau-titre">Messages</h2>
            <?php if (!$messages): ?><div class="g-vide g-vide--petit"><p>Aucun message pour l’instant : écris le premier.</p></div><?php endif; ?>
            <ul class="g-liste">
            <?php foreach ($messages as $m): ?>
              <li class="g-ligne<?= (int) $m['id_utilisateur'] === $idUser ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span>
                <span class="who"><strong><?= nl2br($e($m['contenu'])) ?></strong><span><?= $e($m['nom_affiche']) ?> · <?= $e($dateHeureFr($m['date_message'])) ?></span></span></li>
            <?php endforeach; ?>
            </ul>
          </section>
        </div>
        <aside class="g-cote">
          <section class="g-panneau" aria-labelledby="h-avantages"><h2 id="h-avantages" class="g-panneau-titre">Avantages</h2>
            <ul class="g-liste g-avantages">
            <?php foreach (GuildeNiveauXpC::AVANTAGES as $n => $gain): $ok = $n <= $prog['niveau']; ?>
              <li class="g-ligne<?= $ok ? ' g-ligne--ok' : ' g-ligne--verrou' ?>"><span class="g-avantage-niveau" aria-hidden="true"><?= $n ?></span><span class="who"><strong><?= $e(ucfirst(GuildeNiveauXpC::texteAvantage($gain))) ?></strong><span>Niveau <?= $n ?></span></span><span class="g-badge<?= $ok ? ' g-badge--sauge' : '' ?>"><?= $ok ? 'Débloqué' : 'Verrouillé' ?></span></li>
            <?php endforeach; ?>
            </ul>
          </section>
        </aside>
      </div>
    </section>
