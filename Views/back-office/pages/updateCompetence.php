<?php
// Darine : modification d'une compétence (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD COMPÉTENCE] Update :
   la compétence est lue par son id (GET à l'ouverture, POST à l'envoi),
   le formulaire est pré-rempli, puis l'objet Competence est enregistré. */

require_once __DIR__ . '/../../../Controllers/competenceC.php';
require_once __DIR__ . '/../../../Models/competence.php';

$errors = [];
$competenceC = new CompetenceC();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
$c = (is_string($id) && ctype_digit($id)) ? $competenceC->getCompetence((int) $id) : false;
if (!$c) {
    $_SESSION['flash_competences'] = ['type' => 'erreur', 'texte' => "Cette compétence n'existe pas ou a été supprimée."];
    header('Location: competences.php');
    exit;
}
$id = (int) $c['id_competence'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'], $_POST['pourcentage'])) {
    $errors = $competenceC->verifierCompetence($_POST, $id);

    // Sans nouvelle image, on garde le visuel actuel.
    $visuel = $c['visuel'];
    if (empty($errors)) {
        $envoi = CompetenceC::enregistrerVisuel($_FILES['visuel'] ?? null, 'competences');
        if ($envoi['erreur'] !== '') {
            $errors['visuel'] = $envoi['erreur'];
        } elseif ($envoi['fichier'] !== null) {
            $visuel = $envoi['fichier'];
        }
    }

    if (empty($errors)) {
        $description = trim((string) $_POST['description']);
        $competence = new Competence(
            $id,
            trim((string) $_POST['nom']),
            $description !== '' ? $description : null,
            $visuel,
            (float) $_POST['pourcentage']
        );
        $competenceC->updateCompetence($competence);
        if ($visuel !== $c['visuel']) {
            CompetenceC::supprimerVisuel($c['visuel'], 'competences'); // ancienne image remplacée
        }
        $_SESSION['flash_competences'] = ['type' => 'succes', 'texte' => 'La compétence a été modifiée.'];
        header('Location: competences.php');
        exit;
    }
}

// Après une erreur, le formulaire réaffiche la saisie ; sinon les valeurs enregistrées.
$valeurs = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ['nom' => $_POST['nom'] ?? '', 'pourcentage' => $_POST['pourcentage'] ?? '', 'description' => $_POST['description'] ?? '']
    : ['nom' => $c['nom'], 'pourcentage' => CompetenceC::formatPourcentage($c['pourcentage'] ?? 0), 'description' => $c['description'] ?? ''];
$valeur = fn(string $champ) => htmlspecialchars(is_string($valeurs[$champ]) ? $valeurs[$champ] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ])
    ? '<p class="message-erreur">' . htmlspecialchars($errors[$champ], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '';
$reste = 100 - $competenceC->totalPourcentages($id);

$title = 'Modifier une compétence | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Modifier une compétence</h1>
    </div>
    <a class="competences-admin-bouton" href="competences.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2><?= htmlspecialchars($c['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
      <p class="competences-admin-info">Objectif maximal possible pour cette compétence : <?= htmlspecialchars(CompetenceC::formatPourcentage($reste), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> %</p>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="competences-admin-champs">
        <div class="competences-admin-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" maxlength="50" required data-regex="libelle" value="<?= $valeur('nom') ?>">
          <?= $erreur('nom') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="pourcentage">Objectif : part de l'XP à viser (%)</label>
          <input type="number" id="pourcentage" name="pourcentage" data-regex="pourcentage" min="0" max="100" required value="<?= $valeur('pourcentage') ?>">
          <?= $erreur('pourcentage') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="visuel">Nouveau visuel (laisser vide pour garder l'actuel)</label>
          <?php if (!empty($c['visuel'])): ?>
            <img class="competences-admin-visuel competences-admin-visuel-actuel" src="../../img/competences/<?= htmlspecialchars(rawurlencode($c['visuel']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?v=<?= (int) @filemtime(__DIR__ . '/../../img/competences/' . basename((string) $c['visuel'])) ?>" alt="Visuel actuel">
          <?php endif; ?>
          <input type="file" id="visuel" name="visuel" accept=".jpg,.jpeg,.png,.webp">
          <?= $erreur('visuel') ?>
        </div>
      </div>

      <div class="competences-admin-champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="255"><?= $valeur('description') ?></textarea>
        <?= $erreur('description') ?>
      </div>

      <div class="competences-admin-boutons">
        <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer les modifications</button>
        <a class="competences-admin-bouton" href="competences.php">Annuler</a>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
