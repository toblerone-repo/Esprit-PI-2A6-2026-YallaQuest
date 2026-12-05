<?php
// Eya : modification d'un type d'activité (même forme que updatecategorie.php du cours). Houssem : protection CSRF/XSS.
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

require_once __DIR__ . '/../../../Controllers/typeActC.php';
$typeActC = new TypeActC();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
$typeActuel = is_string($id) && ctype_digit($id) ? $typeActC->getType((int) $id) : false;
if (!$typeActuel) {
    $_SESSION['journal_admin_message'] = ['erreur', "Ce type d'activité n'existe pas."];
    header('Location: types-activite.php#liste');
    exit;
}
$id = (int) $id;

$erreurs = [];
$valeurs = ['nom' => $typeActuel['nom'], 'unite_mesure' => (string) ($typeActuel['unite_mesure'] ?? '')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $v) {
        $valeurs[$cle] = is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }
    $erreurs = $typeActC->verifierType($valeurs, $id);
    if (empty($erreurs)) {
        $typeActC->updateType(new TypeAct($id, $valeurs['nom'], $valeurs['unite_mesure']));
        $_SESSION['journal_admin_message'] = ['succes', "Le type « " . $valeurs['nom'] . " (" . $valeurs['unite_mesure'] . ") » a été modifié."];
        header('Location: types-activite.php#liste');
        exit;
    }
}
$nbActivites = $typeActC->nbActivites($id);

function e($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$title = "Modifier un type d'activité - Administration YallaQuest";
require_once __DIR__ . '/../partials/head.php';
?>

<div class="journal-admin">

  <div class="journal-entete-page">
    <div>
      <p class="journal-sous-titre">Journal d'activité</p>
      <h1>Modifier un type</h1>
    </div>
    <a class="journal-bouton" href="types-activite.php#liste">Retour aux types</a>
  </div>

  <section class="journal-panneau" id="formulaire">
    <div class="journal-entete-panneau">
      <h2>Type n° <?= $id ?></h2>
      <p class="journal-aide"><?= $nbActivites > 0 ? "Utilisé par $nbActivites activité(s) : la modification s'appliquera à toutes." : "Utilisé par aucune activité." ?></p>
    </div>

    <?php if (!empty($erreurs)): ?>
    <p class="journal-message journal-erreur" role="alert">Corrige les champs signalés.</p>
    <?php endif; ?>

    <form action="updateTypeActivite.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <?php require __DIR__ . '/type-activite-formulaire.php'; ?>
      <div class="journal-boutons-formulaire">
        <button type="submit" class="journal-bouton journal-principal">Enregistrer les modifications</button>
        <a class="journal-bouton" href="types-activite.php#liste">Annuler</a>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
