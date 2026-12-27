<?php
// Dictionnaire français => anglais pour Views/js/yq-langue.js (textes ajoutés par JavaScript).
// Chargé par Controllers/langue.php avec ?v=<date du fichier> : mis en cache par le navigateur.
declare(strict_types=1);

$dico = is_file(__DIR__ . '/en.php') ? require __DIR__ . '/en.php' : [];
// Traductions automatiques des contenus de la base (Controllers/traductionAuto.php) ; le dictionnaire reste prioritaire.
define('YQ_LANGUE_ACTIVE', true);   // pas de traduction de cette réponse
require_once __DIR__ . '/../Controllers/langue.php';
try {
    $dico['textes'] = ($dico['textes'] ?? []) + yqAutoTraductions();
} catch (Throwable $e) {
    error_log('Traduction auto : ' . $e->getMessage());
}
header('Content-Type: application/javascript; charset=UTF-8');
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
echo 'window.YQ_I18N=', json_encode([
    'textes' => (object) ($dico['textes'] ?? []),
    'motifs' => (object) ($dico['motifs'] ?? []),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE), ';';
