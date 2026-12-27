<?php
// Darine : structure commune. Amine : gabarit du routeur. Houssem : sorties échappées.
/* Pied de page commun à toutes les pages du front-office.
   À inclure juste avant </body> d'une page de Views/front-office/pages/ :
       <?php include_once __DIR__ . '/../includes/footer.php'; ?>
   Il charge son propre style (Views/css/front-footer.css) ; les valeurs viennent de yq-tokens.css,
   chargé par la barre de navigation. */
$footerDepot = 'https://github.com/toblerone-repo/Esprit-PI-2A6-2026-YallaQuest';
$footerConnecte = !empty($_SESSION['user_id']) || !empty($_SESSION['utilisateur']);
$footerAdmin = in_array($_SESSION['role'] ?? ($_SESSION['utilisateur']['role'] ?? ''), ['admin', 'super_admin'], true);   // Houssem : super-admin aussi
$footerColonnes = [
    ['Explorer', 'Modules', [
        'quetes-programmation.php' => 'Quêtes',
        'journal.php'              => 'Journal',
        'competences.php'          => 'Compétences et totems',
        'guildes-decouvrir.php'    => 'Guildes',
        'front-objectifs.php'      => 'Objectifs',
        'communaute.php'           => 'Communauté',
    ]],
    ['Aventurier', 'Compte', $footerConnecte
        ? ['../../../index.php?action=' . ($footerAdmin ? 'home' : 'dashboard') => 'Mon espace', 'page-profil.php' => 'Mon profil']
        : ['join_now.php' => 'Créer mon compte', 'login.php' => 'Se connecter']],
    ['ESPRIT 2A · 2026–2027', 'Projet', [
        $footerDepot . '#readme'            => 'Documentation',
        $footerDepot                        => 'Code source',
        'mailto:toblerone@gmail.com'        => 'Contact',
    ]],
];
$footerEchappe = static fn ($texte): string => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<link rel="stylesheet" href="../../css/front-footer.css?v=<?= (int) @filemtime(__DIR__ . '/../../css/front-footer.css') ?>">
<footer class="yq-front-footer">
  <div class="yq-front-footer-inner">
    <p class="yq-front-footer-filigrane" aria-hidden="true">YallaQuest</p>
    <div class="yq-front-footer-grille">
      <div class="yq-front-footer-marque">
        <img class="yq-front-footer-logo" src="../../img/logo-sticker.webp?v=<?= (int) @filemtime(__DIR__ . '/../../img/logo-sticker.webp') ?>" width="480" height="670" alt="YallaQuest">
        <p class="yq-front-footer-motto">Chaque habitude est une quête.</p>
      </div>
      <?php foreach ($footerColonnes as [$footerEtiquette, $footerTitre, $footerLiens]): ?>
      <div>
        <p class="yq-front-footer-etiquette"><?= $footerEchappe($footerEtiquette) ?></p>
        <h2><?= $footerEchappe($footerTitre) ?></h2>
        <ul>
          <?php foreach ($footerLiens as $footerAdresse => $footerLibelle): ?>
          <li><a href="<?= $footerEchappe($footerAdresse) ?>"><?= $footerEchappe($footerLibelle) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="yq-front-footer-bas">
      <div class="yq-front-footer-reseaux">
        <a href="<?= $footerEchappe($footerDepot) ?>" aria-label="YallaQuest sur GitHub">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5a11.5 11.5 0 0 0-3.64 22.41c.58.1.79-.25.79-.56v-2c-3.2.7-3.88-1.37-3.88-1.37-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.41-2.69 5.38-5.25 5.67.41.36.78 1.06.78 2.13v3.16c0 .31.21.67.8.56A11.5 11.5 0 0 0 12 .5Z"/></svg>
        </a>
        <a href="mailto:toblerone@gmail.com" aria-label="Écrire à l'équipe">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 5.5h18v13H3z"/><path d="m3.5 6 8.5 7 8.5-7"/></svg>
        </a>
        <span class="yq-front-footer-badge">ESPRIT 2A</span>
      </div>
      <p>&copy; <?= $footerEchappe(date('Y')) ?> YallaQuest · Réalisé par Toblerone</p>
      <address>Ariana, Tunisie</address>
      <div class="yq-front-footer-legal">
        <a href="<?= $footerEchappe($footerDepot . '/blob/main/README-competences-totems.md#licence') ?>">Licence</a>
        <a href="<?= $footerEchappe($footerDepot . '/blob/main/README.md#comptes-sessions-et-sécurité') ?>">Données et sécurité</a>
      </div>
    </div>
  </div>
</footer>
<?php include_once __DIR__ . '/session-timeout.php'; // Amine : compteur d'inactivité (utilisateur connecté) ?>
<?php include_once __DIR__ . '/assistant-site.php'; // assistant du site : le totem-guide de chaque section (membre connecté) ?>
