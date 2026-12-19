<?php
// Darine : ajout d'une compétence (CRUD). Houssem : protection CSRF/XSS.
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

/* [DARINE · CRUD COMPÉTENCE] Create : formulaire d'ajout d'une compétence, avec
   contrôle de saisie, création de l'objet Competence, appel du contrôleur,
   puis retour à la liste. */

require_once __DIR__ . '/../../../Controllers/competenceC.php';
require_once __DIR__ . '/../../../Models/competence.php';

$errors = [];
$competenceC = new CompetenceC();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'], $_POST['pourcentage'])) {
    $errors = $competenceC->verifierCompetence($_POST);

    if (empty($errors)) {
        // Le visuel est facultatif pour une compétence.
        $envoi = CompetenceC::enregistrerVisuel($_FILES['visuel'] ?? null, 'competences');
        if ($envoi['erreur'] !== '') {
            $errors['visuel'] = $envoi['erreur'];
        }
    }

    if (empty($errors)) {
        $description = trim((string) $_POST['description']);
        $competence = new Competence(
            null, // id
            trim((string) $_POST['nom']),
            $description !== '' ? $description : null,
            $envoi['fichier'],
            (float) $_POST['pourcentage']
        );
        $competenceC->addCompetence($competence);
        $_SESSION['flash_competences'] = ['type' => 'succes', 'texte' => 'La compétence a été ajoutée.'];
        header('Location: competences.php');
        exit;
    }
}

$reste = 100 - $competenceC->totalPourcentages();
$valeur = fn(string $champ) => htmlspecialchars(is_string($_POST[$champ] ?? null) ? $_POST[$champ] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$erreur = fn(string $champ) => isset($errors[$champ])
    ? '<p class="message-erreur">' . htmlspecialchars($errors[$champ], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '';

$title = 'Ajouter une compétence | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Nouvelle compétence</h1>
    </div>
    <a class="competences-admin-bouton" href="competences.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2>Ajouter une compétence</h2>
      <p class="competences-admin-info">Objectif encore disponible : <?= htmlspecialchars(CompetenceC::formatPourcentage($reste), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> %</p>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <div class="competences-admin-champs">
        <div class="competences-admin-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" maxlength="50" required data-regex="libelle" placeholder="Ex : Force" value="<?= $valeur('nom') ?>">
          <?= $erreur('nom') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="pourcentage">Objectif : part de l'XP à viser (%)</label>
          <input type="number" id="pourcentage" name="pourcentage" data-regex="pourcentage" min="0" max="100" required placeholder="Ex : 20" value="<?= $valeur('pourcentage') ?>">
          <?= $erreur('pourcentage') ?>
        </div>
        <div class="competences-admin-champ">
          <label for="visuel">Visuel de la compétence (facultatif)</label>
          <input type="file" id="visuel" name="visuel" accept=".jpg,.jpeg,.png,.webp">
          <?= $erreur('visuel') ?>
        </div>
      </div>

      <div class="competences-admin-champ">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" maxlength="255" placeholder="Ex : Renforcement musculaire"><?= $valeur('description') ?></textarea>
        <?= $erreur('description') ?>
      </div>

      <div class="competences-admin-boutons">
        <button type="submit" class="competences-admin-bouton competences-admin-bouton-principal">Enregistrer</button>
        <a class="competences-admin-bouton" href="competences.php">Annuler</a>
      </div>
    </form>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/regex.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
