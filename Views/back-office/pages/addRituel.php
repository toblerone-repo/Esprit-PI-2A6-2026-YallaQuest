<?php
// Darine : ajout d'un rituel d'éveil (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'rituels';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD RITUEL] Create : la liste des totems ne propose que ceux qui n'ont pas encore de rituel. */

require_once __DIR__ . '/../../../Controllers/rituelC.php';

$errors = [];
$rituelC = new RituelC();
$totems = $rituelC->totemsDisponibles();
$v = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ['type' => 'webcam', 'min_requis' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_totem'], $_POST['consigne'])) {
    $errors = $rituelC->verifierRituel($_POST);
    if (empty($errors)) {
        $rituelC->addRituel(RituelC::rituelDepuisPost($_POST));
        $_SESSION['flash_rituels'] = ['type' => 'succes', 'texte' => 'Le rituel a été ajouté.'];
        header('Location: rituels.php');
        exit;
    }
}

$title = 'Ajouter un rituel | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Nouveau rituel</h1>
    </div>
    <a class="competences-admin-bouton" href="rituels.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2>Ajouter un rituel d'éveil</h2>
    </div>

    <?php if (empty($totems)): ?>
      <p class="competences-admin-vide">
        Tous les totems ont déjà un rituel. <a href="addTotem.php">Créez un nouveau totem</a>
        ou <a href="rituels.php">modifiez un rituel existant</a>.
      </p>
    <?php else: ?>
      <?php require __DIR__ . '/form-rituel.php'; ?>
    <?php endif; ?>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/rituel-admin.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
