<?php
/* Portail : début commun des pages d'authentification qui suivent la connexion
   (mot de passe oublié, deuxième vérification, Microsoft Authenticator, reconnaissance faciale).
   Même écran que login.php : fond granuleux, barre du site, cadre arrondi, titre Playfair.
   La page définit avant l'include :
     $pageTitle      titre de l'onglet
     $portailSur     petit sur-titre (ex. « Sécurité du compte »)
     $portailTitre   grand titre ; $portailTitreId : son id (aria-labelledby du panneau)
     $portailSous    phrase sous le titre (facultatif)
     $portailLarge   true pour un bloc de 560 px au lieu de 440 px (facultatif)
     $portailRouteur true si la page est servie par index.php (ajoute <base>)
     $portailSecurite true pour les pages de Dorra (deuxième vérification, visage) : seconde-auth.css
                     et la classe page-2fa, sur laquelle s'appuie profil.js
     $csrfToken, $cspNonce
   Puis elle écrit son contenu et termine par includes/portail-bas.php. */
$h ??= static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$portailTitreId ??= 'portailTitre';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= $h($csrfToken ?? '') ?>">
    <meta name="referrer" content="no-referrer">
    <?php if (!empty($portailRouteur)): ?>
    <base href="Views/front-office/pages/">
    <?php endif; ?>
    <title><?= $h($pageTitle ?? 'Yalla Quest') ?></title>
    <link rel="icon" href="../../img/logo.jpeg">
    <link rel="stylesheet" href="../../css/front-objectifs-styles.css">
    <link rel="stylesheet" href="../../css/portail-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/portail-auth.css') ?>">
    <link rel="stylesheet" href="../../css/seconde-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/seconde-auth.css') ?>">
</head>
<body class="yq-portail<?= !empty($portailSecurite) ? ' page-2fa' : '' ?>">
<?php include_once __DIR__ . '/navbar.php'; ?>
    <main class="yq-p" id="contenu">
        <div class="yq-p-cadre">
            <div class="yq-p-bloc<?= !empty($portailLarge) ? ' yq-p-bloc--large' : '' ?>">
                <p class="yq-p-sur"><?= $h($portailSur ?? 'YallaQuest · Portail') ?></p>
                <h1 id="<?= $h($portailTitreId) ?>" class="yq-p-titre"><?= $h($portailTitre ?? '') ?></h1>
                <?php if (!empty($portailSous)): ?>
                <p class="yq-p-sous"><?= $h($portailSous) ?></p>
                <?php endif; ?>
