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
            $ancre = '#terminer';
        }
        if ($action === 'modifier' && $code !== 'modifiee') {
            $ancre = '?modifier=' . $idActivite . '#terminer';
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

// Mode du formulaire : modifier une réalisation existante, ou terminer une activité en attente.
$idModifier = isset($_GET['modifier']) && is_string($_GET['modifier']) && ctype_digit($_GET['modifier']) ? (int) $_GET['modifier'] : 0;
$enModification = isset($realisations[$idModifier]);
$idPreselection = $formPrecedent['valeurs']['id_activite']
    ?? (isset($_GET['activite']) && is_string($_GET['activite']) && ctype_digit($_GET['activite']) ? (int) $_GET['activite'] : 0);
if ($enModification) {
    $valeurRessenti = $formPrecedent['valeurs']['ressenti'] ?? (string) ($realisations[$idModifier]['ressenti'] ?? '');
    $valeurNote = $formPrecedent['valeurs']['note_preuve'] ?? (string) ($realisations[$idModifier]['note_preuve'] ?? '');
} else {
    $valeurRessenti = $formPrecedent['valeurs']['ressenti'] ?? '3';
    $valeurNote = $formPrecedent['valeurs']['note_preuve'] ?? '';
}

function journalEchapper($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function journalDate($date): string {
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

function journalObjectif(array $activite): string {
    return trim(ActiviteQuete::formatQuantite($activite['quantite']) . ' ' . ($activite['unite_mesure'] ?? ''));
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

  <section class="journal-resume">
    <div class="journal-case">
      <p class="journal-libelle">Quêtes en cours</p>
      <p class="journal-chiffre"><?= $nbQuetesEnCours ?></p>
    </div>
    <div class="journal-case">
      <p class="journal-libelle">Activités terminées</p>
      <p class="journal-chiffre"><?= $nbActivitesTerminees ?></p>
    </div>
    <div class="journal-case">
      <p class="journal-libelle">Quêtes à valider</p>
      <p class="journal-chiffre"><?= $nbQuetesAValider ?></p>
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
      ?>
      <article class="journal-carte-quete<?= $classeCarte ?>" id="programmation-<?= (int) $quete['id_programmation'] ?>">
        <div class="journal-entete-quete">
          <div>
            <p class="journal-infos"><?= journalEchapper(implode(' - ', $infos)) ?></p>
            <h3><?= journalEchapper($quete['titre']) ?></h3>
            <p class="journal-aide">Du <?= journalDate($quete['date_debut']) ?> au <?= journalDate($quete['date_fin']) ?></p>
          </div>
          <span class="journal-statut <?= $classeStatut ?>"><?= $texteStatut ?></span>
        </div>

        <div class="journal-progression">
          <p><?= $quete['terminees'] ?>/<?= $quete['total'] ?> activités terminées <strong><?= $quete['pourcentage'] ?> %</strong></p>
          <div class="journal-barre" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $quete['pourcentage'] ?>" aria-label="Progression de la quête">
            <div class="journal-remplissage" style="width: <?= $quete['pourcentage'] ?>%"></div>
          </div>
        </div>

        <?php if (!$quete['activites']): ?>
        <p class="journal-aide">Cette quête ne contient pas encore d'activité.</p>
        <?php else: ?>
        <ol class="journal-liste-activites">
          <?php foreach ($quete['activites'] as $activite): ?>
          <li class="journal-activite<?= $activite['terminee'] ? ' journal-faite' : '' ?>">
            <span class="journal-coche" aria-hidden="true"><?= $activite['terminee'] ? '✓' : '' ?></span>
            <div class="journal-texte">
              <p class="journal-nom"><?= journalEchapper($activite['nom']) ?></p>
              <?php if (($activite['description'] ?? '') !== ''): ?>
              <p class="journal-description"><?= journalEchapper($activite['description']) ?></p>
              <?php endif; ?>
              <p><span class="journal-type"><?= journalEchapper($activite['nom_type']) ?></span> <span class="journal-quantite"><?= journalEchapper(journalObjectif($activite)) ?></span></p>
              <?php if ($activite['terminee'] && $activite['ressenti'] !== null): ?>
              <p class="journal-ressenti">Ressenti : <?= journalEchapper($activite['ressenti']) ?>/5</p>
              <?php endif; ?>
            </div>
            <?php if ($activite['terminee']): ?>
            <p class="journal-date">Terminée le <?= journalDate($activite['date_validation']) ?></p>
            <?php elseif (!$quete['est_validee']): ?>
            <a class="journal-bouton" href="journal.php?activite=<?= (int) $activite['id_activite'] ?>#terminer">Terminer</a>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endif; ?>

        <div class="journal-pied-quete">
          <p class="journal-xp">+<?= (int) $quete['xp'] ?> XP</p>
          <?php if ($quete['est_validee']): ?>
          <button type="button" class="journal-bouton journal-principal" disabled>Quête validée</button>
          <?php else: ?>
          <form action="journal.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="action" value="valider">
            <input type="hidden" name="id_programmation" value="<?= (int) $quete['id_programmation'] ?>">
            <button type="submit" class="journal-bouton journal-principal"<?= $quete['peut_valider'] ? '' : ' disabled' ?>>Valider la quête</button>
          </form>
          <?php if (!$quete['peut_valider']): ?>
          <p class="journal-aide"><?= $quete['total'] === 0 ? "Aucune activité : la quête ne peut pas encore être validée." : "Termine toutes les activités pour valider la quête." ?></p>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- Formulaire : terminer une activité, ou modifier une réalisation -->
  <section class="journal-bloc" id="terminer">
    <h2><?= $enModification ? 'Modifier ma réalisation' : 'Terminer une activité' ?></h2>

    <?php if (!$enModification && !$activitesEnAttente): ?>
    <p class="journal-vide">Aucune activité en attente dans tes quêtes en cours.</p>
    <?php else: ?>
    <form class="journal-formulaire" action="journal.php" method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="action" value="<?= $enModification ? 'modifier' : 'terminer' ?>">

      <div class="journal-champ">
        <?php if ($enModification): $r = $realisations[$idModifier]; ?>
        <label>Activité réalisée</label>
        <input type="hidden" name="id_activite" value="<?= (int) $idModifier ?>">
        <p><strong><?= journalEchapper($r['titre_quete']) ?></strong> - <?= journalEchapper($r['nom']) ?> (<?= journalEchapper(journalObjectif($r)) ?>), terminée le <?= journalDate($r['date_validation']) ?></p>
        <?php else: ?>
        <label for="activite">Activité réalisée</label>
        <select id="activite" name="id_activite" required>
          <option value="">Choisir une activité</option>
          <?php foreach ($activitesEnAttente as $idA => $a): ?>
          <option value="<?= $idA ?>"<?= $idA === (int) $idPreselection ? ' selected' : '' ?>><?= journalEchapper($a['titre_quete'] . ' - ' . $a['nom'] . ' (' . journalObjectif($a) . ')') ?></option>
          <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <?php if (isset($erreurs['id_activite'])): ?><p class="journal-erreur-champ"><?= journalEchapper($erreurs['id_activite']) ?></p><?php endif; ?>
      </div>

      <div class="journal-champ">
        <label for="ressenti">Mon ressenti</label>
        <select id="ressenti" name="ressenti">
          <option value="">Ne pas préciser</option>
          <?php foreach (RealiserC::RESSENTIS as $valeur => $libelle): ?>
          <option value="<?= journalEchapper($valeur) ?>"<?= (string) $valeur === (string) $valeurRessenti ? ' selected' : '' ?>><?= journalEchapper($libelle) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['ressenti'])): ?><p class="journal-erreur-champ"><?= journalEchapper($erreurs['ressenti']) ?></p><?php endif; ?>
      </div>

      <div class="journal-champ">
        <label for="note">Note ou preuve (facultatif)</label>
        <textarea id="note" name="note_preuve" rows="3" maxlength="255" data-compteur="note-compteur" placeholder="Ex : carottes râpées pour 2 personnes"><?= journalEchapper($valeurNote) ?></textarea>
        <p class="journal-aide" id="note-compteur"></p>
        <?php if (isset($erreurs['note_preuve'])): ?><p class="journal-erreur-champ"><?= journalEchapper($erreurs['note_preuve']) ?></p><?php endif; ?>
      </div>

      <?php if ($enModification): ?>
      <button type="submit" class="journal-bouton journal-principal">Enregistrer les modifications</button>
      <a class="journal-bouton" href="journal.php#historique">Annuler</a>
      <?php else: ?>
      <div class="journal-champ-case">
        <input type="checkbox" id="confirme" name="confirme" required>
        <label for="confirme">Je confirme avoir réalisé cette activité.</label>
      </div>
      <?php if (isset($erreurs['confirme'])): ?><p class="journal-erreur-champ"><?= journalEchapper($erreurs['confirme']) ?></p><?php endif; ?>

      <button type="submit" class="journal-bouton journal-principal">Terminer l'activité</button>
      <p class="journal-aide">La date de validation est enregistrée automatiquement.</p>
      <?php endif; ?>

    </form>
    <?php endif; ?>
  </section>

  <!-- Historique : réalisations des quêtes en cours -->
  <section class="journal-bloc" id="historique">
    <h2>Mon historique</h2>

    <?php if (!$historique): ?>
    <p class="journal-vide">Aucune activité terminée pour le moment.</p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>Date</th>
          <th>Quête</th>
          <th>Activité</th>
          <th>Objectif</th>
          <th>Type</th>
          <th>Ressenti</th>
          <th>Note ou preuve</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($historique as $h): ?>
        <tr>
          <td><?= journalDate($h['date_validation']) ?></td>
          <td><?= journalEchapper($h['titre_quete']) ?></td>
          <td><?= journalEchapper($h['nom']) ?></td>
          <td><?= journalEchapper(journalObjectif($h)) ?></td>
          <td><?= journalEchapper($h['nom_type']) ?></td>
          <td><?= $h['ressenti'] !== null ? journalEchapper($h['ressenti']) . '/5' : '-' ?></td>
          <td class="journal-description"><?= ($h['note_preuve'] ?? '') !== '' ? journalEchapper($h['note_preuve']) : '-' ?></td>
          <td>
            <div class="journal-actions-activite">
              <a class="journal-bouton" href="journal.php?modifier=<?= (int) $h['id_activite'] ?>#terminer">Modifier</a>
              <?php if (!$h['quete_validee']): ?>
              <form action="journal.php" method="post" data-confirm="Annuler cette réalisation ? L'activité repassera « en attente ».">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="action" value="supprimer">
                <input type="hidden" name="id_activite" value="<?= (int) $h['id_activite'] ?>">
                <button type="submit" class="journal-bouton journal-supprimer">Annuler</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?php endif; ?>
  </section>

</main>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/journal.js"></script>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>
