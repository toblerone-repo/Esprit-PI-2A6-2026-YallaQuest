<?php
// Darine : affiche la photo d'un rituel en attente (admin uniquement).
/* Les photos sont dans Views/img/rituels/, dossier fermé au navigateur (Views/img/rituels/.htaccess).
   Cette page vérifie le rôle admin, puis envoie l'image : photoRituel.php?id=ID_TENTATIVE */
require_once __DIR__ . '/../../../session.php'; // démarre la session (pas de formulaire ici, donc pas de getCsrfToken)
require_once __DIR__ . '/../../../Controllers/AuthController.php';
AuthController::requireRole('admin');

require_once __DIR__ . '/../../../Controllers/rituelC.php';

$id = $_GET['id'] ?? null;
$tentative = (is_string($id) && ctype_digit($id)) ? (new RituelC())->getTentative((int) $id) : false;
$fichier = $tentative['preuve'] ?? null;
$chemin = is_string($fichier) && preg_match('/^rituel_[a-f0-9]{16}\.(jpg|png|webp)$/', $fichier)
    ? RituelC::dossierPreuves() . '/' . $fichier : null;

if ($chemin === null || !is_file($chemin)) {
    http_response_code(404);
    exit('Photo introuvable.');
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $types[pathinfo($chemin, PATHINFO_EXTENSION)]);
header('Content-Length: ' . filesize($chemin));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store'); // photo personnelle : pas de cache partagé
readfile($chemin);
