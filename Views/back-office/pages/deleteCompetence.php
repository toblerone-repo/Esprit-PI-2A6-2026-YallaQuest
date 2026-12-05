<?php
// Darine : suppression d'une compétence (CRUD). Houssem : protection CSRF.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD COMPÉTENCE] Delete (comme deletecategorie.php du cours) :
   cette page n'affiche rien, elle reçoit l'id envoyé en POST par le bouton
   « Supprimer » de competences.php, appelle le contrôleur et revient à la liste. */

require_once __DIR__ . '/../../../Controllers/competenceC.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && ctype_digit((string) $_POST['id'])) {
    $competenceC = new CompetenceC();
    $nb = $competenceC->deleteCompetence((int) $_POST['id']);

    if ($nb === 1) {
        $_SESSION['flash_competences'] = ['type' => 'succes', 'texte' => 'La compétence a été supprimée.'];
    } elseif ($nb === -1) {
        $_SESSION['flash_competences'] = ['type' => 'erreur', 'texte' => "Impossible de supprimer cette compétence : elle est encore liée à un totem, à des quêtes, à des objectifs ou à l'XP des membres. Supprimez d'abord son totem."];
    } else {
        $_SESSION['flash_competences'] = ['type' => 'erreur', 'texte' => "Cette compétence n'existe pas ou a déjà été supprimée."];
    }
}

header('Location: competences.php');
exit;
