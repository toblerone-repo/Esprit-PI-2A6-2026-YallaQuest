<?php
// Eya : modification d'une activité (même forme que updatecategorie.php du cours). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'activites';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/activiteQueteC.php';
require_once __DIR__ . '/../../../Controllers/typeActC.php';

$activiteC = new ActiviteQueteC();
$typeActC = new TypeActC();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
$activiteActuelle = is_string($id) && ctype_digit($id) ? $activiteC->getActivite((int) $id) : false;
if (!$activiteActuelle) {
    $_SESSION['journal_admin_message'] = ['erreur', "Cette activité n'existe pas."];
    header('Location: activites.php#liste');
    exit;
}
$id = (int) $id;

$erreurs = [];
$valeurs = [
    'nom' => $activiteActuelle['nom'],
    // Point décimal (motif « quantite » de regex.js) : 2.50 -> 2.5
    'quantite' => str_replace(',', '.', ActiviteQuete::formatQuantite($activiteActuelle['quantite'])),
    'description' => (string) ($activiteActuelle['description'] ?? ''),
    'id_quete' => (string) $activiteActuelle['id_quete'],
    'id_type_act' => (string) $activiteActuelle['id_type_act'],
];
$nbRealisations = $activiteC->nbRealisations($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $cle => $v) {
        $valeurs[$cle] = is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    }
    $erreurs = $activiteC->verifierActivite($valeurs, $id);
    // Déjà réalisée : la déplacer dans une autre quête fausserait l'historique et la progression des membres.
    if ($nbRealisations > 0 && (string) $valeurs['id_quete'] !== (string) $activiteActuelle['id_quete']) {
        $erreurs['id_quete'] = "Cette activité a déjà été réalisée par $nbRealisations membre(s) : elle ne peut pas changer de quête.";
    }
    if (empty($erreurs)) {
        $activite = new ActiviteQuete(
            $id,
            $valeurs['nom'],
            (float) str_replace(',', '.', $valeurs['quantite']),
            $valeurs['description'] === '' ? null : $valeurs['description'],
            (int) $valeurs['id_quete'],
            (int) $valeurs['id_type_act']
        );
        $activiteC->updateActivite($activite);
        $_SESSION['journal_admin_message'] = ['succes', "L'activité « " . $valeurs['nom'] . " » a été modifiée."];
        header('Location: activites.php?id_quete=' . (int) $valeurs['id_quete'] . '#liste');
        exit;
    }
}

$quetes = $activiteC->afficheQuetes();
$types = $typeActC->afficheTypes();

function e($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$title = 'Modifier une activité - Administration YallaQuest';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="journal-admin">

  <div class="journal-entete-page">
    <div>
      <p class="journal-sous-titre">Journal d'activité</p>
      <h1>Modifier une activité</h1>
    </div>
    <a class="journal-bouton" href="activites.php#liste">Retour aux activités</a>
  </div>

  <section class="journal-panneau" id="formulaire">
    <div class="journal-entete-panneau">
      <h2>Activité n° <?= $id ?></h2>
      <p class="journal-aide"><?= $nbRealisations > 0 ? "Déjà réalisée par $nbRealisations membre(s) : la quête associée ne peut plus changer." : "Pas encore réalisée par un membre." ?></p>
    </div>

    <?php if (!empty($erreurs)): ?>
    <p class="journal-message journal-erreur" role="alert">Corrige les champs signalés.</p>
    <?php endif; ?>

    <form action="updateActivite.php" method="post">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <?php require __DIR__ . '/activite-formulaire.php'; ?>
      <div class="journal-boutons-formulaire">
        <button type="submit" class="journal-bouton journal-principal">Enregistrer les modifications</button>
        <a class="journal-bouton" href="activites.php#liste">Annuler</a>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
