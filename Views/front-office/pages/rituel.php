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
   (seuil atteint, rituel pas encore réussi).
   MoveNet suit le corps dans la vidéo, Views/js/rituel-regles.js compte les répétitions ;
   à la fin, le script envoie le résultat en POST sur cette même page : statut = reussie / echouee.
   La vidéo reste dans le navigateur : rien n'est envoyé ni enregistré. */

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

// Résultat du rituel (envoyé par le script de l'épreuve).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statut = $_POST['statut'] ?? '';
    if (!in_array($statut, ['reussie', 'echouee'], true)) {
        $retour('erreur', "Le résultat du rituel n'est pas valide.");
    }
    $rituelC->enregistrerTentative(new TentativeRituel(
        null, $idUtilisateur, (int) $rituel['id_rituel'], null, $statut, $statut === 'reussie' ? 100 : 0
    ));
    $statut === 'reussie'
        ? $retour('succes', '🔥 Rituel réussi ! ' . $rituel['nom_totem'] . " s'est éveillé.")
        : $retour('erreur', "Rituel interrompu. Tu peux réessayer quand tu veux.");
}

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$exercice = RituelC::EXERCICES[$rituel['exercice']] ?? null;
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
      <h2>🎥 Épreuve webcam</h2>
      <p class="rituel-consigne"><?= $e($rituel['consigne']) ?></p>
      <p class="competences-part">Objectif : <strong><?= $e($rituel['objectif']) ?> <?= $e($exercice['unite'] ?? '') ?></strong> · <?= $e($exercice['libelle'] ?? '') ?></p>
    </div>
  </section>

  <!-- Zone de l'épreuve : MoveNet suit le corps, Views/js/rituel-regles.js compte les répétitions.
       data-* : paramètres lus par le script de l'épreuve. -->
  <section class="competences-bloc" id="zone-epreuve"
           data-exercice="<?= $e($rituel['exercice']) ?>"
           data-objectif="<?= $e($rituel['objectif']) ?>"
           data-modele="../../models/movenet/model.json">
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
<!-- TensorFlow.js + détection de pose (copies locales dans Views/lib/tfjs/, modèle dans Views/models/movenet/) -->
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/tf.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../lib/tfjs/pose-detection.min.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/rituel-regles.js"></script>
<script nonce="<?= $e($cspNonce) ?>" src="../../js/rituel-webcam.js"></script>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
