<?php
// Darine : décision de l'admin sur une photo de rituel. Houssem : protection CSRF.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · MODÉRATION] Reçoit en POST depuis moderation-rituels.php :
   id (tentative), decision (validee / rejetee), motif (obligatoire pour un refus). */

require_once __DIR__ . '/../../../Controllers/rituelC.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $decision = (string) ($_POST['decision'] ?? '');
    $erreur = (new RituelC())->deciderTentative((int) $_POST['id'], $decision, $_POST['motif'] ?? '');

    $_SESSION['flash_moderation'] = $erreur === ''
        ? ['type' => 'succes', 'texte' => $decision === 'validee' ? 'Photo validée : le totem du membre est éveillé.' : 'Photo rejetée : le membre verra le motif et pourra réessayer.']
        : ['type' => 'erreur', 'texte' => $erreur, 'id' => (int) $_POST['id']];
}

header('Location: moderation-rituels.php');
exit;
