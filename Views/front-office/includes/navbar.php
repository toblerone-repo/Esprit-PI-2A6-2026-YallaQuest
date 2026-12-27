<?php
// Darine : structure commune. Amine : gabarit du routeur. Houssem : sorties échappées.
/* Barre de navigation commune à toutes les pages du front-office.
   À inclure juste après <body> d'une page de Views/front-office/pages/ :
       <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
   Elle charge les feuilles communes : yq-tokens.css (couleurs et polices), communaute-navbar.css (barre)
   et yq-pages.css (titres, cartes et boutons des pages).
   Le lien actif est trouvé à partir du nom du fichier ouvert : rien à définir avant l'include.
   Les textes (français et anglais) sont dans navbar-textes.php ; ce fichier ne contient que leurs clés. */
$navbarDepot = 'https://github.com/toblerone-repo/Esprit-PI-2A6-2026-YallaQuest';
// Ordre de la barre : les rubriques sont réparties à gauche et à droite du logo.
// 'annonces' : clé du texte => lien ; 'sections' : préfixe du titre => [clé de la ligne => lien].
$navbarRubriques = [
    'quetes' => ['lien' => 'quetes-programmation.php', 'image' => 'chat.jpg',
        'annonces' => ['quetes.annonce1' => 'quetes-programmation.php', 'quetes.annonce2' => 'quetes-programmation.php', 'quetes.annonce3' => 'journal.php#mes-quetes'],
        'sections' => ['quetes' => ['quetes.jour' => 'quetes-programmation.php', 'quetes.etapes' => 'journal.php#mes-quetes', 'quetes.equipe' => 'guildes.php#quetes']]],
    'guildes' => ['lien' => 'guildes-decouvrir.php', 'image' => 'ours.jpg',
        'annonces' => ['guildes.annonce1' => 'guildes.php#proposer', 'guildes.annonce2' => 'guildes.php'],
        'sections' => ['guildes' => ['guildes.toutes' => 'guildes.php#guildes', 'guildes.quetes' => 'guildes.php#quetes', 'guildes.creer' => 'guildes.php#creer-guilde']]],
    'communaute' => ['lien' => 'communaute.php', 'image' => 'renard.jpg',
        'annonces' => ['communaute.annonce1' => 'communaute.php#community-publier', 'communaute.annonce2' => 'communaute.php'],
        'sections' => [
            'communaute' => ['communaute.fil' => 'communaute.php', 'communaute.pourtoi' => 'communaute.php?fil=for-you', 'communaute.publier' => 'communaute.php#community-publier'],
            'projet' => ['projet.doc' => $navbarDepot . '#readme', 'projet.code' => $navbarDepot]]],
    'journal' => ['lien' => 'journal.php', 'image' => 'grenouille.jpg',
        'annonces' => ['journal.annonce1' => 'smart-journal.php', 'journal.annonce2' => 'smart-journal.php'],
        'sections' => ['journal' => ['journal.quetes' => 'journal.php', 'journal.smart' => 'smart-journal.php', 'journal.historique' => 'journal.php#historique']]],
    'competences' => ['lien' => 'competences.php', 'image' => 'hibou.jpg',
        'annonces' => ['competences.annonce1' => 'bibliotheque-totems.php', 'competences.annonce2' => 'bibliotheque-totems.php'],
        'sections' => ['competences' => ['competences.xp' => 'competences.php', 'competences.totems' => 'bibliotheque-totems.php', 'competences.classement' => 'competences.php#classement']]],
    'objectifs' => ['lien' => 'front-objectifs.php'],
    'profil' => ['lien' => 'page-profil.php', 'image' => 'lapin.jpg',
        'annonces' => ['profil.annonce1' => 'modifier-profil.php', 'profil.annonce2' => 'page-profil.php'],
        'sections' => ['profil' => ['profil.voir' => 'page-profil.php', 'profil.modifier' => 'modifier-profil.php']]],
];
$navbarAlias = [
    'modifier-profil.php' => 'page-profil.php',
    'smart-journal.php'   => 'journal.php',   // Eya : le Smart Journal fait partie du journal
    'bibliotheque-totems.php' => 'competences.php', // [DARINE · BIBLIOTHÈQUE]
    'guildes.php' => 'guildes-decouvrir.php',        // l'application des guildes reste sous la rubrique Guildes
];
$navbarCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navbarCurrent = $navbarAlias[$navbarCurrent] ?? $navbarCurrent;

// Mohamed : liens Back-office / Déconnexion / Connexion selon la session.
require_once __DIR__ . '/../../../Controllers/AuthController.php';   // session.php sécurisé d'Amine
$isUserConnected = !empty($_SESSION['user_id']) || !empty($_SESSION['utilisateur']);
$isAdminUser = in_array($_SESSION['role'] ?? ($_SESSION['utilisateur']['role'] ?? ''), ['admin', 'super_admin'], true);   // Houssem : super-admin aussi
if ($isAdminUser) {
    $navbarRubriques['backoffice'] = ['lien' => '../../back-office/pages/listuser.php'];
}
$navbarGauche = ['quetes', 'guildes', 'communaute', 'journal', 'competences'];
$navbarDroite = array_values(array_diff(array_keys($navbarRubriques), $navbarGauche));

$navbarEchappe = static fn ($texte): string => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$navbarFeuille = static fn (string $nom): string => '../../css/' . $nom . '?v=' . (int) @filemtime(__DIR__ . '/../../css/' . $nom);
$navbarTextes = require __DIR__ . '/navbar-textes.php';
$navbarLangue = ($navbarLangue ?? 'fr') === 'en' ? 'en' : 'fr';
$navbarT = static fn (string $cle): string => $navbarEchappe($navbarTextes[$navbarLangue][$cle] ?? $navbarTextes['fr'][$cle] ?? $cle);
// « Mon espace » : la page dashboard est réservée au rôle user, « home » envoie un admin au back-office.
$navbarEspace = '../../../index.php?action=' . ($isAdminUser ? 'home' : 'dashboard');
$navbarActif = static fn (string $lien): string => $lien === $navbarCurrent ? ' aria-current="page"' : '';

// Sections d'une rubrique (titre + lignes) : les mêmes dans le panneau et dans le menu mobile.
$navbarSections = static function (array $sections) use ($navbarT, $navbarEchappe): void {
    $rang = 0;
    foreach ($sections as $prefixe => $lignes): ?>
          <div class="community-navbar-section">
            <div class="community-navbar-entete">
              <p class="community-navbar-label"><?= $navbarT($prefixe . '.label') ?></p>
              <p class="community-navbar-titre"><?= $navbarT($prefixe . '.titre') ?></p>
            </div>
            <ul class="community-navbar-lignes">
              <?php foreach ($lignes as $cle => $lien): ?>
              <li style="--rang:<?= $rang++ ?>"><a class="community-navbar-ligne" href="<?= $navbarEchappe($lien) ?>">
                <span class="community-navbar-nom"><span><?= $navbarT('panneau.aller') ?></span> <?= $navbarT($cle) ?></span>
                <span class="community-navbar-texte"><?= $navbarT($cle . '.texte') ?></span>
                <svg viewBox="0 0 12 12" width="12" height="12" aria-hidden="true"><path d="M2 10 10 2M4 2h6v6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
              </a></li>
              <?php endforeach; ?>
            </ul>
          </div>
    <?php endforeach;
};

// Un élément de la barre : lien simple, ou lien avec son panneau quand la rubrique a des sous-liens.
$navbarElement = static function (string $nom) use ($navbarRubriques, $navbarT, $navbarEchappe, $navbarActif, $navbarSections): void {
    $rubrique = $navbarRubriques[$nom];
    $panneau = isset($rubrique['sections']) ? 'yq-panneau-' . $nom : ''; ?>
        <li class="community-navbar-item"<?= $panneau ? ' data-yq-rubrique' : '' ?>>
          <a class="community-navbar-link" href="<?= $navbarEchappe($rubrique['lien']) ?>"<?= $navbarActif($rubrique['lien']) ?><?= $panneau ? ' aria-expanded="false" aria-controls="' . $panneau . '"' : '' ?>><span><?= $navbarT('nav.' . $nom) ?></span></a>
          <?php if ($panneau): ?>
          <div class="community-navbar-panneau" id="<?= $panneau ?>" hidden>
            <div class="community-navbar-annonce">
              <img src="../../img/avatars/<?= $navbarEchappe($rubrique['image']) ?>" width="36" height="36" alt="" loading="lazy">
              <div class="community-navbar-annonces" aria-live="polite">
                <?php $premiere = true; foreach ($rubrique['annonces'] as $cle => $lien): ?>
                <p<?= $premiere ? '' : ' hidden' ?>><a href="<?= $navbarEchappe($lien) ?>"><?= $navbarT($cle) ?></a><span class="community-navbar-lu"> : <?= $navbarT($cle . '.texte') ?></span><span aria-hidden="true">&nbsp;: <span data-yq-frappe><?= $navbarT($cle . '.texte') ?></span></span></p>
                <?php $premiere = false; endforeach; ?>
              </div>
              <button type="button" data-yq-annonce="-1" aria-label="<?= $navbarT('panneau.precedente') ?>">‹</button>
              <button type="button" data-yq-annonce="1" aria-label="<?= $navbarT('panneau.suivante') ?>">›</button>
            </div>
            <div class="community-navbar-corps">
              <?php $navbarSections($rubrique['sections']); ?>
            </div>
          </div>
          <?php endif; ?>
        </li>
<?php };

$navbarDeconnexion = static function () use ($navbarT, $navbarEchappe): void { ?>
<form method="post" action="logout.php" class="community-navbar-logout-form"><input type="hidden" name="csrf_token" value="<?= $navbarEchappe(AuthController::getCsrfToken()) ?>"><button type="submit" class="community-navbar-link community-navbar-logout"><span><?= $navbarT('nav.deconnexion') ?></span></button></form>
<?php };
$navbarCta = $isUserConnected
    ? '<a class="community-navbar-cta" href="' . $navbarEchappe($navbarEspace) . '">' . $navbarT('nav.espace') . '</a>'
    : '<a class="community-navbar-cta" href="join_now.php">' . $navbarT('nav.commencer') . '</a>';
?>
<link rel="stylesheet" href="<?= $navbarFeuille('yq-tokens.css') ?>">
<link rel="stylesheet" href="<?= $navbarFeuille('communaute-navbar.css') ?>">
<link rel="stylesheet" href="<?= $navbarFeuille('yq-pages.css') ?>">
<header class="yq-community-navbar" data-yq-nav<?= $isAdminUser ? ' data-dense' : '' ?> lang="<?= $navbarLangue ?>">
  <nav class="community-navbar-inner" aria-label="<?= $navbarT('nav.principale') ?>">
      <ul class="community-navbar-moitie">
        <?php foreach ($navbarGauche as $navbarNom) { $navbarElement($navbarNom); } ?>
      </ul>

      <!-- Le logo ramène à l'accueil du site (index.php, à la racine du projet). -->
      <a class="community-navbar-brand" href="../../../index.php" aria-label="<?= $navbarT('nav.accueil') ?>">
        <img class="community-navbar-logo" src="../../img/logo.jpeg" width="40" height="40" alt="">
        <span>Yalla<br>Quest</span>
      </a>

      <ul class="community-navbar-moitie">
        <?php foreach ($navbarDroite as $navbarNom) { $navbarElement($navbarNom); } ?>
        <li class="community-navbar-item"><?php if ($isUserConnected) { $navbarDeconnexion(); } else { ?><a class="community-navbar-link" href="login.php"<?= $navbarActif('login.php') ?>><span><?= $navbarT('nav.connexion') ?></span></a><?php } ?></li>
        <li class="community-navbar-item"><?= $navbarCta ?></li>
      </ul>

      <!-- Moins de 1024 px : toutes les rubriques en plein écran, les sous-liens en accordéon. -->
      <details class="community-navbar-menu">
        <summary aria-label="<?= $navbarT('nav.menu') ?>" aria-expanded="false" aria-controls="yq-menu-mobile"><i class="community-navbar-burger" aria-hidden="true"></i></summary>
        <div class="community-navbar-mobile" id="yq-menu-mobile" data-lenis-prevent>
          <ul>
            <?php foreach ($navbarRubriques as $navbarNom => $navbarRubrique): ?>
            <li>
              <?php if (isset($navbarRubrique['sections'])): ?>
              <details name="yq-menu-mobile">
                <summary class="community-navbar-link"<?= $navbarRubrique['lien'] === $navbarCurrent ? ' data-actif' : '' ?> aria-expanded="false" aria-controls="yq-mobile-<?= $navbarNom ?>"><span><?= $navbarT('nav.' . $navbarNom) ?></span></summary>
                <div class="community-navbar-corps" id="yq-mobile-<?= $navbarNom ?>">
                  <?php $navbarSections($navbarRubrique['sections']); ?>
                </div>
              </details>
              <?php else: ?>
              <a class="community-navbar-link" href="<?= $navbarEchappe($navbarRubrique['lien']) ?>"<?= $navbarActif($navbarRubrique['lien']) ?>><span><?= $navbarT('nav.' . $navbarNom) ?></span></a>
              <?php endif; ?>
            </li>
            <?php endforeach; ?>
            <li><?php if ($isUserConnected) { $navbarDeconnexion(); } else { ?><a class="community-navbar-link" href="login.php"<?= $navbarActif('login.php') ?>><span><?= $navbarT('nav.connexion') ?></span></a><?php } ?></li>
          </ul>
          <?= $navbarCta ?>
        </div>
      </details>
  </nav>
</header>
<script nonce="<?= $navbarEchappe($cspNonce ?? ($GLOBALS['cspNonce'] ?? '')) ?>" src="../../js/yq-nav.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/yq-nav.js') ?>" defer></script>
<script nonce="<?= $navbarEchappe($cspNonce ?? ($GLOBALS['cspNonce'] ?? '')) ?>" src="../../js/yq-titres.js?v=<?= (int) @filemtime(__DIR__ . '/../../js/yq-titres.js') ?>" defer></script>
