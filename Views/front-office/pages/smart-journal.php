<?php
// Eya : Smart Journal, journal d'activité intelligent (calendrier heatmap et bilan hebdomadaire).
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'smart-journal';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

// Réservé aux membres connectés, comme le journal.
AuthController::requireAuth();
require_once __DIR__ . '/../../../Controllers/smartJournalC.php';

$smartC = new SmartJournalC();
$idUtilisateur = (int) $_SESSION['user_id'];

/* ---------- Action : redemander le conseil à l'IA (POST puis redirection) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $semainePost = $_POST['semaine'] ?? '';
    $retour = 'smart-journal.php';
    if (($_POST['action'] ?? '') === 'regenerer' && SmartJournalC::estDate($semainePost)) {
        $source = $smartC->regenererConseil($idUtilisateur, $semainePost);
        $_SESSION['smart_message'] = $source === 'ia'
            ? ['succes', "Un nouveau conseil a été généré par l'IA."]
            : ['erreur', "L'IA n'a pas pu répondre : un conseil automatique est affiché."];
        $retour .= '?semaine=' . urlencode($semainePost);
    }
    header('Location: ' . $retour . '#bilan');
    exit;
}
$message = $_SESSION['smart_message'] ?? null;
unset($_SESSION['smart_message']);

/* ---------- Calendrier heatmap : 53 semaines, du lundi au dimanche ---------- */
$aujourdhui = date('Y-m-d');
$lundiCourant = SmartJournalC::lundiDe($aujourdhui);
$debutCalendrier = SmartJournalC::decaler($lundiCourant, -52 * 7);
$joursActifs = $smartC->activitesParJour($idUtilisateur, $debutCalendrier);
$series = $smartC->series($joursActifs);
$totalAnnee = 0;
$maxJour = 0;
foreach ($joursActifs as $liste) {
    $totalAnnee += count($liste);
    $maxJour = max($maxJour, count($liste));
}

function smartNiveau(int $nombre): int {
    if ($nombre === 0) return 0;
    if ($nombre === 1) return 1;
    if ($nombre <= 3) return 2;
    if ($nombre <= 5) return 3;
    return 4;
}

$moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$moisLongs = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$joursSemaine = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

function smartDateLongue(string $date): string {
    global $moisLongs, $joursSemaine;
    $t = strtotime($date);
    return $joursSemaine[(int) date('N', $t) - 1] . ' ' . (int) date('j', $t) . ' ' . $moisLongs[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function smartDateCourte(string $date): string {
    global $moisLongs;
    $t = strtotime($date);
    return (int) date('j', $t) . ' ' . $moisLongs[(int) date('n', $t) - 1];
}

$semainesCalendrier = [];
for ($s = 0; $s < 53; $s++) {
    $lundi = SmartJournalC::decaler($debutCalendrier, $s * 7);
    $jours = [];
    for ($j = 0; $j < 7; $j++) {
        $date = SmartJournalC::decaler($lundi, $j);
        $jours[] = ['date' => $date, 'nombre' => count($joursActifs[$date] ?? []), 'futur' => $date > $aujourdhui];
    }
    $semainesCalendrier[] = ['lundi' => $lundi, 'jours' => $jours];
}

/* ---------- Bilan hebdomadaire ---------- */
$bilanDernier = $smartC->bilanDerniereSemaine($idUtilisateur);
$semainesBilans = $smartC->listeBilans($idUtilisateur);
$semaineDemandee = $_GET['semaine'] ?? null;
$bilan = $bilanDernier;
if (SmartJournalC::estDate($semaineDemandee) && in_array($semaineDemandee, $semainesBilans, true)) {
    $bilan = $smartC->bilan($idUtilisateur, $semaineDemandee);
}
$iaConfiguree = SmartJournalC::iaConfiguree();

// Aperçu de la semaine en cours (pas encore de bilan : il sera généré lundi prochain).
$semaineCourante = $smartC->statsSemaine($idUtilisateur, $lundiCourant);

function smartEchapper($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function smartNombre($valeur): string {
    $valeur = (float) $valeur;
    return floor($valeur) == $valeur ? (string) (int) $valeur : number_format($valeur, 2, ',', ' ');
}

// Écart signé avec sa classe (hausse / baisse / stable).
function smartEcart($ecart, string $suffixe = ''): string {
    if ($ecart === null) {
        return '<span class="smart-ecart">Pas de comparaison</span>';
    }
    $classe = $ecart > 0 ? 'smart-hausse' : ($ecart < 0 ? 'smart-baisse' : 'smart-stable');
    $signe = $ecart > 0 ? '+' : '';
    $texte = $ecart == 0 ? '= semaine précédente' : $signe . str_replace('.', ',', (string) $ecart) . $suffixe . ' vs semaine précédente';
    return '<span class="smart-ecart ' . $classe . '">' . smartEchapper($texte) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php
    $pageTitle = 'Smart Journal - YallaQuest';
    $currentPage = 'smart-journal';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="journal-page smart-page">

  <section class="journal-intro">
    <p class="journal-sous-titre">Journal d'activité intelligent</p>
    <h1>Smart Journal</h1>
    <p>Visualise ta régularité jour après jour et retrouve chaque lundi le bilan personnalisé de ta semaine.</p>
    <p class="smart-retour"><a class="journal-bouton" href="journal.php">&larr; Retour à mon journal</a></p>
  </section>

  <?php if ($message): ?>
  <p class="journal-message journal-<?= smartEchapper($message[0]) ?>" role="<?= $message[0] === 'erreur' ? 'alert' : 'status' ?>"><?= smartEchapper($message[1]) ?></p>
  <?php endif; ?>

  <!-- Chiffres de l'année -->
  <section class="journal-resume">
    <div class="journal-case">
      <p class="journal-libelle">Activités sur 12 mois</p>
      <p class="journal-chiffre"><?= $totalAnnee ?></p>
    </div>
    <div class="journal-case">
      <p class="journal-libelle">Jours actifs</p>
      <p class="journal-chiffre"><?= count($joursActifs) ?></p>
    </div>
    <div class="journal-case">
      <p class="journal-libelle">Série en cours</p>
      <p class="journal-chiffre"><?= $series['en_cours'] ?> <span class="smart-unite">jour(s)</span></p>
    </div>
    <div class="journal-case">
      <p class="journal-libelle">Meilleure série</p>
      <p class="journal-chiffre"><?= $series['meilleure'] ?> <span class="smart-unite">jour(s)</span></p>
    </div>
  </section>

  <!-- Calendrier heatmap -->
  <section class="journal-bloc" id="calendrier">
    <h2>Calendrier d'activité</h2>
    <div class="smart-carte">
      <div class="smart-heatmap-defilement">
        <div class="smart-heatmap" role="grid" aria-label="Activités terminées par jour sur les 12 derniers mois">
          <div class="smart-mois" aria-hidden="true">
            <?php $moisPrecedent = null; foreach ($semainesCalendrier as $semaine):
                $mois = (int) date('n', strtotime($semaine['jours'][6]['date']));
                $afficher = $mois !== $moisPrecedent && (int) date('j', strtotime($semaine['jours'][6]['date'])) <= 7;
                $moisPrecedent = $mois; ?>
            <span><?= $afficher ? smartEchapper($moisCourts[$mois - 1]) : '' ?></span>
            <?php endforeach; ?>
          </div>
          <div class="smart-grille">
            <div class="smart-jours" aria-hidden="true">
              <span>lun.</span><span></span><span>mer.</span><span></span><span>ven.</span><span></span><span></span>
            </div>
            <?php foreach ($semainesCalendrier as $semaine): ?>
            <div class="smart-colonne" role="row">
              <?php foreach ($semaine['jours'] as $jour):
                  if ($jour['futur']): ?>
              <span class="smart-case smart-futur" role="gridcell" aria-hidden="true"></span>
              <?php else:
                  $libelle = $jour['nombre'] === 0 ? 'Aucune activité' : $jour['nombre'] . ' activité(s)';
                  $libelle .= ' le ' . smartDateLongue($jour['date']); ?>
              <button type="button" class="smart-case smart-niveau-<?= smartNiveau($jour['nombre']) ?><?= $jour['date'] === $aujourdhui ? ' smart-aujourdhui' : '' ?>"
                      role="gridcell" data-date="<?= smartEchapper($jour['date']) ?>" data-libelle="<?= smartEchapper($libelle) ?>"
                      title="<?= smartEchapper($libelle) ?>" aria-label="<?= smartEchapper($libelle) ?>"></button>
              <?php endif; endforeach; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="smart-legende">
        <span class="journal-aide">Moins</span>
        <span class="smart-case smart-niveau-0"></span>
        <span class="smart-case smart-niveau-1"></span>
        <span class="smart-case smart-niveau-2"></span>
        <span class="smart-case smart-niveau-3"></span>
        <span class="smart-case smart-niveau-4"></span>
        <span class="journal-aide">Plus</span>
      </div>

      <div class="smart-detail-jour" id="detail-jour" aria-live="polite">
        <p class="journal-aide">Clique sur une case du calendrier pour voir les activités de ce jour.</p>
      </div>
    </div>
    <p class="journal-aide smart-note">Chaque case est un jour : plus elle est claire, plus tu as terminé d'activités ce jour-là.</p>
  </section>

  <!-- Bilan hebdomadaire -->
  <section class="journal-bloc" id="bilan">
    <div class="smart-entete-bilan">
      <h2>Bilan hebdomadaire</h2>
      <?php if (count($semainesBilans) > 1): ?>
      <form action="smart-journal.php#bilan" method="get" class="smart-choix-semaine">
        <label for="semaine" class="journal-aide">Semaine</label>
        <select id="semaine" name="semaine" data-auto-submit>
          <?php foreach ($semainesBilans as $lundiBilan): ?>
          <option value="<?= smartEchapper($lundiBilan) ?>"<?= $bilan && $bilan['semaine']['debut'] === $lundiBilan ? ' selected' : '' ?>>
            Du <?= smartEchapper(smartDateCourte($lundiBilan)) ?> au <?= smartEchapper(smartDateCourte(SmartJournalC::decaler($lundiBilan, 6))) ?>
          </option>
          <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="journal-bouton">Afficher</button></noscript>
      </form>
      <?php endif; ?>
    </div>

    <?php if (!$bilan): ?>
    <p class="journal-vide">Le bilan de la semaine n'a pas pu être chargé. Recharge la page.</p>
    <?php else:
        $s = $bilan['semaine'];
        $c = $bilan['comparaison'];
        $p = $bilan['precedente']; ?>
    <article class="smart-carte smart-bilan">
      <p class="journal-infos">Semaine du <?= smartEchapper(smartDateCourte($s['debut'])) ?> au <?= smartEchapper(smartDateCourte($s['fin'])) ?> · généré le <?= smartEchapper(date('d/m/Y', strtotime($bilan['date_generation']))) ?></p>
      <?php if ($bilan === $bilanDernier): ?>
      <p class="journal-aide">Ce bilan reste affiché jusqu'au <?= smartEchapper(smartDateLongue(SmartJournalC::prochainBilan())) ?>, date du prochain bilan.</p>
      <?php endif; ?>

      <div class="smart-indicateurs">
        <div class="smart-indicateur">
          <p class="journal-libelle">Activités terminées</p>
          <p class="smart-valeur"><?= (int) $s['nb_activites'] ?></p>
          <?= smartEcart($p['nb_activites'] > 0 || $s['nb_activites'] > 0 ? $c['ecart_activites'] : null) ?>
        </div>
        <div class="smart-indicateur">
          <p class="journal-libelle">Jours actifs</p>
          <p class="smart-valeur"><?= (int) $s['jours_actifs'] ?><span class="smart-unite">/7</span></p>
          <?= smartEcart($c['ecart_jours']) ?>
        </div>
        <div class="smart-indicateur">
          <p class="journal-libelle">Ressenti moyen</p>
          <p class="smart-valeur"><?= $s['ressenti_moyen'] !== null ? smartEchapper(str_replace('.', ',', (string) $s['ressenti_moyen'])) . '<span class="smart-unite">/5</span>' : '-' ?></p>
          <?= smartEcart($c['ecart_ressenti']) ?>
        </div>
        <div class="smart-indicateur">
          <p class="journal-libelle">Jour le plus actif</p>
          <p class="smart-valeur smart-valeur-texte"><?= $s['meilleur_jour'] ? smartEchapper(ucfirst(smartDateLongue($s['meilleur_jour']))) : '-' ?></p>
        </div>
      </div>

      <div class="smart-colonnes">
        <div>
          <h3>Totaux de la semaine</h3>
          <?php if (!$s['totaux']): ?>
          <p class="journal-aide">Aucune quantité enregistrée.</p>
          <?php else: ?>
          <ul class="smart-liste">
            <?php foreach ($s['totaux'] as $total): ?>
            <li><span><?= smartEchapper($total['type']) ?></span> <strong class="journal-quantite"><?= smartEchapper(trim(smartNombre($total['quantite']) . ' ' . $total['unite'])) ?></strong></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
        <div>
          <h3>Quêtes travaillées</h3>
          <?php if (!$s['quetes']): ?>
          <p class="journal-aide">Aucune quête avancée cette semaine.</p>
          <?php else: ?>
          <ul class="smart-liste">
            <?php foreach ($s['quetes'] as $titre => $nombre): ?>
            <li><span><?= smartEchapper($titre) ?></span> <strong><?= (int) $nombre ?> activité(s)</strong></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($s['activites']): ?>
      <details class="smart-details">
        <summary>Activités faites (<?= count($s['activites']) ?>)</summary>
        <ul class="smart-liste">
          <?php foreach ($s['activites'] as $a): ?>
          <li>
            <span><?= smartEchapper(date('d/m', strtotime($a['date']))) ?> · <?= smartEchapper($a['nom']) ?> <span class="journal-aide">(<?= smartEchapper($a['quete']) ?>)</span></span>
            <strong><?= $a['ressenti'] !== null ? (int) $a['ressenti'] . '/5' : '-' ?></strong>
          </li>
          <?php endforeach; ?>
        </ul>
      </details>
      <?php endif; ?>

      <div class="smart-conseil">
        <p class="smart-badge"><?= $bilan['source_conseil'] === 'ia' ? 'Conseil personnalisé · IA' : 'Conseil personnalisé · automatique' ?></p>
        <p class="smart-conseil-texte"><?= nl2br(smartEchapper($bilan['conseil'])) ?></p>
        <?php if ($bilan['source_conseil'] !== 'ia' && $iaConfiguree): ?>
        <form action="smart-journal.php" method="post" class="smart-regenerer">
          <input type="hidden" name="csrf_token" value="<?= smartEchapper($csrfToken) ?>">
          <input type="hidden" name="action" value="regenerer">
          <input type="hidden" name="semaine" value="<?= smartEchapper($s['debut']) ?>">
          <button type="submit" class="journal-bouton">Demander un conseil à l'IA</button>
        </form>
        <?php endif; ?>
      </div>
    </article>
    <?php endif; ?>

    <!-- Semaine en cours : aperçu, le bilan sera généré lundi prochain -->
    <div class="smart-carte smart-semaine-courante">
      <h3>Ta semaine en cours</h3>
      <p class="journal-aide">Du <?= smartEchapper(smartDateCourte($semaineCourante['debut'])) ?> au <?= smartEchapper(smartDateCourte($semaineCourante['fin'])) ?> · bilan complet lundi prochain</p>
      <div class="smart-indicateurs smart-indicateurs-compacts">
        <div class="smart-indicateur"><p class="journal-libelle">Activités</p><p class="smart-valeur"><?= (int) $semaineCourante['nb_activites'] ?></p></div>
        <div class="smart-indicateur"><p class="journal-libelle">Jours actifs</p><p class="smart-valeur"><?= (int) $semaineCourante['jours_actifs'] ?><span class="smart-unite">/7</span></p></div>
        <div class="smart-indicateur"><p class="journal-libelle">Ressenti moyen</p><p class="smart-valeur"><?= $semaineCourante['ressenti_moyen'] !== null ? smartEchapper(str_replace('.', ',', (string) $semaineCourante['ressenti_moyen'])) . '<span class="smart-unite">/5</span>' : '-' ?></p></div>
      </div>
    </div>
  </section>

</main>

<!-- Activités par jour pour le détail du calendrier (lues par smart-journal.js) -->
<script type="application/json" id="smart-donnees"><?= json_encode($joursActifs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script nonce="<?= smartEchapper($cspNonce ?? '') ?>" src="../../js/smart-journal.js"></script>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
