<?php
// Guildes · vue du métier 1 : niveau, XP, avantages, dons et messages.
if (!isset($page, $e, $nav)) { http_response_code(404); exit; }
['prog' => $prog, 'donMax' => $donMax, 'messages' => $messages] = $niveauXp;
?>
    <section class="yq-view<?= $vueParDefaut === 'niveau' ? ' yq-default' : '' ?>" id="niveau">
      <?php $enteteMetier('niveau', 'Niveau ' . $prog['niveau'], 'Quêtes, messages, dons et événements font progresser la guilde.'); ?>
      <div class="split">
        <section class="stack">
          <div class="panel">
            <div class="cap"><span><b><?= $prog['dans'] ?> / <?= $prog['requise'] ?> XP</b> vers le niveau <?= $prog['niveau'] + 1 ?> · <?= $prog['xp'] ?> XP au total</span>
              <div class="capbar" role="progressbar" aria-label="Progression vers le niveau suivant" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $prog['pct'] ?>"><i data-w="<?= $prog['pct'] ?>" style="width:<?= $prog['pct'] ?>%"></i></div></div>
            <p class="chips"><?php if ($prog['badge'] !== ''): ?><span class="pill full">Badge <?= $e($prog['badge']) ?></span><?php endif; ?>
              <span class="pill"><?= GuildeC::MEMBRES_MAX + $prog['places'] ?> places</span><?php if ($prog['bonus'] > 0): ?><span class="pill lilac">+<?= $prog['bonus'] ?> % d’XP</span><?php endif; ?></p>
          </div>
          <form class="gform panel" method="post" action="guildes.php#niveau">
            <?php $champsForm('niveau', 'message'); ?>
            <div class="field full"><label for="msg-contenu">Message à la guilde</label>
              <textarea class="input" id="msg-contenu" name="contenu" rows="2" required minlength="2" maxlength="500"><?= $val('niveau', 'contenu') ?></textarea>
              <span class="hint">+<?= GuildeNiveauXpC::XP_MESSAGE ?> XP par message, <?= GuildeNiveauXpC::PLAFONDS['message'] ?> XP par jour au plus.</span></div>
            <div class="gform-actions full"><button class="btn primary" type="submit">Publier</button></div>
          </form>
          <div class="panel"><div class="rows">
            <?php if (!$messages): ?><div class="row"><span class="who"><span>Aucun message pour l’instant.</span></span></div><?php endif; ?>
            <?php foreach ($messages as $m): ?>
            <div class="row<?= (int) $m['id_utilisateur'] === $idUser ? ' me' : '' ?>"><span class="avatar sm" aria-hidden="true"><?= $e(GuildeC::initiales($m['nom_affiche'])) ?></span>
              <span class="who"><strong><?= nl2br($e($m['contenu'])) ?></strong><span><?= $e($m['nom_affiche']) ?> · <?= $e($dateHeureFr($m['date_message'])) ?></span></span></div>
            <?php endforeach; ?>
          </div></div>
        </section>
        <aside class="rail">
          <section><h2>Avantages</h2><div class="panel yq-st-2"><div class="rows">
            <?php foreach (GuildeNiveauXpC::AVANTAGES as $n => $gain): $ok = $n <= $prog['niveau']; ?>
            <div class="row"><span class="who"><strong><?= $e(ucfirst(GuildeNiveauXpC::texteAvantage($gain))) ?></strong><span>Niveau <?= $n ?></span></span><span class="pill<?= $ok ? ' lilac' : '' ?>"><?= $ok ? 'Débloqué' : 'Verrouillé' ?></span></div>
            <?php endforeach; ?>
          </div></div></section>
          <section><h2>Faire un don</h2>
            <form class="gform panel gform-1" method="post" action="guildes.php#niveau">
              <?php $champsForm('niveau', 'don'); ?>
              <div class="field full"><label for="don-montant">XP à donner</label>
                <input class="input" type="number" id="don-montant" name="montant" min="1" max="<?= max(1, $donMax) ?>" step="1" required<?= $donMax < 1 ? ' disabled' : '' ?>>
                <span class="hint">Vous pouvez donner <?= $donMax ?> XP aujourd’hui. Votre XP personnelle ne baisse pas, mais chaque point ne se donne qu’une fois.</span></div>
              <div class="gform-actions full"><button class="btn primary" type="submit"<?= $donMax < 1 ? ' disabled' : '' ?>>Donner</button></div>
            </form></section>
        </aside>
      </div>
    </section>
