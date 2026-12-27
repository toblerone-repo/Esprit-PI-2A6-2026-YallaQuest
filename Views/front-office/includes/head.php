<?php
// Darine : structure commune. Amine : gabarit du routeur. Houssem : sorties échappées.
/* =====================================================================
   Contenu du <head> commun à toutes les pages du front-office
   (Atelier Intégration Template, partie 1, étape 3 : includes/head.php).
   Comme dans l'atelier, les balises <head> et </head> restent dans la page.
   ---------------------------------------------------------------------
   Utilisation dans une page de Views/front-office/pages/ :

       <head>
         <?php
           $pageTitle   = 'Mes compétences · YallaQuest';  // texte de l'onglet
           $currentPage = 'competences';                   // nom de la page
           require_once __DIR__ . '/../includes/head.php';
         ?>
       </head>

   Les feuilles de style de chaque page sont écrites plus bas, regroupées
   selon $currentPage. Nouvelle page : ajouter un bloc
       <?php if ($currentPage === 'ma-page'): ?> ...<link>... <?php endif; ?>
   ===================================================================== */
$currentPage = $currentPage ?? '';
?>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($pageTitle ?? 'YallaQuest', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="icon" href="../../img/logo.jpeg">

<!-- Template Stylesheet -->
<?php if ($currentPage === 'accueil'): ?>
<meta name="description" content="YallaQuest transforme tes habitudes en quêtes : programme-les, gagne de l'XP, fais grandir tes compétences et éveille tes totems.">
<link rel="stylesheet" href="../../css/yq-tokens.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-tokens.css') ?>">
<link rel="stylesheet" href="../../css/accueil.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/accueil.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'competences'): ?>
<!-- Polices et couleurs : yq-tokens.css (polices hébergées sur le site, comme l'accueil). -->
<link rel="stylesheet" href="../../css/yq-tokens.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-tokens.css') ?>">
<link rel="stylesheet" href="../../css/competences.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/competences.css') ?>"><!-- ?v= : recharge le CSS quand le fichier change -->
<?php endif; ?>

<?php if ($currentPage === 'front-objectifs' || $currentPage === 'join_now' || $currentPage === 'login'): ?>
<link rel="stylesheet" href="../../css/front-objectifs-styles.css?v=<?= (int) filemtime(__DIR__ . '/../../css/front-objectifs-styles.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'modifier-profil'): ?>
<link rel="stylesheet" href="../../css/profilUtilisateur.css">
<?php endif; ?>

<?php if ($currentPage === 'page-profil'): ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="../../css/profilUtilisateur.css">
<!-- Dorra : carte « Sécurité du compte » -->
<link rel="stylesheet" href="../../css/seconde-auth.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/seconde-auth.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'guildes-decouvrir'): ?>
<meta name="description" content="Les guildes YallaQuest : une petite équipe qui choisit ses quêtes ensemble, vote et grandit à chaque effort.">
<link rel="stylesheet" href="../../css/yq-tokens.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-tokens.css') ?>">
<link rel="stylesheet" href="../../css/guildes-decouvrir.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/guildes-decouvrir.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'guildes'): ?>
<!-- guilde.css : règles communes (indicateur de chargement) ; guildes.css : la page Guildes et ses vues métiers. -->
<link rel="stylesheet" href="../../css/guilde.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/guilde.css') ?>">
<link rel="stylesheet" href="../../css/guildes.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/guildes.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'journal'): ?>
<meta name="description" content="Journal d'activité YallaQuest : suis la progression de tes quêtes.">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Playfair+Display&display=swap">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css">
<link rel="stylesheet" href="../../css/journal.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/journal.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'smart-journal'): ?>
<meta name="description" content="Smart Journal YallaQuest : calendrier d'activité et bilan hebdomadaire personnalisé.">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Playfair+Display&display=swap">
<link rel="stylesheet" href="../../css/journal.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/journal.css') ?>">
<link rel="stylesheet" href="../../css/smart-journal.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/smart-journal.css') ?>">
<?php endif; ?>
<?php if ($currentPage === 'quetes-programmation'): ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@400..700&family=Cormorant+Garamond:ital,wght@0,300..700;1,300..700&family=DM+Serif+Display:ital@0;1&family=Dancing+Script:wght@400..700&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Libre+Baskerville:ital,wght@0,400..700;1,400..700&family=Manrope:wght@200..800&family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&family=Patrick+Hand&family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Sacramento&family=Space+Mono:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.2.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
<link rel="stylesheet" href="../../css/quetes.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/quetes.css') ?>">
<?php endif; ?>

<?php if ($currentPage === 'communaute'): ?>
<link rel="stylesheet" href="../../css/communaute-base.css">
<link rel="stylesheet" href="../../css/communaute.css">
<?php endif; ?>
