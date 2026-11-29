<?php
// Eya : suppression d'un type d'activité (même forme que deletecategorie.php du cours). Houssem : protection CSRF.
// Un type utilisé par des activités n'est jamais supprimé (et ses activités non plus).
require_once __DIR__ . '/../../../Controllers/AuthController.php';
AuthController::getCsrfToken();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('La suppression doit être envoyée par POST.');
}
if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/typeActC.php';

$id = $_POST['id'] ?? null;
$resultat = 0;
$nbActivites = 0;
if (is_string($id) && ctype_digit($id)) {
    $typeActC = new TypeActC();
    $nbActivites = $typeActC->nbActivites((int) $id);
    $resultat = $typeActC->deleteType((int) $id);
}

if ($resultat === 1) {
    $_SESSION['journal_admin_message'] = ['succes', "Le type d'activité a été supprimé."];
} elseif ($resultat === -1) {
    $_SESSION['journal_admin_message'] = ['erreur', "Suppression impossible : ce type est utilisé par "
        . max(1, $nbActivites) . " activité(s). Modifie d'abord ces activités pour leur donner un autre type."];
} else {
    $_SESSION['journal_admin_message'] = ['erreur', "Ce type d'activité n'existe pas ou a déjà été supprimé."];
}

header('Location: types-activite.php#liste');
exit;
