<?php
// Darine : modification d'un totem (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'totems';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD TOTEM] Update:
   formulaire pré-rempli, la compétence actuelle est sélectionnée dans la liste. */

require_once __DIR__ . '/../../../Controllers/totemC.php';
require_once __DIR__ . '/../../../Models/totem.php';

$errors = [];
$totemC = new TotemC();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
$t = (is_string($id) && ctype_digit($id)) ? $totemC->getTotem((int) $id) : false;
if (!$t) {
    $_SESSION['flash_totems'] = ['type' => 'erreur', 'texte' => "Ce totem n'existe pas ou a été supprimé."];
    header('Location: totems.php');
    exit;
}
$id = (int) $t['id_totem'];
$competences = $totemC->competencesDisponibles($id); // sans totem + celle de ce totem

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'], $_POST['seuil'], $_POST['id_competence'])) {
    $errors = $totemC->verifierTotem($_POST, $id);

    // Sans nouveau fichier, on garde le modèle 3D actuel.
    $visuel = $t['visuel'];
    if (empty($errors)) {
        $envoi = TotemC::enregistrerModele3d($_FILES['visuel'] ?? null);
        if ($envoi['erreur'] !== '') {
            $errors['visuel'] = $envoi['erreur'];
        } elseif ($envoi['fichier'] !== null) {
            $visuel = $envoi['fichier'];
        }
    }

    if (empty($errors)) {
        $totem = new Totem(
            $id,
            trim((string) $_POST['nom']),
            $visuel,
            trim((string) $_POST['description']),
            (int) $_POST['seuil'],
            (int) $_POST['id_competence'],
            trim((string) ($_POST['histoire'] ?? '')) ?: null
        );
        $totemC->updateTotem($totem);
        if ($visuel !== $t['visuel']) {
            TotemC::supprimerModele3d($t['visuel']); // ancien modèle remplacé
        }
        $_SESSION['flash_totems'] = ['type' => 'succes', 'texte' => 'Le totem a été modifié.'];
        header('Location: totems.php');
        exit;
    }
}

$valeurs = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ['nom' => $_POST['nom'] ?? '', 'seuil' => $_POST['seuil'] ?? '', 'description' => $_POST['description'] ?? '', 'histoire' => $_POST['histoire'] ?? '', 'id_competence' => $_POST['id_competence'] ?? '']
    : ['nom' => $t['nom'], 'seuil' => (string) $t['seuil'], 'description' => $t['description'], 'histoire' => (string) ($t['histoire'] ?? ''), 'id_competence' => (string) $t['id_competence']];
$valeur = fn(string $champ) => htmlspecialchars(is_string($valeurs[$champ]) ? $valeurs[$champ] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ])
    ? '<p class="message-erreur">' . htmlspecialchars($errors[$champ], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '';

$title = 'Modifier un totem | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <h1>Modifier un totem</h1>
    </div>
    <a class="competences-admin-bouton" href="totems.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2><?= htmlspecialchars($t['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="competences-admin-champs">
        <div class="competences-admin-champ">
          <label for="nom">Nom du totem</label>
          <input type="text" id="nom" name="nom" maxlength="50" required data-regex="libelle" value="<?= $valeur('nom') ?>">
          <?= $erreur('nom') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="id_competence">Compétence</label>
          <select id="id_competence" name="id_competence" required>
            <option value="">Choisir…</option>
            <?php foreach ($competences as $competence) { ?>
              <option value="<?= (int) $competence['id_competence'] ?>" <?= $valeurs['id_competence'] === (string) $competence['id_competence'] ? 'selected' : '' ?>><?= htmlspecialchars($competence['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
            <?php } ?>
          </select>
          <?= $erreur('id_competence') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="seuil">Seuil d'XP</label>
          <input type="number" id="seuil" name="seuil" data-regex="seuil" min="0" step="10" required value="<?= $valeur('seuil') ?>">
          <?= $erreur('seuil') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="visuel">Nouveau modèle 3D (.glb, laisser vide pour garder l'actuel)</label>
          <model-viewer class="competences-admin-modele-3d" src="../../models/totems/<?= htmlspecialchars(rawurlencode($t['visuel']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        alt="Modèle actuel" auto-rotate camera-controls></model-viewer>
          <input type="file" id="visuel" name="visuel" accept=".glb">
          <?= $erreur('visuel') ?>
        </div>
      </div>

      <div class="competences-admin-champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="255" required><?= $valeur('description') ?></textarea>
        <?= $erreur('description') ?>
      </div>

      <div class="competences-admin-champ">
        <label for="histoire">Histoire (facultative, affichée sur la page du totem une fois éveillé ; une ligne vide sépare les paragraphes)</label>
        <textarea id="histoire" name="histoire" rows="8" maxlength="3000"><?= $valeur('histoire') ?></textarea>
        <?= $erreur('histoire') ?>
      </div>

      <div class="competences-admin-boutons">
        <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer les modifications</button>
        <a class="competences-admin-bouton" href="totems.php">Annuler</a>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<script type="module" nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
