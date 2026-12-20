<?php
// Darine : structure commune. Amine : gabarit du routeur. Houssem : sorties échappées.
/* Barre latérale commune à toutes les pages du back-office.
   À inclure juste après <body> d'une page de Views/back-office/pages/ :
       <?php include_once __DIR__ . '/../partials/sidebar.php'; ?>
   Elle charge son propre style (Views/css/bo-sidebar.css) et décale la page vers la droite.
   Le lien actif est trouvé à partir du nom du fichier ouvert : rien à définir avant l'include.
   Les liens sont rangés par groupe. Pour ajouter une page : une ligne dans le bon groupe,
   'fichier.php' => ['Libellé', 'icône'] (icônes disponibles : clés de $boSidebarIcons). */
$boSidebarGroups = [
    'Comptes' => [
        'listuser.php'           => ['Aventuriers', 'users'], // [DARINE · LISTE UTILISATEURS]
        'addUser.php'            => ['Nouvel aventurier', 'user-plus'], // Mohamed
        'changeRole.php'         => ['Changer un rôle', 'shield'],           // Mohamed
        'liste_utilisateurs.php' => ['Suppression', 'user-x'],
        'historique-modifications-profil.php' => ['Historique', 'history'],
    ],
    'Quêtes' => [
        'quetes-listes.php'     => ['Quêtes', 'flag'],
        'categories-listes.php' => ['Catégories', 'tag'],
    ],
    'Progression' => [
        'activites.php'      => ['Activités', 'activity'],
        'types-activite.php' => ["Types d'activité", 'list'],
        'competences.php'    => ['Compétences', 'star'],
        'totems.php'         => ['Totems', 'award'],
        'rituels.php'        => ["Rituels d'éveil", 'sunrise'],
    ],
    'Guildes et objectifs' => [
        'guilde_admin.php'   => ['Guildes', 'castle'],
        'back-objectifs.php' => ['Objectifs', 'target'],
        '../../front-office/pages/front-objectifs.php' => ['Mes objectifs', 'crosshair'],
    ],
    'Communauté' => [
        'publications.php'            => ['Publications', 'file'],
        'signalements.php'            => ['Signalements', 'alert'],
        'statistiques-communaute.php' => ['Statistiques', 'chart'],
    ],
];
// Houssem : gestion des administrateurs, visible seulement par le super-administrateur
// (la page elle-même refuse tout autre rôle : AuthController::requireRole('super_admin')).
if (class_exists('AuthController') && AuthController::hasRole('super_admin')) {
    $boSidebarGroups['Comptes']['gestion-administrateurs.php'] = ['Administrateurs', 'shield-check'];
}
// Icônes au trait (24×24, style Lucide), dessinées en currentColor.
$boSidebarIcons = [
    'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
    'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    'shield-check' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    'user-x'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 8 5 5M22 8l-5 5"/>',
    'history'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l4 2"/>',
    'flag'      => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7"/>',
    'tag'       => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1"/>',
    'activity'  => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    'list'      => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    'star'      => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>',
    'award'     => '<circle cx="12" cy="8" r="6"/><path d="M15.48 12.89 17 22l-5-3-5 3 1.52-9.11"/>',
    'sunrise'   => '<path d="M17 18a5 5 0 0 0-10 0M12 2v7M4.22 10.22l1.42 1.42M1 18h2M21 18h2M18.36 11.64l1.42-1.42M23 22H1M8 6l4-4 4 4"/>',
    'castle'    => '<path d="M3 21V8l3 2V5l3 2V3h6v4l3-2v5l3-2v13z"/><path d="M10 21v-5h4v5"/>',
    'target'    => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
    'crosshair' => '<circle cx="12" cy="12" r="10"/><path d="M22 12h-4M6 12H2M12 6V2M12 22v-4"/>',
    'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
    'alert'     => '<path d="m10.29 3.86-8.47 14.14A2 2 0 0 0 3.53 21h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0zM12 9v4M12 17h.01"/>',
    'chart'     => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
];
$boSidebarCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<link rel="stylesheet" href="../../css/bo-sidebar.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/bo-sidebar.css') ?>">
<link rel="stylesheet" href="../../css/yq-tokens.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-tokens.css') ?>">
<link rel="stylesheet" href="../../css/yq-admin.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/yq-admin.css') ?>">
<!-- Aperçu d'une page au survol d'un lien de la barre (Views/js/bo-sidebar-preview.js). -->
<script src="../../js/bo-sidebar-preview.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/bo-sidebar-preview.js') ?>" defer></script>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
/* Animations du back-office (le reste est en CSS, bloc « animations » de yq-admin.css) :
   - les grands chiffres comptent depuis 0 ;
   - les barres du graphique de Statistiques montent l'une après l'autre ;
   - les messages de réussite s'effacent seuls après 5 secondes.
   Rien de tout cela si l'utilisateur a choisi « réduire les animations ». */
document.addEventListener('DOMContentLoaded', function () {
    if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Chiffres : seul le premier nombre du texte change (« 330 XP », « 14 / 42 places » gardent leur suite).
    document.querySelectorAll('.kpi-value, .stats-valeur').forEach(function (el) {
        var noeud = Array.prototype.find.call(el.childNodes, function (n) { return n.nodeType === 3 && /\d/.test(n.nodeValue); });
        if (!noeud) { return; }
        var texte = noeud.nodeValue;
        var trouve = texte.match(/\d[\d\s\u00a0\u202f]*/);
        if (!trouve) { return; }
        var brut = trouve[0].replace(/\s+$/, '');
        var cible = parseInt(brut.replace(/[^\d]/g, ''), 10);
        if (!(cible > 0)) { return; }
        var avecEspaces = /[\s\u00a0\u202f]/.test(brut);
        var avant = texte.slice(0, trouve.index), apres = texte.slice(trouve.index + brut.length);
        var ecrire = function (n) { noeud.nodeValue = avant + (avecEspaces ? n.toLocaleString('fr-FR') : String(n)) + apres; };
        var duree = 700, debut = null;
        ecrire(0);
        requestAnimationFrame(function etape(t) {
            debut = debut || t;
            var p = Math.min(1, (t - debut) / duree);
            ecrire(Math.round(cible * (1 - Math.pow(1 - p, 3))));
            if (p < 1) { requestAnimationFrame(etape); } else { noeud.nodeValue = texte; }
        });
    });

    // Graphique : chaque barre reçoit son rang pour monter juste après la précédente (60 rangs au plus).
    document.querySelectorAll('.stats-chart').forEach(function (graphique) {
        Array.prototype.forEach.call(graphique.querySelectorAll('.stats-chart-bar'), function (barre, i) {
            barre.style.setProperty('--yq-rang', Math.min(i, 60));
        });
    });

    // Messages de réussite : s'effacent après 5 secondes (les erreurs restent jusqu'à ce qu'on parte).
    var reussites = '.alert-success, .notice-succes, .competences-admin-message-succes, .journal-succes, .gadmin-flash:not(.err), .feedback:not(.feedback-error)';
    document.querySelectorAll(reussites).forEach(function (message) {
        setTimeout(function () {
            message.style.height = message.offsetHeight + 'px';
            void message.offsetHeight;   // la hauteur de départ est prise en compte avant la transition
            message.classList.add('yq-message-efface');
            message.style.height = '0px';
            message.style.marginTop = message.style.marginBottom = '0px';
            message.style.paddingTop = message.style.paddingBottom = '0px';
            message.style.borderWidth = '0px';
            setTimeout(function () { message.hidden = true; }, 600);
        }, 5000);
    });
});
</script>
<nav class="bo-sidebar" aria-label="Back-office">
    <div class="bo-sidebar-brand">
        <img src="../../img/logo.jpeg" alt="" width="32" height="32">
        <span>
            <span class="bo-sidebar-name">Yalla Quest</span>
            <span class="bo-sidebar-tag">Back-office</span>
        </span>
    </div>

    <div class="bo-sidebar-links">
        <?php foreach ($boSidebarGroups as $boGroupTitle => $boGroupPages): ?>
        <div class="bo-sidebar-group">
            <p class="bo-sidebar-group-title"><?= htmlspecialchars($boGroupTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php foreach ($boGroupPages as $boFile => [$boLabel, $boIcon]): ?>
            <a class="bo-sidebar-link" href="<?= htmlspecialchars($boFile, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= $boFile === $boSidebarCurrent ? ' aria-current="page"' : '' ?>>
                <svg class="bo-sidebar-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $boSidebarIcons[$boIcon] ?? '' ?></svg>
                <span><?= htmlspecialchars($boLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Mohamed : retour au site et déconnexion (POST + jeton CSRF de Houssem). -->
    <div class="bo-sidebar-footer">
        <a class="bo-sidebar-front" href="../../front-office/pages/communaute.php">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            <span>Voir le site</span>
        </a>
        <form method="post" action="logout.php" class="bo-sidebar-logout-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(AuthController::getCsrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit" class="bo-sidebar-logout" title="Se déconnecter de la session">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span>Déconnexion</span>
            </button>
        </form>
    </div>
</nav>
