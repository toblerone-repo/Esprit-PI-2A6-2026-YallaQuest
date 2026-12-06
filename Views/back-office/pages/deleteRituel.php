<?php
// Darine : suppression d'un rituel d'éveil (CRUD). Houssem : protection CSRF.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD RITUEL] Delete : reçoit l'id en POST depuis rituels.php, supprime, puis revient à la liste. */

require_once __DIR__ . '/../../../Controllers/rituelC.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $nb = (new RituelC())->deleteRituel((int) $_POST['id']);

    $_SESSION['flash_rituels'] = $nb === 1
        ? ['type' => 'succes', 'texte' => 'Le rituel a été supprimé.']
        : ['type' => 'erreur', 'texte' => "Ce rituel n'existe pas ou a déjà été supprimé."];
}

header('Location: rituels.php');
exit;
