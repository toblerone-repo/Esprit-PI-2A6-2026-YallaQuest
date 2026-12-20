<?php
// Eya : journal. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'journal';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

// Eya : le journal est réservé aux membres connectés (compte actif).
AuthController::requireAuth();
require_once __DIR__ . '/../../../Controllers/realiserC.php';
require_once __DIR__ . '/../../../Models/activiteQuete.php';
require_once __DIR__ . '/../../../Controllers/smartJournalC.php'; // jours actifs et série (même calcul que le Smart Journal)

$realiserC = new RealiserC();
// Identifiant du membre : toujours la session, jamais le formulaire.
$idUtilisateur = (int) $_SESSION['user_id'];

/* ---------- Actions (POST) puis redirection : un rechargement ne renvoie pas le formulaire ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $idActivite = is_string($_POST['id_activite'] ?? null) && ctype_digit($_POST['id_activite']) ? (int) $_POST['id_activite'] : 0;
    $idProgrammation = is_string($_POST['id_programmation'] ?? null) && ctype_digit($_POST['id_programmation']) ? (int) $_POST['id_programmation'] : 0;
    $ancre = '#mes-quetes';
    $code = 'invalide';
    $erreurs = [];

    if ($action === 'terminer' || $action === 'modifier') {
        $erreurs = RealiserC::verifierSaisie($_POST);
        if ($action === 'terminer' && !isset($_POST['confirme'])) {
            $erreurs['confirme'] = "Coche la case pour confirmer que tu as réalisé l'activité.";
        }
        if ($idActivite < 1) {
            $erreurs['id_activite'] = "Choisis une activité.";
        }
        if (empty($erreurs)) {
            $ressenti = (string) ($_POST['ressenti'] ?? '');
            $note = trim((string) ($_POST['note_preuve'] ?? ''));
            $realisation = new Realisation($idUtilisateur, $idActivite, $ressenti === '' ? null : $ressenti, $note === '' ? null : $note);
            $code = $action === 'terminer'
                ? $realiserC->ajouterRealisation($realisation)
                : $realiserC->modifierRealisation($realisation);
        } else {
            // Erreurs de saisie : le formulaire est réaffiché avec les valeurs envoyées.
            $_SESSION['journal_form'] = [
                'erreurs' => $erreurs,
                'valeurs' => [
                    'id_activite' => $idActivite,
                    'ressenti' => (string) ($_POST['ressenti'] ?? ''),
                    'note_preuve' => (string) ($_POST['note_preuve'] ?? ''),
                ],
            ];
            $code = null;
        }
        if ($code !== 'ajoutee' && $code !== 'modifiee') {
            $ancre = '?activite=' . $idActivite . '#activite-' . $idActivite;
        }
        if ($action === 'modifier') {
            $ancre = $code === 'modifiee' ? '#historique' : '?modifier=' . $idActivite . '#realisation-' . $idActivite;
        }
    } elseif ($action === 'supprimer' && $idActivite > 0) {
        $code = $realiserC->supprimerRealisation($idUtilisateur, $idActivite);
    } elseif ($action === 'valider' && $idProgrammation > 0) {
        $code = $realiserC->validerQuete($idUtilisateur, $idProgrammation);
        $ancre = '#programmation-' . $idProgrammation;
    }

    if ($code !== null) {
        $_SESSION['journal_message'] = $code;
    }
    header('Location: journal.php' . $ancre);
    exit;
}

/* ---------- Message et formulaire de la requête précédente ---------- */
$message = null;
if (isset($_SESSION['journal_message'], RealiserC::MESSAGES[$_SESSION['journal_message']])) {
    $message = RealiserC::MESSAGES[$_SESSION['journal_message']];
}
unset($_SESSION['journal_message']);
$formPrecedent = $_SESSION['journal_form'] ?? ['erreurs' => [], 'valeurs' => []];
unset($_SESSION['journal_form']);
$erreurs = $formPrecedent['erreurs'];

/* ---------- Données du journal (depuis la base) ---------- */
$quetes = $realiserC->journalMembre($idUtilisateur);

$nbQuetesEnCours = 0;
$nbActivitesTerminees = 0;
$nbQuetesAValider = 0;
$activitesEnAttente = [];   // pour la liste déroulante « Terminer une activité »
$historique = [];           // réalisations des quêtes en cours
$realisations = [];         // id_activite => réalisation (formulaire de modification)
foreach ($quetes as $quete) {
    if (!$quete['est_validee']) {
        $nbQuetesEnCours++;
    }
    if ($quete['peut_valider']) {
        $nbQuetesAValider++;
    }
    $nbActivitesTerminees += $quete['terminees'];
    foreach ($quete['activites'] as $activite) {
        if ($activite['terminee']) {
            $activite['titre_quete'] = $quete['titre'];
            $activite['quete_validee'] = $quete['est_validee'];
            $historique[] = $activite;
            $realisations[(int) $activite['id_activite']] = $activite;
        } elseif (!$quete['est_validee']) {
            $activite['titre_quete'] = $quete['titre'];
            $activitesEnAttente[(int) $activite['id_activite']] = $activite;
        }
    }
}
usort($historique, function ($a, $b) {
    return strcmp($b['date_validation'], $a['date_validation']) ?: ((int) $b['id_activite'] <=> (int) $a['id_activite']);
});

// [EYA · JOURNAL] Les formulaires sont maintenant à côté de chaque activité (terminer) et de chaque réalisation
// (modifier). Celui qui est ouvert : l'activité demandée dans l'adresse, ou celle dont l'envoi a des erreurs.
$idModifier = isset($_GET['modifier']) && is_string($_GET['modifier']) && ctype_digit($_GET['modifier']) ? (int) $_GET['modifier'] : 0;
$idOuvert = (int) ($formPrecedent['valeurs']['id_activite']
    ?? (isset($_GET['activite']) && is_string($_GET['activite']) && ctype_digit($_GET['activite']) ? (int) $_GET['activite'] : 0));
// Valeurs d'un formulaire : celles renvoyées après une erreur si c'est le même, sinon les valeurs par défaut.
$valeursForm = function (int $idActivite, string $ressentiDefaut, string $noteDefaut) use ($formPrecedent) {
    if ((int) ($formPrecedent['valeurs']['id_activite'] ?? 0) === $idActivite) {
        return [(string) $formPrecedent['valeurs']['ressenti'], (string) $formPrecedent['valeurs']['note_preuve']];
    }
    return [$ressentiDefaut, $noteDefaut];
};
$erreursDe = fn(int $idActivite) => (int) ($formPrecedent['valeurs']['id_activite'] ?? 0) === $idActivite ? $erreurs : [];

/* ---------- La semaine : 7 derniers jours, série de jours actifs ---------- */
$smartC = new SmartJournalC();
$aujourdhui = date('Y-m-d');
$joursActifs = $smartC->activitesParJour($idUtilisateur, SmartJournalC::decaler($aujourdhui, -365));
$serie = (int) $smartC->series($joursActifs)['en_cours'];
$nomsJours = ['lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim'];
$semaine = [];
for ($i = 6; $i >= 0; $i--) {
    $jour = SmartJournalC::decaler($aujourdhui, -$i);
    $semaine[] = [
        'date' => $jour,
        'nom' => $nomsJours[(int) date('N', strtotime($jour)) - 1],
        'nb' => count($joursActifs[$jour] ?? []),
    ];
}

/* ---------- Historique regroupé par jour (le plus récent d'abord) ---------- */
$historiqueParJour = [];
foreach ($historique as $h) {
    $historiqueParJour[substr((string) $h['date_validation'], 0, 10)][] = $h;
}
$moisFr = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$titreJour = function (string $date) use ($aujourdhui, $moisFr) {
    if ($date === $aujourdhui) return "Aujourd'hui";
    if ($date === SmartJournalC::decaler($aujourdhui, -1)) return 'Hier';
    $t = strtotime($date);
    return (int) date('j', $t) . ' ' . $moisFr[(int) date('n', $t)] . (date('Y', $t) !== date('Y') ? ' ' . date('Y', $t) : '');
};

function journalEchapper($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function journalDate($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

function journalObjectif(array $activite): string {
    return trim(ActiviteQuete::formatQuantite($activite['quantite']) . ' ' . ($activite['unite_mesure'] ?? ''));
}

// Ressenti à choisir : cinq points (boutons radio), de « Très dur » à « Super ». Même valeur enregistrée qu'avant (1 à 5).
function journalChoixRessenti(string $prefixe, string $valeur): string {
    $html = '<fieldset class="journal-ressenti-choix"><legend>Mon ressenti</legend><span class="journal-ressenti-borne">Très dur</span><span class="journal-ressenti-points">';
    foreach (RealiserC::RESSENTIS as $note => $libelle) {
        $id = $prefixe . '-ressenti-' . $note;
        $html .= '<input type="radio" id="' . journalEchapper($id) . '" name="ressenti" value="' . journalEchapper($note) . '"'
            . ((string) $note === $valeur ? ' checked' : '') . '>'
            . '<label for="' . journalEchapper($id) . '" title="' . journalEchapper($libelle) . '"><span class="journal-visuellement-cache">' . journalEchapper($libelle) . '</span></label>';
    }
    return $html . '</span><span class="journal-ressenti-borne">Super</span></fieldset>';
}

// Ressenti déjà donné : cinq points, remplis jusqu'à la note.
function journalPointsRessenti($ressenti): string {
    $note = (int) $ressenti;
    if ($note < 1 || $note > 5) return '';
    $html = '<span class="journal-points" title="Ressenti : ' . $note . '/5"><span class="journal-visuellement-cache">Ressenti : ' . journalEchapper(RealiserC::RESSENTIS[(string) $note] ?? $note . '/5') . '</span>';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="journal-point' . ($i <= $note ? ' journal-point-plein' : '') . '" aria-hidden="true"></span>';
    }
    return $html . '</span>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <?php
    $pageTitle = 'Mon journal - YallaQuest';
    $currentPage = 'journal';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>



<main class="journal-page">


  <section class="journal-intro">
    <p class="journal-sous-titre">Journal d'activité</p>
    <h1>Mon journal</h1>
    <p>Termine tes quêtes étape par étape : chaque activité réalisée fait avancer ta progression.</p>
    <!-- Eya : accès au Smart Journal (calendrier heatmap et bilan hebdomadaire) -->
    <p class="journal-acces-smart"><a class="journal-bouton journal-principal" href="smart-journal.php">Ouvrir le Smart Journal</a></p>
  </section>

  <?php if ($message): ?>
  <p class="journal-message journal-<?= journalEchapper($message[0]) ?>" role="<?= $message[0] === 'erreur' ? 'alert' : 'status' ?>"><?= journalEchapper($message[1]) ?></p>
  <?php endif; ?>

  <!-- [EYA · JOURNAL] La semaine : 7 derniers jours et série de jours actifs (même calcul que le Smart Journal) -->
  <section class="journal-resume journal-resume-semaine" aria-labelledby="titre-semaine">
    <h2 class="journal-visuellement-cache" id="titre-semaine">Ma semaine</h2>
    <div class="journal-semaine">
    <div class="journal-serie">
      <p class="journal-serie-chiffre"><?= $serie ?> <span><?= $serie > 1 ? 'jours' : 'jour' ?></span></p>
      <p class="journal-serie-libelle"><?= $serie > 0 ? "d'affilée" : "Termine une activité aujourd'hui pour lancer ta série." ?></p>
    </div>
    <ol class="journal-jours">
      <?php foreach ($semaine as $jour):
          $classes = 'journal-jour' . ($jour['nb'] > 0 ? ' journal-jour-actif' : '') . ($jour['date'] === $aujourdhui ? ' journal-jour-aujourdhui' : '');
      ?>
      <li class="<?= $classes ?>">
        <span class="journal-jour-case" aria-hidden="true"></span>
        <span class="journal-jour-nom"><?= $jour['nom'] ?></span>
        <span class="journal-visuellement-cache"><?= journalDate($jour['date']) ?> : <?= $jour['nb'] === 0 ? 'aucune activité' : $jour['nb'] . ($jour['nb'] > 1 ? ' activités terminées' : ' activité terminée') ?></span>
      </li>
      <?php endforeach; ?>
    </ol>
    <ul class="journal-resume-ligne">
      <li><strong><?= $nbQuetesEnCours ?></strong> <?= $nbQuetesEnCours > 1 ? 'quêtes en cours' : 'quête en cours' ?></li>
      <li><strong><?= $nbActivitesTerminees ?></strong> <?= $nbActivitesTerminees > 1 ? 'activités terminées' : 'activité terminée' ?></li>
      <li><strong><?= $nbQuetesAValider ?></strong> à valider</li>
    </ul>
    </div>
  </section>

  <!-- Mes quêtes : programmations non expirées du membre -->
  <section class="journal-bloc" id="mes-quetes">
    <h2>Mes quêtes</h2>

    <?php if (!$quetes): ?>
    <p class="journal-vide">Aucune quête en cours. Programme une quête depuis la page <a class="journal-bouton" href="quetes-programmation.php">Quêtes</a> pour remplir ton journal.</p>
    <?php else: ?>
    <div class="journal-liste-quetes">
      <?php foreach ($quetes as $quete):
          if ($quete['est_validee']) {
              $classeStatut = 'journal-validee'; $texteStatut = 'Validée'; $classeCarte = ' journal-validee-carte';
          } elseif ($quete['peut_valider']) {
              $classeStatut = 'journal-a-valider'; $texteStatut = 'À valider'; $classeCarte = ' journal-terminee';
          } else {
              $classeStatut = 'journal-en-cours'; $texteStatut = 'En cours'; $classeCarte = '';
          }
          $infos = array_filter([$quete['competence'] ?? '', $quete['difficulte'] ?? '']);
          // Prochaine étape du chemin : la première activité pas encore terminée.
          $idProchaine = 0;
          foreach ($quete['activites'] as $a) {
              if (!$a['terminee']) { $idProchaine = (int) $a['id_activite']; break; }
          }
      ?>
      <article class="journal-carte-quete<?= $classeCarte ?>" id="programmation-<?= (int) $quete['id_programmation'] ?>">
        <div class="journal-entete-quete">
          <div>
            <p class="journal-infos"><?= journalEchapper(implode(' · ', $infos)) ?></p>
            <h3><?= journalEchapper($quete['titre']) ?></h3>
            <p class="journal-aide">Du <?= journalDate($quete['date_debut']) ?> au <?= journalDate($quete['date_fin']) ?></p>
          </div>
          <span class="journal-statut <?= $classeStatut ?>"><?= $texteStatut ?></span>
        </div>

        <!-- [EYA · JOURNAL] Le chemin de la quête : un point par activité, la récompense au bout -->
        <?php if ($quete['activites']): ?>
        <div class="journal-chemin<?= $quete['est_validee'] ? ' journal-chemin-valide' : '' ?>" style="--etapes: <?= count($quete['activites']) ?>; --faites: <?= (int) $quete['terminees'] ?>">
          <ol class="journal-chemin-etapes" aria-label="<?= (int) $quete['terminees'] ?> activités terminées sur <?= (int) $quete['total'] ?>">
            <?php foreach ($quete['activites'] as $activite):
                $etat = $activite['terminee'] ? 'faite' : ((int) $activite['id_activite'] === $idProchaine && !$quete['est_validee'] ? 'prochaine' : 'a-faire');
            ?>
            <li class="journal-etape journal-etape-<?= $etat ?>">
              <span class="journal-etape-point" aria-hidden="true"></span>
              <span class="journal-etape-nom"><?= journalEchapper($activite['nom']) ?></span>
              <span class="journal-visuellement-cache"><?= $etat === 'faite' ? ' : terminée' : ($etat === 'prochaine' ? ' : prochaine étape' : ' : à faire') ?></span>
            </li>
            <?php endforeach; ?>
          </ol>
          <p class="journal-recompense">
            <span class="journal-recompense-xp">+<?= (int) $quete['xp'] ?> XP</span>
            <span class="journal-recompense-compte"><?= (int) $quete['terminees'] ?> / <?= (int) $quete['total'] ?></span>
          </p>
        </div>
        <?php endif; ?>

        <?php if (!$quete['activites']): ?>
        <p class="journal-aide">Cette quête ne contient pas encore d'activité.</p>
        <?php else: ?>
        <ol class="journal-liste-activites">
          <?php foreach ($quete['activites'] as $activite):
              $idA = (int) $activite['id_activite'];
              $peutTerminer = !$activite['terminee'] && !$quete['est_validee'];
              $ouvert = $peutTerminer && $idOuvert === $idA;
          ?>
          <li class="journal-activite<?= $activite['terminee'] ? ' journal-faite' : '' ?>" id="activite-<?= $idA ?>">
            <span class="journal-coche" aria-hidden="true"><?php if ($activite['terminee']): ?><svg viewBox="0 0 16 16" width="12" height="12"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?php endif; ?></span>
            <div class="journal-texte">
              <p class="journal-nom"><?= journalEchapper($activite['nom']) ?> <span class="journal-quantite"><?= journalEchapper(journalObjectif($activite)) ?></span></p>
              <?php if (($activite['description'] ?? '') !== '' && !$activite['terminee']): ?>
              <p class="journal-description"><?= journalEchapper($activite['description']) ?></p>
              <?php endif; ?>
            </div>
            <?php if ($activite['terminee']): ?>
            <p class="journal-date">Terminée le <?= journalDate($activite['date_validation']) ?></p>
            <?php elseif ($peutTerminer): ?>
            <a class="journal-bouton<?= $ouvert ? ' journal-principal' : '' ?>" href="journal.php?activite=<?= $idA ?>#activite-<?= $idA ?>" data-panneau="panneau-terminer-<?= $idA ?>" aria-controls="panneau-terminer-<?= $idA ?>" aria-expanded="<?= $ouvert ? 'true' : 'false' ?>">Terminer</a>

            <?php [$valR, $valN] = $valeursForm($idA, '', ''); $errA = $erreursDe($idA); ?>
            <div class="journal-panneau" id="panneau-terminer-<?= $idA ?>"<?= $ouvert ? '' : ' hidden' ?>>
              <form class="journal-formulaire-court" action="journal.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="action" value="terminer">
                <input type="hidden" name="id_activite" value="<?= $idA ?>">
                <?= journalChoixRessenti('terminer-' . $idA, $valR) ?>
                <?php if (isset($errA['ressenti'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errA['ressenti']) ?></p><?php endif; ?>
                <div class="journal-champ">
                  <label for="note-<?= $idA ?>">Note ou preuve (facultatif)</label>
                  <textarea id="note-<?= $idA ?>" name="note_preuve" rows="2" maxlength="255" data-compteur="compteur-<?= $idA ?>" placeholder="Ex : 4 200 pas avant 9 h"><?= journalEchapper($valN) ?></textarea>
                  <p class="journal-aide" id="compteur-<?= $idA ?>"></p>
                  <?php if (isset($errA['note_preuve'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errA['note_preuve']) ?></p><?php endif; ?>
                </div>
                <div class="journal-panneau-pied">
                  <div class="journal-champ-case">
                    <input type="checkbox" id="confirme-<?= $idA ?>" name="confirme" required>
                    <label for="confirme-<?= $idA ?>">Je confirme avoir réalisé cette activité.</label>
                  </div>
                  <button type="submit" class="journal-bouton journal-principal">Valider</button>
                </div>
                <?php if (isset($errA['confirme'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errA['confirme']) ?></p><?php endif; ?>
                <?php if (isset($errA['id_activite'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errA['id_activite']) ?></p><?php endif; ?>
              </form>
            </div>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>

        <div class="journal-pied-quete">
          <?php if ($quete['est_validee']): ?>
          <button type="button" class="journal-bouton journal-principal" disabled>Quête validée</button>
          <?php else: ?>
          <?php if (!$quete['peut_valider']): ?>
          <p class="journal-aide"><?= $quete['total'] === 0 ? "Aucune activité : la quête ne peut pas encore être validée." : "Termine toutes les activités pour valider la quête." ?></p>
          <?php else: ?>
          <p class="journal-aide">Toutes les activités sont terminées : valide la quête pour gagner son XP.</p>
          <?php endif; ?>
          <form action="journal.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="action" value="valider">
            <input type="hidden" name="id_programmation" value="<?= (int) $quete['id_programmation'] ?>">
            <button type="submit" class="journal-bouton journal-principal"<?= $quete['peut_valider'] ? '' : ' disabled' ?>>Valider la quête</button>
          </form>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- [EYA · JOURNAL] Historique : fil des réalisations, regroupées par jour -->
  <section class="journal-bloc" id="historique">
    <h2>Mon historique</h2>

    <?php if (!$historique): ?>
    <p class="journal-vide">Ton historique se remplira au fil des activités terminées. Commence par une étape de <a href="#mes-quetes">tes quêtes</a>.</p>
    <?php else: ?>
    <div class="journal-fil">
      <?php foreach ($historiqueParJour as $date => $entrees): ?>
      <section class="journal-fil-jour" aria-label="<?= journalEchapper($titreJour($date)) ?>">
        <h3 class="journal-fil-date"><time datetime="<?= journalEchapper($date) ?>"><?= journalEchapper($titreJour($date)) ?></time></h3>
        <ol class="journal-fil-liste">
          <?php foreach ($entrees as $h):
              $idH = (int) $h['id_activite'];
              $ouvertH = $idModifier === $idH;
          ?>
          <li class="journal-fil-entree" id="realisation-<?= $idH ?>">
            <span class="journal-fil-point" aria-hidden="true"></span>
            <div class="journal-fil-texte">
              <p class="journal-fil-nom"><?= journalEchapper($h['nom']) ?> <span class="journal-quantite"><?= journalEchapper(journalObjectif($h)) ?></span></p>
              <p class="journal-fil-quete"><?= journalEchapper($h['titre_quete']) ?> · <?= journalEchapper($h['nom_type']) ?></p>
              <?php if (($h['note_preuve'] ?? '') !== ''): ?>
              <p class="journal-fil-note">« <?= journalEchapper($h['note_preuve']) ?> »</p>
              <?php endif; ?>
            </div>
            <div class="journal-fil-cote">
              <?= journalPointsRessenti($h['ressenti']) ?>
              <div class="journal-actions-activite">
                <a class="journal-lien-action" href="journal.php?modifier=<?= $idH ?>#realisation-<?= $idH ?>" data-panneau="panneau-modifier-<?= $idH ?>" aria-controls="panneau-modifier-<?= $idH ?>" aria-expanded="<?= $ouvertH ? 'true' : 'false' ?>">Modifier</a>
                <?php if (!$h['quete_validee']): ?>
                <form action="journal.php" method="post" data-confirm="Annuler cette réalisation ? L'activité repassera « en attente ».">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="supprimer">
                  <input type="hidden" name="id_activite" value="<?= $idH ?>">
                  <button type="submit" class="journal-lien-action journal-supprimer">Annuler</button>
                </form>
                <?php endif; ?>
              </div>
            </div>

            <?php [$valR, $valN] = $valeursForm($idH, (string) ($h['ressenti'] ?? ''), (string) ($h['note_preuve'] ?? '')); $errH = $erreursDe($idH); ?>
            <div class="journal-panneau" id="panneau-modifier-<?= $idH ?>"<?= $ouvertH ? '' : ' hidden' ?>>
              <form class="journal-formulaire-court" action="journal.php" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="action" value="modifier">
                <input type="hidden" name="id_activite" value="<?= $idH ?>">
                <?= journalChoixRessenti('modifier-' . $idH, $valR) ?>
                <?php if (isset($errH['ressenti'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errH['ressenti']) ?></p><?php endif; ?>
                <div class="journal-champ">
                  <label for="note-modifier-<?= $idH ?>">Note ou preuve (facultatif)</label>
                  <textarea id="note-modifier-<?= $idH ?>" name="note_preuve" rows="2" maxlength="255" data-compteur="compteur-modifier-<?= $idH ?>"><?= journalEchapper($valN) ?></textarea>
                  <p class="journal-aide" id="compteur-modifier-<?= $idH ?>"></p>
                  <?php if (isset($errH['note_preuve'])): ?><p class="journal-erreur-champ"><?= journalEchapper($errH['note_preuve']) ?></p><?php endif; ?>
                </div>
                <div class="journal-panneau-pied">
                  <button type="submit" class="journal-bouton journal-principal">Enregistrer</button>
                </div>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ol>
      </section>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

</main>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/journal.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/journal.js') ?>"></script>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
