<?php
// Darine : structure commune. Amine : gabarit du routeur. Houssem : sorties échappées.
/* En-tête commun des pages Back-Office (tous les membres).
   À inclure juste après la barre latérale, au début de <body> :
       <?php include_once __DIR__ . '/../partials/sidebar.php'; ?>
       <?php include_once __DIR__ . '/../partials/header.php'; ?>
   Il charge son propre style (Views/css/bo-header.css) et ne dépend d'aucune autre feuille :
   il s'affiche de la même façon sur toutes les pages, quel que soit leur CSS.
   Pas de logo ici : il est déjà dans la barre latérale.
   Pas de liens ici : toute la navigation est dans la barre latérale. */
?>
<link rel="stylesheet" href="../../css/bo-header.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/bo-header.css') ?>">
<header class="bo-header">
    <div class="bo-header-brand">
        <strong>Yalla Quest</strong><span class="bo-header-tag">ADMINISTRATION</span>
    </div>
</header>
