<?php
// Eya : types d’activité. Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'types-activite';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();

require_once __DIR__ . '/../../../Controllers/typeActC.php';
$typeActC = new TypeActC();

/* ---------- Ajout d'un type (POST) ---------- */
$erreurs = [];
$valeurs = ['nom' => '', 'unite_mesure' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $v) {
        $valeurs[$cle] = is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }
    $erreurs = $typeActC->verifierType($valeurs);
    if (empty($erreurs)) {
        $typeActC->addType(new TypeAct(null, $valeurs['nom'], $valeurs['unite_mesure']));
        $_SESSION['journal_admin_message'] = ['succes', "Le type « " . $valeurs['nom'] . " (" . $valeurs['unite_mesure'] . ") » a été ajouté."];
        header('Location: types-activite.php#liste');
        exit;
    }
}

$message = $_SESSION['journal_admin_message'] ?? null;
unset($_SESSION['journal_admin_message']);

$types = $typeActC->listTypes();

function e($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<?php
$title           = "Types d'activité - Administration YallaQuest";
$currentPage     = 'types-activite';
require_once __DIR__ . '/../partials/head.php';
?>


<div class="journal-admin">

  <div class="journal-entete-page">
    <div>
      <p class="journal-sous-titre">Journal d'activité</p>
      <h1>Types d'activité</h1>
    </div>
    <a class="journal-bouton journal-principal" href="#formulaire">+ Nouveau type</a>
  </div>

  <?php if ($message): ?>
  <p class="journal-message journal-<?= e($message[0]) ?>" role="<?= $message[0] === 'erreur' ? 'alert' : 'status' ?>"><?= e($message[1]) ?></p>
  <?php endif; ?>

  <!-- Liste des types -->
  <section class="journal-panneau" id="liste">
    <div class="journal-entete-panneau">
      <h2>Liste des types</h2>
      <p class="journal-aide"><?= count($types) ?> type(s) (un type par nom et unité de mesure)</p>
    </div>

    <?php if (!$types): ?>
    <p class="journal-vide">Aucun type d'activité pour le moment. Ajoute le premier avec le formulaire ci-dessous.</p>
    <?php else: ?>
    <div class="journal-tableau">
      <table>
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>Unité de mesure</th>
          <th>Activités</th>
          <th>Quêtes</th>
          <th>Actions</th>
        </tr>
        <?php foreach ($types as $t): ?>
        <tr>
          <td><?= (int) $t['id_type_act'] ?></td>
          <td><strong><?= e($t['nom']) ?></strong></td>
          <td><?= e($t['unite_mesure'] ?? '-') ?></td>
          <td><span class="journal-nombre"><?= (int) $t['nb_activites'] ?></span></td>
          <td><span class="journal-nombre"><?= (int) $t['nb_quetes'] ?></span></td>
          <td>
            <div class="journal-actions">
              <a class="journal-bouton journal-petit" href="updateTypeActivite.php?id=<?= (int) $t['id_type_act'] ?>">Modifier</a>
              <?php if ((int) $t['nb_activites'] > 0): ?>
              <button type="button" class="journal-bouton journal-petit" disabled title="Utilisé par <?= (int) $t['nb_activites'] ?> activité(s)">Supprimer</button>
              <?php else: ?>
              <form action="deleteTypeActivite.php" method="post" data-confirm="Supprimer définitivement le type « <?= e($t['nom']) ?> (<?= e($t['unite_mesure'] ?? '') ?>) » ?">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= (int) $t['id_type_act'] ?>">
                <button type="submit" class="journal-bouton journal-petit journal-supprimer">Supprimer</button>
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

  <!-- Formulaire : ajouter un type -->
  <section class="journal-panneau" id="formulaire">
    <div class="journal-entete-panneau">
      <h2>Ajouter un type</h2>
      <p class="journal-aide">Même activité avec une autre unité : crée un nouveau type.</p>
    </div>

    <form action="types-activite.php#formulaire" method="post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <?php require __DIR__ . '/type-activite-formulaire.php'; ?>
      <div class="journal-boutons-formulaire">
        <button type="submit" class="journal-bouton journal-principal">Enregistrer</button>
        <button type="reset" class="journal-bouton">Annuler</button>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/journal.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
