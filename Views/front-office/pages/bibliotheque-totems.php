<?php
// Darine : bibliothèque des totems (collection du membre). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences'; // même feuille de style que « Mes compétences »
// La page montre la collection du compte connecté : connexion obligatoire.
AuthController::requireAuth();

/* [DARINE · BIBLIOTHÈQUE] Tous les totems du jeu, comme une collection à compléter :
   - éveillé : le modèle 3D en couleur, qu'on peut tourner
   - prêt / verrouillé : la silhouette noire du modèle, l'XP qui manque et le bouton du rituel
   Aucune table en plus : tout vient de progressionUtilisateur(), rituelsUtilisateur(). */

require_once __DIR__ . '/../../../Controllers/competenceC.php';
require_once __DIR__ . '/../../../Controllers/totemC.php';
require_once __DIR__ . '/../../../Controllers/rituelC.php';

$idUtilisateur = (int) $_SESSION['user_id'];
$totemC = new TotemC();
$totemC->actualiserTotemUtilisateur($idUtilisateur);

$infosRituels = (new RituelC())->rituelsUtilisateur($idUtilisateur);

// Une carte par compétence qui a un totem, avec son état pour ce membre.
$totems = [];
foreach ((new CompetenceC())->progressionUtilisateur($idUtilisateur) as $ligne) {
    if ($ligne['id_totem'] === null) {
        continue;
    }
    $ligne['etat'] = RituelC::etatTotem($ligne['xp_c'], $ligne['seuil'], $infosRituels[(int) $ligne['id_totem']] ?? null);
    $totems[] = $ligne;
}
$nbMesEveilles = count(array_filter($totems, fn($t) => $t['etat'] === RituelC::EVEILLE));

// Filtre choisi dans l'adresse : tous (par défaut), eveilles ou a-debloquer.
$filtres = ['tous' => 'Tous', 'eveilles' => 'Éveillés', 'a-debloquer' => 'À débloquer'];
$filtre = is_string($_GET['filtre'] ?? null) && isset($filtres[$_GET['filtre']]) ? $_GET['filtre'] : 'tous';
$affiches = array_filter($totems, fn($t) => $filtre === 'tous'
    || ($filtre === 'eveilles') === ($t['etat'] === RituelC::EVEILLE));

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cheminModele = fn($fichier) => '../../models/totems/' . rawurlencode((string) $fichier);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php
    $pageTitle = 'Bibliothèque des totems · YallaQuest';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="competences-page">

  <section class="competences-bloc">
    <a class="biblio-retour" href="competences.php">← Mes compétences</a>
    <h1>Bibliothèque des totems</h1>
    <p class="competences-intro">Chaque compétence cache un totem. Atteins son seuil d'XP, réussis son rituel, et il rejoint ta collection.</p>

    <!-- Avancement de la collection -->
    <div class="biblio-collection">
      <p><strong><?= $nbMesEveilles ?> / <?= count($totems) ?></strong> totems éveillés</p>
      <div class="competences-barre">
        <div class="competences-remplissage" style="width: <?= count($totems) ? (int) round($nbMesEveilles * 100 / count($totems)) : 0 ?>%"></div>
      </div>
    </div>

    <!-- Filtres : simples liens GET, sans JavaScript -->
    <nav class="biblio-filtres" aria-label="Filtrer les totems">
      <?php foreach ($filtres as $cle => $libelle): ?>
        <a href="?filtre=<?= $e($cle) ?>"<?= $cle === $filtre ? ' aria-current="true"' : '' ?>><?= $e($libelle) ?></a>
      <?php endforeach; ?>
    </nav>

    <?php if (empty($totems)): ?>
      <p class="competences-intro">Aucun totem n'a encore été créé.</p>
    <?php elseif (empty($affiches)): ?>
      <p class="competences-intro"><?= $filtre === 'eveilles' ? "Tu n'as encore éveillé aucun totem." : 'Tu as éveillé tous les totems !' ?></p>
    <?php else: ?>
    <div class="biblio-grille">
      <?php foreach ($affiches as $totem) {
          $eveille = $totem['etat'] === RituelC::EVEILLE;
          $xp = (int) $totem['xp_c'];
          $seuil = (int) $totem['seuil'];
          $pourcentage = $seuil > 0 ? min(100, (int) round($xp * 100 / $seuil)) : 100;
      ?>
      <article class="biblio-carte<?= $eveille ? ' biblio-carte-eveillee' : '' ?>">
        <?php /* Totem pas encore éveillé : seulement sa silhouette (filtre CSS), sans rotation à la souris. */ ?>
        <model-viewer class="biblio-modele<?= $eveille ? '' : ' biblio-silhouette' ?>"
                      src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
                      alt="<?= $eveille ? $e($totem['nom_totem']) : 'Totem inconnu' ?>"
                      loading="lazy" auto-rotate<?= $eveille ? ' camera-controls disable-zoom' : '' ?> shadow-intensity="1"></model-viewer>

        <div class="biblio-infos">
          <h2><?= $eveille ? $e($totem['nom_totem']) : '???' ?></h2>
          <p class="biblio-competence"><?= $e($totem['nom']) ?> · seuil <?= $seuil ?> XP</p>

          <?php if ($eveille): ?>
            <span class="competences-statut competences-atteint">Éveillé</span>
            <p class="biblio-description"><?= $e($totem['description_totem']) ?></p>
            <button type="button" class="competences-bouton-3d" data-totem-3d
                    data-src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
                    data-nom="<?= $e($totem['nom_totem']) ?>">Voir en 3D</button>
          <?php elseif ($totem['etat'] === RituelC::PRET): ?>
            <span class="competences-statut competences-pret">Prêt à s'éveiller</span>
            <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $totem['id_totem'] ?>">Lancer le rituel</a>
          <?php else: ?>
            <span class="competences-statut competences-verrouille">Verrouillé</span>
            <div class="competences-barre"><div class="competences-remplissage" style="width: <?= $pourcentage ?>%"></div></div>
            <p class="biblio-description"><?= $xp ?> / <?= $seuil ?> XP · encore <?= $seuil - $xp ?> XP</p>
          <?php endif; ?>
        </div>
      </article>
      <?php } ?>
    </div>
    <?php endif; ?>
  </section>

</main>

<!-- Fenêtre 3D du bouton « Voir en 3D » (même fenêtre et mêmes scripts que la page Mes compétences). -->
<dialog class="competences-fenetre-3d" id="fenetre-totem-3d">
  <p class="competences-fenetre-annonce" hidden>Nouveau totem débloqué !</p>
  <h2 class="competences-fenetre-titre"></h2>
  <div class="competences-fenetre-particules" aria-hidden="true"></div>
  <model-viewer class="competences-fenetre-modele" alt="" auto-rotate auto-rotate-delay="0" camera-controls shadow-intensity="1"></model-viewer>
  <form method="dialog">
    <button type="submit" class="competences-bouton-3d">Fermer</button>
  </form>
</dialog>

<script type="module" nonce="<?= $e($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/gsap/gsap.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/gsap/ScrollTrigger.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/splittype/split-type.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/competences-effets.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/totem-3d.js"></script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
