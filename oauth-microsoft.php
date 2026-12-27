<?php
// Retour de la connexion Microsoft. Azure refuse les paramètres « ? » dans l'URI de redirection :
// cette adresse fixe l'action et le fournisseur, puis passe par le routeur habituel.
$_GET['action'] = 'oauth-callback';
$_GET['provider'] = 'microsoft';
require __DIR__ . '/index.php';
