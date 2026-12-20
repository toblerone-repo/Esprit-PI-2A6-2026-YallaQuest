<?php
// Modèle de configuration de la connexion Google / GitHub / Microsoft (OAuth 2.0 / OpenID Connect).
// Copier ce fichier, le remplir, puis le placer HORS du dépôt sous le nom yallaquest-oauth.php :
//   Windows + XAMPP : C:\xampp\yallaquest-oauth.php ; macOS / Linux : ~/.yallaquest/yallaquest-oauth.php
// (ou, à défaut, à la racine du projet sous le nom oauth.config.php, ignoré par Git).
// Les variables d'environnement du même nom sont prioritaires. Un fournisseur laissé vide reste masqué.

return [
    // Adresse du site, sans « / » final. Exemple XAMPP : http://localhost/Esprit-PI-2A6-2026-YallaQuest
    'OAUTH_BASE_URL' => '',

    // URI de redirection à déclarer chez chaque fournisseur :
    //   {OAUTH_BASE_URL}/index.php?action=oauth-callback&provider=google   (ou github, microsoft)
    'OAUTH_GOOGLE_CLIENT_ID' => '',
    'OAUTH_GOOGLE_CLIENT_SECRET' => '',

    'OAUTH_GITHUB_CLIENT_ID' => '',
    'OAUTH_GITHUB_CLIENT_SECRET' => '',

    'OAUTH_MICROSOFT_CLIENT_ID' => '',
    'OAUTH_MICROSOFT_CLIENT_SECRET' => '',
];
