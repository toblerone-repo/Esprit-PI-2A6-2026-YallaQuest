<?php
// Darine : page d'un totem (bibliothèque). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences'; // même feuille de style que « Mes compétences »
AuthController::requireAuth();

/* [DARINE · BIBLIOTHÈQUE] Page d'un totem : son grand modèle 3D et son histoire.
   - éveillé : le modèle en couleur, son nom, sa date d'éveil et son histoire
   - prêt / verrouillé : sa silhouette, l'XP qui manque (ou le rituel) ; le nom et l'histoire restent cachés
   Flèches vers le totem précédent et le suivant, dans l'ordre de la bibliothèque. */

require_once __DIR__ . '/../../../Controllers/competenceC.php';
require_once __DIR__ . '/../../../Controllers/totemC.php';
require_once __DIR__ . '/../../../Controllers/rituelC.php';

$idUtilisateur = (int) $_SESSION['user_id'];
$totemC = new TotemC();
$totemC->actualiserTotemUtilisateur($idUtilisateur);
$infosRituels = (new RituelC())->rituelsUtilisateur($idUtilisateur);

// La collection, dans le même ordre (et avec les mêmes numéros) que la bibliothèque.
$collection = [];
foreach ((new CompetenceC())->progressionUtilisateur($idUtilisateur) as $ligne) {
    if ($ligne['id_totem'] === null) {
        continue;
    }
    $ligne['etat'] = RituelC::etatTotem($ligne['xp_c'], $ligne['seuil'], $infosRituels[(int) $ligne['id_totem']] ?? null);
    $collection[] = $ligne;
}

$idDemande = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? (int) $_GET['id'] : 0;
$position = array_search($idDemande, array_map('intval', array_column($collection, 'id_totem')), true);
if ($position === false) {
    header('Location: bibliotheque-totems.php'); // totem inconnu : retour à la collection
    exit;
}

$totem = $collection[$position];
$fiche = $totemC->getTotem($idDemande);               // pour l'histoire
$eveille = $totem['etat'] === RituelC::EVEILLE;
$pret = $totem['etat'] === RituelC::PRET;
$etatClasse = $eveille ? 'eveille' : ($pret ? 'pret' : 'verrouille');
$xp = (int) $totem['xp_c'];
$seuil = (int) $totem['seuil'];
$pourcentage = $seuil > 0 ? min(100, (int) round($xp * 100 / $seuil)) : 100;
$numero = sprintf('%02d', $position + 1);
$dateEveil = $infosRituels[$idDemande]['date_eveil'] ?? null;

// L'histoire, découpée en paragraphes (une ligne vide les sépare). Sans histoire : la description.
$texteHistoire = trim((string) ($fiche['histoire'] ?? ''));
$paragraphes = $texteHistoire !== ''
    ? array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', $texteHistoire))))
    : [trim((string) $totem['description_totem'])];

$indice = trim(preg_split('/[,:;.!?]/u', (string) $totem['description_totem'])[0] ?? '');

// Voisins dans la collection (la liste boucle : après le dernier vient le premier).
$total = count($collection);
$voisin = function (int $decalage) use ($collection, $position, $total) {
    $i = ($position + $decalage + $total) % $total;
    return ['totem' => $collection[$i], 'numero' => sprintf('%02d', $i + 1)];
};
$precedent = $total > 1 ? $voisin(-1) : null;
$suivant = $total > 1 ? $voisin(1) : null;
$nomVisible = fn(array $t) => $t['etat'] === RituelC::EVEILLE ? $t['nom_totem'] : '???';

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cheminModele = fn($fichier) => '../../models/totems/' . rawurlencode((string) $fichier);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php
    $pageTitle = ($eveille ? $totem['nom_totem'] : 'Totem Nº ' . $numero) . ' · Bibliothèque des totems · YallaQuest';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="competences-page">

  <section class="competences-bloc totem-page totem-page-<?= $etatClasse ?>">
    <a class="biblio-retour" href="bibliotheque-totems.php">← Bibliothèque des totems</a>

    <div class="totem-fiche">
      <!-- La scène : le modèle en grand, qu'on peut tourner et rapprocher -->
      <div class="totem-scene">
        <span class="biblio-numero">Nº <?= $numero ?></span>
        <model-viewer class="totem-modele<?= $eveille ? '' : ' biblio-silhouette' ?>"
                      src="<?= $e($cheminModele($totem['visuel_totem'])) ?>"
                      alt="<?= $eveille ? $e($totem['nom_totem']) : 'Totem inconnu' ?>"
                      auto-rotate auto-rotate-delay="0" rotation-per-second="18deg"
                      camera-controls<?= $eveille ? '' : ' disable-zoom' ?> shadow-intensity="0"
                      interaction-prompt="none"></model-viewer>
        <span class="biblio-socle" aria-hidden="true"></span>
        <?php if ($eveille): ?>
          <p class="totem-scene-aide">Fais-le tourner, rapproche-toi</p>
        <?php endif; ?>
      </div>

      <div class="totem-recit">
        <?php if ($eveille): ?>
          <span class="biblio-etat">Éveillé</span>
        <?php elseif ($pret): ?>
          <span class="biblio-etat">Prêt à s'éveiller</span>
        <?php else: ?>
          <span class="biblio-etat">Verrouillé</span>
        <?php endif; ?>

        <h1><?= $eveille ? $e($totem['nom_totem']) : '???' ?></h1>
        <p class="totem-meta">
          <?= $e($totem['nom']) ?> · seuil <?= $seuil ?> XP
          <?php if ($eveille && $dateEveil): ?>
            · <span class="totem-date">éveillé le <?= $e(date('d/m/Y', strtotime($dateEveil))) ?></span>
          <?php endif; ?>
        </p>

        <?php if ($eveille): ?>
          <div class="totem-histoire">
            <?php foreach ($paragraphes as $paragraphe): ?>
              <p><?= nl2br($e($paragraphe)) ?></p>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="totem-cache">
            <p class="totem-cache-titre">Éveille ce totem pour lire son histoire.</p>
            <?php if ($indice !== ''): ?>
              <p class="biblio-indice"><span>Indice</span> <?= $e($indice) ?>…</p>
            <?php endif; ?>
          </div>

          <?php if ($pret): ?>
            <p class="totem-progression-texte">Le seuil est atteint en <?= $e($totem['nom']) ?> : réussis son rituel pour l'éveiller.</p>
            <a class="competences-bouton-rituel" href="rituel.php?totem=<?= (int) $totem['id_totem'] ?>">Lancer le rituel</a>
          <?php else: ?>
            <p class="totem-progression-texte"><?= $xp ?> / <?= $seuil ?> XP en <?= $e($totem['nom']) ?> · <span class="biblio-insecable">encore <?= $seuil - $xp ?> XP</span></p>
            <div class="competences-barre" role="progressbar" aria-label="Progression vers ce totem" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pourcentage ?>"><div class="competences-remplissage" style="width: <?= $pourcentage ?>%"></div></div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($precedent && $suivant): ?>
    <!-- Totem précédent / suivant dans la collection -->
    <nav class="totem-voisins" aria-label="Autres totems">
      <a class="totem-voisin totem-voisin-precedent" href="totem.php?id=<?= (int) $precedent['totem']['id_totem'] ?>">
        <span class="totem-voisin-sens">Précédent · Nº <?= $precedent['numero'] ?></span>
        <span class="totem-voisin-nom"><?= $e($nomVisible($precedent['totem'])) ?></span>
      </a>
      <a class="totem-voisin totem-voisin-suivant" href="totem.php?id=<?= (int) $suivant['totem']['id_totem'] ?>">
        <span class="totem-voisin-sens">Suivant · Nº <?= $suivant['numero'] ?></span>
        <span class="totem-voisin-nom"><?= $e($nomVisible($suivant['totem'])) ?></span>
      </a>
    </nav>
    <?php endif; ?>
  </section>

</main>

<script type="module" nonce="<?= $e($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
