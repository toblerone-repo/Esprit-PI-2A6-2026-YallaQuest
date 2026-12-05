<?php
// Darine : liste des rituels d'éveil (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'rituels';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD RITUEL] Read : un rituel par totem, avec jointure sur le totem et sa compétence.
   Ajout : addRituel.php · Modification : updateRituel.php?id=... · Suppression : deleteRituel.php (POST). */

require_once __DIR__ . '/../../../Controllers/rituelC.php';
$rituelC = new RituelC();
// [DARINE · RECHERCHE] Recherche par nom du totem ou de la compétence + type (webcam / photo),
// lus dans l'adresse (formulaire GET de recherche.php).
$texteGet = fn(string $cle) => is_string($_GET[$cle] ?? null) ? mb_substr(trim($_GET[$cle]), 0, 100) : '';
$q = $texteGet('q');
$filtre = isset(RituelC::TYPES[$texteGet('type')]) ? $texteGet('type') : '';
$liste = $rituelC->listRituels($q, $filtre);
$recherche = [
    'q' => $q, 'placeholder' => 'Nom du totem ou de la compétence…', 'nb' => count($liste),
    'filtre' => ['nom' => 'type', 'libelle' => 'Type', 'tous' => 'Tous', 'options' => RituelC::TYPES, 'actif' => $filtre],
];
$nbDisponibles = count($rituelC->totemsDisponibles());
$objets = RituelC::objets();

$message = $_SESSION['flash_rituels'] ?? null;
unset($_SESSION['flash_rituels']);

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$libellesObjets = fn(array $cles) => implode(', ', array_map(fn($c) => $objets[$c] ?? $c, $cles));

$title = 'Rituels | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Rituels d'éveil</h1>
    </div>
    <?php if ($nbDisponibles > 0): ?>
      <a class="competences-admin-bouton competences-admin-bouton-principal" href="addRituel.php">+ Nouveau rituel</a>
    <?php endif; ?>
  </div>

  <?php if ($message): ?>
    <p class="competences-admin-message competences-admin-message-<?= $message['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status">
      <?= $e($message['texte']) ?>
    </p>
  <?php endif; ?>

  <section class="competences-admin-bloc">
    <div class="competences-admin-bloc-titre">
      <h2>Liste des rituels</h2>
      <p class="competences-admin-info">
        Quand un membre atteint le seuil d'un totem, il doit réussir son rituel pour l'éveiller
        <?php if ($nbDisponibles === 0 && !empty($liste)): ?>· tous les totems ont leur rituel<?php endif; ?>
      </p>
    </div>

    <?php require __DIR__ . '/recherche.php'; ?>

    <?php if (empty($liste) && $rechercheActive): ?>
      <p class="competences-admin-vide">Aucun rituel ne correspond à cette recherche. <a href="?">Voir tous les rituels</a>.</p>
    <?php elseif (empty($liste)): ?>
      <p class="competences-admin-vide">
        Aucun rituel pour l'instant.
        <?php if ($nbDisponibles > 0): ?>
          <a href="addRituel.php">Ajouter le premier rituel</a>.
        <?php else: ?>
          Créez d'abord un <a href="addTotem.php">totem</a>.
        <?php endif; ?>
      </p>
    <?php else: ?>
    <div class="competences-admin-tableau">
      <table>
        <tr>
            <th>ID</th>
            <th>Totem</th>
            <th>Compétence</th>
            <th>Type</th>
            <th>Épreuve</th>
            <th>Consigne</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($liste as $rituel) { ?>
          <tr>
            <td><?= (int) $rituel['id_rituel'] ?></td>
            <td class="competences-admin-totem"><?= $e($rituel['nom_totem']) ?> <span class="rituel-seuil"><?= (int) $rituel['seuil'] ?> XP</span></td>
            <td><?= $e($rituel['nom_competence'] ?? '') ?></td>
            <td><span class="rituel-badge rituel-badge-<?= $e($rituel['type']) ?>"><?= $rituel['type'] === 'webcam' ? '🎥 Webcam' : '📷 Photo' ?></span></td>
            <td class="rituel-epreuve">
              <?php if ($rituel['type'] === 'webcam'): ?>
                <?php $ex = RituelC::EXERCICES[$rituel['exercice']] ?? null; ?>
                <?= $e($rituel['objectif']) ?> <?= $e($ex['unite'] ?? '') ?> · <?= $e($ex['libelle'] ?? $rituel['exercice']) ?>
              <?php else: ?>
                <?php $c = $rituel['criteres'] ?? []; ?>
                ✅ <?= (int) ($c['min'] ?? 1) ?> parmi : <?= $e($libellesObjets($c['requis'] ?? [])) ?>
                <?php if (!empty($c['interdits'])): ?><br>❌ <?= $e($libellesObjets($c['interdits'])) ?><?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="competences-admin-description"><?= $e($rituel['consigne']) ?></td>
            <td>
              <div class="competences-admin-actions">
                <a class="competences-admin-bouton competences-admin-bouton-petit" href="updateRituel.php?id=<?= (int) $rituel['id_rituel'] ?>">Modifier</a>
                <form action="deleteRituel.php" method="POST" onsubmit="return confirm('Supprimer ce rituel ? Les tentatives des membres seront aussi supprimées.');">
                  <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                  <input type="hidden" name="id" value="<?= (int) $rituel['id_rituel'] ?>">
                  <button type="submit" class="competences-admin-bouton competences-admin-bouton-petit competences-admin-bouton-supprimer">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php } ?>
      </table>
    </div>
    <?php endif; ?>
  </section>

</div>

<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
