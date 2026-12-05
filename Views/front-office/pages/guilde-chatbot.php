<?php
// Guildes · chatbot : point d'entrée appelé par chatbot.js. Affiche en JSON la réponse préparée par GuildeChatbotC.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
AuthController::getCsrfToken();
require_once __DIR__ . '/../../../Controllers/guildeMetiers/guildeChatbotC.php';

['code' => $code, 'donnees' => $donnees] = GuildeChatbotC::repondre();
http_response_code($code);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
