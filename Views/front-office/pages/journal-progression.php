<?php
// Eya : progression des quêtes en cours du membre connecté, en JSON (lecture seule).
// Lue par Views/js/journal-progression.js pour afficher la barre sur la page Quêtes
// sans modifier le module Quêtes. Quêtes expirées exclues (date_fin < CURDATE()).
require_once __DIR__ . '/../../../Controllers/AuthController.php';
AuthController::getCsrfToken();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!AuthController::isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['connecte' => false]);
    exit;
}

require_once __DIR__ . '/../../../Controllers/realiserC.php';
$realiserC = new RealiserC();
echo json_encode([
    'connecte' => true,
    'programmations' => $realiserC->progressionMembre((int) $_SESSION['user_id']),
]);
