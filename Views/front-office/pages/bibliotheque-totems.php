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

// Progression (0-100) d'un totem dans SA compétence : chaque totem a son propre seuil, dans sa propre compétence.
$pourcentageTotem = fn(array $t) => (int) $t['seuil'] > 0 ? min(100, (int) round((int) $t['xp_c'] * 100 / (int) $t['seuil'])) : 100;

// Le chemin : les totems rangés du seuil le plus bas au plus haut.
$chemin = $totems;
usort($chemin, fn($a, $b) => (int) $a['seuil'] <=> (int) $b['seuil']);

// Totem mis en avant : le premier prêt à s'éveiller, sinon le verrouillé le plus proche de son seuil.
// Aucun si tout est éveillé.
$vedette = null;
foreach ($chemin as $t) {
    if ($t['etat'] === RituelC::PRET) { $vedette = $t; break; }
}
if ($vedette === null) {
    foreach ($totems as $t) {
        if ($t['etat'] === RituelC::VERROUILLE && ($vedette === null || $pourcentageTotem($t) > $pourcentageTotem($vedette))) {
            $vedette = $t;
        }
    }
}

// Indice d'un totem verrouillé : le début de sa description (jusqu'à la première virgule ou ponctuation).
$indice = function (array $t) {
    $debut = trim(preg_split('/[,:;.!?]/u', (string) $t['description_totem'])[0] ?? '');
    return $debut;
};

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

    <?php if ($vedette !== null):
        $vedettePrete = $vedette['etat'] === RituelC::PRET;
        $vedetteXp = (int) $vedette['xp_c'];
        $vedetteSeuil = (int) $vedette['seuil']; ?>
    <!-- [DARINE · BIBLIOTHÈQUE] Le totem à viser maintenant : celui qui est prêt, sinon le plus proche de son seuil.
         Son nom reste caché (???) : on le découvre en réussissant le rituel. -->
    <section class="biblio-vedette biblio-vedette-<?= $vedettePrete ? 'pret' : 'verrouille' ?>" aria-labelledby="biblio-vedette-titre">
      <div class="biblio-vedette-scene">
        <span class="biblio-numero">Nº <?= sprintf('%02d', array_search($vedette['id_totem'], array_column($totems, 'id_totem')) + 1) ?></span>
        <model-viewer class="biblio-modele biblio-silhouette" src="<?= $e($cheminModele($vedette['visuel_totem'])) ?>"
                      alt="Totem inconnu" auto-rotate shadow-intensity="0"></model-viewer>
        <span class="biblio-socle" aria-hidden="true"></span>
      </div>
      <div class="biblio-vedette-infos">
        <span class="biblio-etat"><?= $vedettePrete ? "Prêt à s'éveiller" : 'Ton prochain totem' ?></span>
        <h2 id="biblio-vedette-titre"><a class="biblio-vedette-lien" href="totem.php?id=<?= (int) $vedette['id_totem'] ?>">???<span class="competences-visuellement-cache"> : voir la page du totem</span></a></h2>
        <p class="biblio-vedette-competence"><?= $e($vedette['nom']) ?> · <?= $vedetteXp ?> / <?= $vedetteSeuil ?> XP</p>
        <?php if ($vedettePrete): ?>
          <p class="biblio-vedette-texte">Le seuil est atteint. Réussis le rituel pour éveiller ce totem et découvrir son nom.</p>
          <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $vedette['id_totem'] ?>">Lancer le rituel</a>
        <?php else: ?>
          <p class="biblio-vedette-texte">Encore <?= $vedetteSeuil - $vedetteXp ?> XP en <?= $e($vedette['nom']) ?> pour l'atteindre.</p>
          <div class="competences-barre" role="progressbar" aria-label="Progression vers ce totem" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pourcentageTotem($vedette) ?>"><div class="competences-remplissage" style="width: <?= $pourcentageTotem($vedette) ?>%"></div></div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($chemin)): ?>
    <!-- [DARINE · BIBLIOTHÈQUE] Le chemin : les totems du seuil le plus bas au plus haut. Chaque étape se remplit
         avec l'XP de SA compétence (pas de curseur commun : les totems ne se gagnent pas avec la même XP). -->
    <div class="biblio-chemin">
      <p class="biblio-chemin-compte"><strong><?= $nbMesEveilles ?> / <?= count($totems) ?></strong> totems éveillés</p>
      <ol class="biblio-chemin-etapes">
        <?php foreach ($chemin as $t):
            $etatEtape = $t['etat'] === RituelC::EVEILLE ? 'eveille' : ($t['etat'] === RituelC::PRET ? 'pret' : 'verrouille');
            $libelleEtape = $etatEtape === 'eveille' ? 'éveillé' : ($etatEtape === 'pret' ? "prêt à s'éveiller" : $pourcentageTotem($t) . ' %'); ?>
          <li class="biblio-etape biblio-etape-<?= $etatEtape ?>" style="--p: <?= $pourcentageTotem($t) ?>;">
            <span class="biblio-etape-noeud" aria-hidden="true"></span>
            <span class="biblio-etape-seuil"><?= (int) $t['seuil'] ?> XP</span>
            <span class="biblio-etape-competence"><?= $e($t['nom']) ?><span class="competences-visuellement-cache"> : <?= $e($libelleEtape) ?></span></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endif; ?>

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
    <!-- Vitrines : chaque totem debout sur son socle éclairé. Le numéro suit l'ordre de la collection complète. -->
    <?php $numeros = array_flip(array_column($totems, 'id_totem')); ?>
    <div class="biblio-grille">
      <?php $rangAffiche = 0; foreach ($affiches as $totem) {
          $eveille = $totem['etat'] === RituelC::EVEILLE;
          $pret = $totem['etat'] === RituelC::PRET;
          $etatClasse = $eveille ? 'eveille' : ($pret ? 'pret' : 'verrouille');
          $xp = (int) $totem['xp_c'];
          $seuil = (int) $totem['seuil'];
          $pourcentage = $seuil > 0 ? min(100, (int) round($xp * 100 / $seuil)) : 100;
          $numero = sprintf('%02d', ($numeros[$totem['id_totem']] ?? 0) + 1);
      ?>
      <article class="biblio-carte biblio-carte-<?= $etatClasse ?>" style="--i: <?= $rangAffiche++ ?>;">
        <div class="biblio-scene">
          <span class="biblio-numero">Nº <?= $numero ?></span>
          <?php /* Totem pas encore éveillé : seulement sa silhouette (filtre CSS), sans rotation à la souris. */ ?>
          <model-viewer class="biblio-modele<?= $eveille ? '' : ' biblio-silhouette' ?>"
                        src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
                        alt="<?= $eveille ? $e($totem['nom_totem']) : 'Totem inconnu' ?>"
                        loading="lazy" data-tourne-survol shadow-intensity="0"></model-viewer>
          <span class="biblio-socle" aria-hidden="true"></span>
        </div>

        <div class="biblio-infos">
          <?php if ($eveille): ?>
            <span class="biblio-etat">Éveillé</span>
          <?php elseif ($pret): ?>
            <span class="biblio-etat">Prêt à s'éveiller</span>
          <?php else: ?>
            <span class="biblio-etat">Verrouillé</span>
          <?php endif; ?>
          <?php /* Le titre est un lien qui couvre toute la vitrine : un clic n'importe où ouvre la page du totem. */ ?>
          <h2><a class="biblio-lien" href="totem.php?id=<?= (int) $totem['id_totem'] ?>"><?= $eveille ? $e($totem['nom_totem']) : '???' ?><span class="competences-visuellement-cache"> : voir la page du totem</span></a></h2>
          <p class="biblio-competence"><?= $e($totem['nom']) ?> · seuil <?= $seuil ?> XP</p>

          <?php if ($eveille): ?>
            <?php $dateEveil = $infosRituels[(int) $totem['id_totem']]['date_eveil'] ?? null; ?>
            <?php if ($dateEveil): ?>
              <p class="biblio-date">Éveillé le <?= $e(date('d/m/Y', strtotime($dateEveil))) ?></p>
            <?php endif; ?>
            <p class="biblio-description"><?= $e($totem['description_totem']) ?></p>
            <span class="competences-bouton-3d biblio-lire" aria-hidden="true">Lire son histoire</span>
          <?php elseif ($pret): ?>
            <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $totem['id_totem'] ?>">Lancer le rituel</a>
          <?php else: ?>
            <div class="competences-barre" role="progressbar" aria-label="Progression vers le totem" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pourcentage ?>"><div class="competences-remplissage" style="width: <?= $pourcentage ?>%"></div></div>
            <p class="biblio-description"><?= $xp ?> / <?= $seuil ?> XP · <span class="biblio-insecable">encore <?= $seuil - $xp ?> XP</span></p>
            <?php if ($indice($totem) !== ''): ?>
              <p class="biblio-indice"><span>Indice</span> <?= $e($indice($totem)) ?>…</p>
            <?php endif; ?>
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
<script nonce="<?= $e($cspNonce) ?>">
// Les totems des vitrines sont immobiles et tournent quand on les survole (ou qu'on se place dessus au clavier).
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  document.querySelectorAll('.biblio-carte').forEach(function (carte) {
    var modele = carte.querySelector('[data-tourne-survol]');
    if (!modele) return;
    var tourner = function () { modele.setAttribute('auto-rotate', ''); };
    var arreter = function () { modele.removeAttribute('auto-rotate'); };
    carte.addEventListener('mouseenter', tourner);
    carte.addEventListener('mouseleave', arreter);
    carte.addEventListener('focusin', tourner);
    carte.addEventListener('focusout', arreter);
  });
})();
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
