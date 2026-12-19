<?php
// Eya : suppression d'une activité (même forme que deleteproduit.php du cours). Houssem : protection CSRF.
// Une activité déjà réalisée par des membres n'est jamais supprimée : leur historique (realiser) est conservé.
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

require_once __DIR__ . '/../../../Controllers/activiteQueteC.php';

$id = $_POST['id'] ?? null;
$resultat = 0;
if (is_string($id) && ctype_digit($id)) {
    $activiteC = new ActiviteQueteC();
    $nbRealisations = $activiteC->nbRealisations((int) $id);
    $resultat = $activiteC->deleteActivite((int) $id);
}

if ($resultat === 1) {
    $_SESSION['journal_admin_message'] = ['succes', "L'activité a été supprimée."];
} elseif ($resultat === -1) {
    $_SESSION['journal_admin_message'] = ['erreur', "Suppression impossible : cette activité a déjà été réalisée par "
        . max(1, (int) ($nbRealisations ?? 0)) . " membre(s). Elle est conservée pour préserver leur historique ; tu peux la modifier."];
} else {
    $_SESSION['journal_admin_message'] = ['erreur', "Cette activité n'existe pas ou a déjà été supprimée."];
}

header('Location: activites.php#liste');
exit;
