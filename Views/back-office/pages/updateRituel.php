<?php
// Darine : modification d'un rituel d'éveil (CRUD). Houssem : protection CSRF/XSS.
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

/* [DARINE · CRUD RITUEL] Update : formulaire pré-rempli avec le rituel existant. */

require_once __DIR__ . '/../../../Controllers/rituelC.php';

$errors = [];
$rituelC = new RituelC();

$id = $_POST['id'] ?? $_GET['id'] ?? null;
$r = (is_string($id) && ctype_digit($id)) ? $rituelC->getRituel((int) $id) : false;
if (!$r) {
    $_SESSION['flash_rituels'] = ['type' => 'erreur', 'texte' => "Ce rituel n'existe pas ou a été supprimé."];
    header('Location: rituels.php');
    exit;
}
$idRituel = (int) $r['id_rituel'];
$totems = $rituelC->totemsDisponibles($idRituel); // sans rituel + celui de ce rituel

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_totem'], $_POST['consigne'])) {
    $v = $_POST;
    $errors = $rituelC->verifierRituel($_POST, $idRituel);
    if (empty($errors)) {
        $rituelC->updateRituel(RituelC::rituelDepuisPost($_POST, $idRituel));
        $_SESSION['flash_rituels'] = ['type' => 'succes', 'texte' => 'Le rituel a été modifié.'];
        header('Location: rituels.php');
        exit;
    }
} else {
    // Valeurs de la base -> mêmes noms de champs que le formulaire.
    $v = [
        'id_totem' => $r['id_totem'],
        'type' => $r['type'],
        'consigne' => $r['consigne'],
        'exercice' => $r['exercice'],
        'objectif' => $r['objectif'],
        'requis' => $r['criteres']['requis'] ?? [],
        'interdits' => $r['criteres']['interdits'] ?? [],
        'min_requis' => $r['criteres']['min'] ?? '1',
    ];
}

$title = 'Modifier un rituel | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Modifier le rituel</h1>
    </div>
    <a class="competences-admin-bouton" href="rituels.php">← Retour à la liste</a>
  </div>

  <section class="competences-admin-bloc" id="formulaire">
    <div class="competences-admin-bloc-titre">
      <h2>Rituel n°<?= $idRituel ?></h2>
    </div>
    <?php require __DIR__ . '/form-rituel.php'; ?>
  </section>

</div>

<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/rituel-admin.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
