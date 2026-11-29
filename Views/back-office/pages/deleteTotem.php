<?php
// Darine : suppression d'un totem (CRUD). Houssem : protection CSRF.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD TOTEM] Delete (comme deleteproduit.php du cours) :
   reçoit l'id en POST depuis totems.php, supprime, puis revient à la liste. */

require_once __DIR__ . '/../../../Controllers/totemC.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $totemC = new TotemC();
    $nb = $totemC->deleteTotem((int) $_POST['id']);

    $_SESSION['flash_totems'] = $nb === 1
        ? ['type' => 'succes', 'texte' => 'Le totem a été supprimé.']
        : ['type' => 'erreur', 'texte' => "Ce totem n'existe pas ou a déjà été supprimé."];
}

header('Location: totems.php');
exit;
