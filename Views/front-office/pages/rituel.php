<?php
// Darine : rituel d'éveil d'un totem (front-office). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireAuth();

/* [DARINE · RITUELS] Page du rituel : rituel.php?totem=ID
   Accessible seulement si le totem est « prêt à s'éveiller » pour le membre
   (seuil atteint, rituel pas encore réussi, pas de photo en attente).
   L'épreuve envoie son résultat en POST sur cette même page :
     - rituel webcam : statut = reussie / echouee (étape 3, MoveNet)
     - rituel photo  : envoi de la photo et du score (étape 4, COCO-SSD) */

require_once __DIR__ . '/../../../Controllers/rituelC.php';

$idUtilisateur = (int) $_SESSION['user_id'];
$rituelC = new RituelC();

$idTotem = $_POST['totem'] ?? $_GET['totem'] ?? null;
$rituel = (is_string($idTotem) && ctype_digit($idTotem)) ? $rituelC->rituelPourMembre((int) $idTotem, $idUtilisateur) : false;

$retour = function (string $type, string $texte) {
    $_SESSION['flash_rituel'] = ['type' => $type, 'texte' => $texte];
    header('Location: competences.php');
    exit;
};

if (!$rituel) {
    $retour('erreur', "Ce rituel n'existe pas.");
}
if ($rituel['etat'] === RituelC::VERROUILLE) {
    $retour('erreur', "Atteins d'abord le seuil de " . $rituel['seuil'] . " XP pour lancer ce rituel.");
}
if ($rituel['etat'] === RituelC::EVEILLE) {
    $retour('succes', $rituel['nom_totem'] . ' est déjà éveillé.');
}
if ($rituel['etat'] === RituelC::EN_ATTENTE) {
    $retour('succes', 'Ton rituel pour ' . $rituel['nom_totem'] . " est en attente de validation par l'équipe.");
}

// Résultat d'un rituel webcam (envoyé par le script de l'épreuve).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $rituel['type'] === 'webcam') {
    $statut = $_POST['statut'] ?? '';
    if (!in_array($statut, ['reussie', 'echouee'], true)) {
        $retour('erreur', "Le résultat du rituel n'est pas valide.");
    }
    $rituelC->enregistrerTentative(new TentativeRituel(
        null, $idUtilisateur, (int) $rituel['id_rituel'], null, $statut, null, $statut === 'reussie' ? 100 : 0, null
    ));
    $statut === 'reussie'
        ? $retour('succes', '🔥 Rituel réussi ! ' . $rituel['nom_totem'] . " s'est éveillé.")
        : $retour('erreur', "Rituel interrompu. Tu peux réessayer quand tu veux.");
}

// Résultat d'un rituel photo : la page envoie la photo et la liste des objets que COCO-SSD y a vus.
// Le score et la décision sont calculés ici, côté serveur (RituelC::evaluerPhoto).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $rituel['type'] === 'photo') {
    $envoi = RituelC::enregistrerPreuve($_FILES['photo'] ?? null);
    if ($envoi['erreur'] !== '') {
        // Photo invalide : on reste sur la page du rituel, avec le message.
        $_SESSION['flash_rituel_page'] = $envoi['erreur'];
        header('Location: rituel.php?totem=' . (int) $rituel['id_totem']);
        exit;
    }
    $detectes = RituelC::objetsDepuisJson($_POST['objets'] ?? '');
    $resultat = RituelC::evaluerPhoto($rituel['criteres'] ?? [], $detectes);

    // La photo n'est gardée que si l'admin doit la regarder.
    $preuve = $resultat['statut'] === 'en_attente' ? $envoi['fichier'] : null;
    if ($preuve === null) {
        @unlink(RituelC::dossierPreuves() . '/' . $envoi['fichier']);
    }
    $rituelC->enregistrerTentative(new TentativeRituel(
        null, $idUtilisateur, (int) $rituel['id_rituel'], null, $resultat['statut'], $preuve, $resultat['score'], null, $detectes
    ));

    $libelles = RituelC::objets();
    $noms = fn(array $cles) => implode(', ', array_map(fn($c) => $libelles[$c] ?? $c, $cles));
    if ($resultat['statut'] === 'reussie') {
        $retour('succes', '📷 Photo validée (' . $resultat['score'] . '/100) ! ' . $rituel['nom_totem'] . " s'est éveillé.");
    }
    if ($resultat['statut'] === 'en_attente') {
        $retour('succes', "📷 Photo envoyée (score " . $resultat['score'] . "/100) : l'équipe va la vérifier.");
    }
    $raison = !empty($resultat['interdits'])
        ? 'Objet interdit sur la photo : ' . $noms($resultat['interdits']) . '.'
        : 'Objets trouvés : ' . count($resultat['requis']) . ' sur ' . $resultat['minimum'] . ' demandé(s).';
    $retour('erreur', 'Photo refusée (' . $resultat['score'] . '/100). ' . $raison . ' Réessaie avec une autre photo.');
}

$messagePage = $_SESSION['flash_rituel_page'] ?? null;
unset($_SESSION['flash_rituel_page']);

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$exercice = RituelC::EXERCICES[$rituel['exercice'] ?? ''] ?? null;
$objets = RituelC::objets();
$libellesObjets = fn(array $cles) => implode(', ', array_map(fn($c) => $objets[$c] ?? $c, $cles));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php
    $pageTitle = 'Rituel · ' . $rituel['nom_totem'] . ' · YallaQuest';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body>
<?php include_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="competences-page">

  <section class="competences-hero">
    <p class="competences-sur-titre">Rituel d'éveil · <?= $e($rituel['nom_competence'] ?? '') ?></p>
    <h1><?= $e($rituel['nom_totem']) ?></h1>
    <p class="competences-intro">Tu as atteint le seuil de <?= $e($rituel['seuil']) ?> XP. Réussis cette épreuve pour éveiller ton totem.</p>
  </section>

  <section class="competences-bloc rituel-bloc">
    <!-- Le totem dort (sombre) tant que le rituel n'est pas réussi. -->
    <model-viewer class="competences-totem-3d rituel-totem-endormi" src="../../models/totems/<?= $e(rawurlencode($rituel['visuel_totem'])) ?>"
                  alt="<?= $e($rituel['nom_totem']) ?>" auto-rotate disable-zoom></model-viewer>

    <div class="rituel-details">
      <h2><?= $rituel['type'] === 'webcam' ? '🎥 Épreuve webcam' : '📷 Épreuve photo' ?></h2>
      <p class="rituel-consigne"><?= $e($rituel['consigne']) ?></p>
      <?php if ($rituel['dernier_refus'] !== null): ?>
        <p class="competences-message competences-message-erreur">Ta dernière photo a été refusée par l'équipe<?= $rituel['dernier_refus'] !== '' ? ' : « ' . $e($rituel['dernier_refus']) . ' »' : '' ?>. Tu peux réessayer.</p>
      <?php endif; ?>

      <?php if ($rituel['type'] === 'webcam'): ?>
        <p class="competences-part">Objectif : <strong><?= $e($rituel['objectif']) ?> <?= $e($exercice['unite'] ?? '') ?></strong> · <?= $e($exercice['libelle'] ?? '') ?></p>
      <?php else: ?>
        <?php $c = $rituel['criteres'] ?? []; ?>
        <p class="competences-part">La photo doit montrer au moins <strong><?= (int) ($c['min'] ?? 1) ?></strong> de ces objets : <?= $e($libellesObjets($c['requis'] ?? [])) ?></p>
        <?php if (!empty($c['interdits'])): ?>
          <p class="competences-part">Interdits : <?= $e($libellesObjets($c['interdits'])) ?></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <!-- Zone de l'épreuve : la caméra (étape 3) ou l'envoi de photo (étape 4) s'affichent ici.
       data-* : paramètres lus par le script de l'épreuve. -->
  <section class="competences-bloc" id="zone-epreuve"
           data-type="<?= $e($rituel['type']) ?>"
           data-exercice="<?= $e($rituel['exercice'] ?? '') ?>"
           data-objectif="<?= $e($rituel['objectif'] ?? '') ?>"
           data-criteres="<?= $e(json_encode($rituel['criteres'] ?? null)) ?>"
           data-modele="../../models/movenet/model.json">
    <?php if ($rituel['type'] === 'webcam'): ?>
      <!-- Rituel webcam : MoveNet suit le corps, Views/js/rituel-regles.js compte les répétitions. -->
      <div class="rituel-webcam">
        <div class="rituel-ecran">
          <video class="rituel-video" playsinline muted></video>
          <canvas class="rituel-canevas"></canvas>
          <p class="rituel-compteur" aria-live="polite"></p>
        </div>
        <div class="rituel-progression"><div class="rituel-progression-remplissage"></div></div>
        <p class="rituel-message" aria-live="polite">Place-toi face à la caméra, en entier, avec un peu de recul.</p>
        <div class="rituel-boutons">
          <button type="button" class="competences-bouton-rituel rituel-demarrer">Activer la caméra</button>
          <button type="button" class="competences-bouton-3d rituel-abandonner" hidden>Abandonner</button>
        </div>
        <p class="competences-part">La vidéo reste sur ton appareil : rien n'est enregistré ni envoyé.</p>
      </div>
    <?php else: ?>
      <!-- Rituel photo : COCO-SSD repère les objets dans le navigateur ; le serveur calcule le score. -->
      <?php $c = $rituel['criteres'] ?? []; ?>
      <form method="POST" enctype="multipart/form-data" class="rituel-photo" id="form-photo-rituel"
            data-modele-coco="../../models/coco-ssd/model.json"
            data-libelles="<?= $e(json_encode(RituelC::objets(), JSON_UNESCAPED_UNICODE)) ?>">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="totem" value="<?= (int) $rituel['id_totem'] ?>">
        <input type="hidden" name="objets" value="[]">

        <?php if ($messagePage): ?>
          <p class="competences-message competences-message-erreur" role="alert"><?= $e($messagePage) ?></p>
        <?php endif; ?>

        <label class="competences-bouton-rituel rituel-choisir">
          📷 Choisir ou prendre une photo
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
        </label>

        <div class="rituel-ecran-photo" hidden>
          <img class="rituel-apercu" alt="Ta photo">
          <canvas class="rituel-cadres"></canvas>
        </div>

        <p class="rituel-message" aria-live="polite">Prends une photo bien éclairée, les objets bien visibles.</p>

        <ul class="rituel-liste-objets">
          <?php foreach ($c['requis'] ?? [] as $objet) { ?>
            <li data-objet="<?= $e($objet) ?>" data-sorte="requis"><span class="rituel-coche">⬜</span> <?= $e($objets[$objet] ?? $objet) ?></li>
          <?php } ?>
          <?php foreach ($c['interdits'] ?? [] as $objet) { ?>
            <li data-objet="<?= $e($objet) ?>" data-sorte="interdit"><span class="rituel-coche">🚫</span> <?= $e($objets[$objet] ?? $objet) ?> <small>(interdit)</small></li>
          <?php } ?>
        </ul>

        <button type="submit" class="competences-bouton-rituel rituel-envoyer" disabled>Envoyer ma photo</button>
        <p class="competences-part">L'analyse se fait sur ton appareil. La photo n'est gardée que si l'équipe doit la vérifier.</p>
      </form>
    <?php endif; ?>
  </section>

  <!-- Formulaire envoyé par le script de l'épreuve quand elle se termine. -->
  <form method="POST" id="form-resultat-rituel" hidden>
    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
    <input type="hidden" name="totem" value="<?= (int) $rituel['id_totem'] ?>">
    <input type="hidden" name="statut" value="">
  </form>

  <p><a class="competences-bouton-3d" href="competences.php">← Retour à mes compétences</a></p>

</main>

<script type="module" nonce="<?= $e($cspNonce) ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<?php if ($rituel['type'] === 'webcam'): ?>
<!-- TensorFlow.js + détection de pose (copies locales dans Views/lib/tfjs/) -->
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/tf.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/pose-detection.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/rituel-regles.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/rituel-webcam.js"></script>
<?php else: ?>
<!-- TensorFlow.js + COCO-SSD (copies locales dans Views/lib/tfjs/, modèle dans Views/models/coco-ssd/) -->
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/tf.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/coco-ssd.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/rituel-photo.js"></script>
<?php endif; ?>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
