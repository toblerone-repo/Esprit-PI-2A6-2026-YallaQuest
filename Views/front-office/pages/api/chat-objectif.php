<?php
declare(strict_types=1);

use function YallaQuest\Objectifs\generer_suggestions;
use function YallaQuest\Objectifs\normaliser;
use function YallaQuest\Objectifs\validerDemande;

require_once __DIR__ . '/../../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../../Controllers/objectifC.php';
require_once __DIR__ . '/../../../../Controllers/AssistantObjectif.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function repondreJson(array $reponse, int $statut = 200): never
{
    http_response_code($statut);
    echo json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    repondreJson(['error' => 'Cette requête doit être envoyée par POST.'], 405);
}

$sessionResponseJson = true;
require_once __DIR__ . '/../../../../session.php';
if (!AuthController::isAuthenticated() || (int) $_SESSION['user_id'] < 1) {
    repondreJson(['error' => 'Connecte-toi pour utiliser l’assistant.'], 401);
}
if (!AuthController::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    repondreJson(['error' => 'Jeton de sécurité invalide. Recharge la page.'], 403);
}
$idUtilisateur = (int) $_SESSION['user_id'];
session_write_close();

if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0])) !== 'application/json') {
    repondreJson(['error' => 'Cette requête accepte uniquement du JSON.'], 415);
}
$corps = file_get_contents('php://input', false, null, 0, 8193);
if ($corps === false || strlen($corps) > 8192) {
    repondreJson(['error' => 'Le message est trop long.'], 413);
}

try {
    $json = json_decode($corps, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($json) || array_is_list($json)) {
        repondreJson(['error' => 'Le message doit être un objet JSON.'], 400);
    }
    $demande = validerDemande($json);

    config::getConnexion(throwOnError: true);
    $utilisateur = (new AuthController())->findById($idUtilisateur);
    if (!$utilisateur || $utilisateur->getStatut() === 'bloque') {
        repondreJson(['error' => 'Cette session ne permet plus d’utiliser l’assistant.'], 401);
    }
    if (!in_array($utilisateur->getRole(), Utilisateur::ROLES, true)) {
        repondreJson(['error' => 'Ce compte n’a pas accès à l’assistant.'], 403);
    }

    $objectifs = new ObjectifC();
    $categories = array_map('YallaQuest\Objectifs\normaliser', array_column($objectifs->listerCategories(), 'nom', 'id_categorie'));
    $competences = array_map('YallaQuest\Objectifs\normaliser', array_column($objectifs->listerCompetences(), 'nom', 'id_competence'));
    if (!$categories || !$competences) {
        repondreJson(['error' => 'Aucune catégorie ou compétence n’est disponible pour le moment.'], 503);
    }
    $resultat = generer_suggestions($demande, $categories, $competences);
    header('X-YallaQuest-Suggestions: ' . $resultat['source']);
    repondreJson($resultat['suggestions']);
} catch (JsonException $e) {
    repondreJson(['error' => 'Le message JSON est invalide.'], 400);
} catch (InvalidArgumentException $e) {
    repondreJson(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('Assistant objectif : ' . $e->getMessage());
    repondreJson(['error' => 'L’assistant est indisponible pour le moment.'], 503);
}
