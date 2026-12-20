<?php
// Darine : ajout d'un totem (CRUD). Houssem : protection CSRF/XSS.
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

/* [DARINE · CRUD TOTEM] Create :
   la liste déroulante des compétences vient de la base, comme celle des catégories. */

require_once __DIR__ . '/../../../Controllers/totemC.php';
require_once __DIR__ . '/../../../Models/totem.php';

$errors = [];
$totemC = new TotemC();
$competences = $totemC->competencesDisponibles(); // compétences qui n'ont pas encore de totem

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'], $_POST['seuil'], $_POST['id_competence'])) {
    $errors = $totemC->verifierTotem($_POST);

    // Le visuel (modèle 3D .glb) est obligatoire pour un totem (colonne NOT NULL).
    if (empty($errors)) {
        $envoi = TotemC::enregistrerModele3d($_FILES['visuel'] ?? null);
        if ($envoi['erreur'] !== '') {
            $errors['visuel'] = $envoi['erreur'];
        } elseif ($envoi['fichier'] === null) {
            $errors['visuel'] = "Le modèle 3D du totem est obligatoire.";
        }
    }

    if (empty($errors)) {
        $totem = new Totem(
            null, // id
            trim((string) $_POST['nom']),
            $envoi['fichier'],
            trim((string) $_POST['description']),
            (int) $_POST['seuil'],
            (int) $_POST['id_competence'],
            trim((string) ($_POST['histoire'] ?? '')) ?: null
        );
        $totemC->addTotem($totem);
        $_SESSION['flash_totems'] = ['type' => 'succes', 'texte' => 'Le totem a été ajouté.'];
        header('Location: totems.php');
        exit;
    }
}

$valeur = fn(string $champ) => htmlspecialchars(is_string($_POST[$champ] ?? null) ? $_POST[$champ] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ])
    ? '<p class="message-erreur">' . htmlspecialchars($errors[$champ], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '';

$title = 'Ajouter un totem | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <h1>Nouveau totem</h1>
    </div>
    <a class="competences-admin-bouton" href="totems.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2>Ajouter un totem</h2>
    </div>

    <?php if (empty($competences)): ?>
      <p class="competences-admin-vide">
        Toutes les compétences ont déjà un totem. <a href="addCompetence.php">Créez une nouvelle compétence</a>
        ou <a href="totems.php">modifiez un totem existant</a>.
      </p>
    <?php else: ?>
    <form action="" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <div class="competences-admin-champs">
        <div class="competences-admin-champ">
          <label for="nom">Nom du totem</label>
          <input type="text" id="nom" name="nom" maxlength="50" required data-regex="libelle" placeholder="Ex : Le Bélier" value="<?= $valeur('nom') ?>">
          <?= $erreur('nom') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="id_competence">Compétence</label>
          <select id="id_competence" name="id_competence" required>
            <option value="">Choisir…</option>
            <?php foreach ($competences as $competence) { ?>
              <option value="<?= (int) $competence['id_competence'] ?>" <?= (string) ($_POST['id_competence'] ?? '') === (string) $competence['id_competence'] ? 'selected' : '' ?>><?= htmlspecialchars($competence['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
            <?php } ?>
          </select>
          <?= $erreur('id_competence') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="seuil">Seuil d'XP</label>
          <input type="number" id="seuil" name="seuil" data-regex="seuil" min="0" step="10" required placeholder="Ex : 300" value="<?= $valeur('seuil') ?>">
          <?= $erreur('seuil') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="visuel">Modèle 3D du totem (.glb, 10 Mo max.)</label>
          <input type="file" id="visuel" name="visuel" accept=".glb" required>
          <?= $erreur('visuel') ?>
        </div>
      </div>

      <div class="competences-admin-champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="255" required placeholder="Ex : Symbole de puissance et de détermination"><?= $valeur('description') ?></textarea>
        <?= $erreur('description') ?>
      </div>

      <div class="competences-admin-champ">
        <label for="histoire">Histoire (facultative, affichée sur la page du totem une fois éveillé ; une ligne vide sépare les paragraphes)</label>
        <textarea id="histoire" name="histoire" rows="8" maxlength="3000"><?= $valeur('histoire') ?></textarea>
        <?= $erreur('histoire') ?>
      </div>

      <div class="competences-admin-boutons">
        <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer</button>
        <a class="competences-admin-bouton" href="totems.php">Annuler</a>
      </div>
    </form>
    <?php endif; ?>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
