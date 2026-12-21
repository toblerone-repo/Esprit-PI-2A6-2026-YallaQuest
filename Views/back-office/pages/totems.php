<?php
// Darine : liste des totems (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'totems';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD TOTEM] Read : liste avec jointure sur la compétence
   Ajout : addTotem.php · Modification : updateTotem.php?id=... · Suppression : deleteTotem.php (POST). */

require_once __DIR__ . '/../../../Controllers/totemC.php';
$totemC = new TotemC();
// [DARINE · RECHERCHE] Recherche par nom ou id, lue dans l'adresse (formulaire GET de recherche.php).
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
// Filtre comme sur les pages Aventuriers et Quêtes : la compétence du totem.
require_once __DIR__ . '/../../../Controllers/competenceC.php';
$optionsCompetence = array_column((new CompetenceC())->listCompetences(), 'nom', 'id_competence');
$filtreCompetence = isset($optionsCompetence[(int) ($_GET['competence'] ?? 0)]) ? (int) $_GET['competence'] : '';
$liste = $totemC->listTotems($q, ['competence' => $filtreCompetence]);
$recherche = [
  'q' => $q, 'placeholder' => 'Nom, description ou id…', 'nb' => count($liste),
  'total' => count($totemC->listTotems()), 'noms' => ['totem', 'totems'],
  'filtres' => [['nom' => 'competence', 'libelle' => 'Compétence', 'tous' => 'Toutes', 'options' => $optionsCompetence, 'valeur' => $filtreCompetence]],
];
$nbDisponibles = count($totemC->competencesDisponibles());
$stats = $totemC->statistiques(); // [DARINE · STATISTIQUES]

$message = $_SESSION['flash_totems'] ?? null;
unset($_SESSION['flash_totems']);

$title = 'Totems | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <h1>Totems</h1>
    </div>
    <?php if ($nbDisponibles > 0): ?>
      <a class="competences-admin-bouton competences-admin-bouton-principal" href="addTotem.php">+ Nouveau totem</a>
    <?php endif; ?>
  </div>

  <?php if ($message): ?>
    <p class="competences-admin-message competences-admin-message-<?= $message['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status">
      <?= htmlspecialchars($message['texte'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </p>
  <?php endif; ?>

  <section class="competences-admin-bloc">
    <div class="competences-admin-bloc-titre">
      <h2>Liste des totems</h2>
      <p class="competences-admin-info">
        Un totem par compétence · débloqué quand l'XP du membre atteint le seuil
        <?php if ($nbDisponibles === 0): ?>· toutes les compétences ont leur totem<?php endif; ?>
      </p>
    </div>

    <!-- [DARINE · STATISTIQUES] -->
    <div class="stats-chiffres">
      <div class="stats-chiffre"><span class="stats-valeur"><?= (int) $stats['nb_porteurs'] ?></span><span class="stats-libelle">membres portent un totem</span></div>
      <div class="stats-chiffre"><span class="stats-valeur"><?= htmlspecialchars($stats['plus'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><span class="stats-libelle">totem le plus porté</span></div>
    </div>

    <?php require __DIR__ . '/recherche.php'; ?>

    <?php if (empty($liste) && $rechercheActive): ?>
      <p class="competences-admin-vide">Aucun totem ne correspond à cette recherche. <a href="?">Voir tous les totems</a>.</p>
    <?php elseif (empty($liste)): ?>
      <p class="competences-admin-vide">
        Aucun totem pour l'instant.
        <?php if ($nbDisponibles > 0): ?>
          <a href="addTotem.php">Ajouter le premier totem</a>.
        <?php else: ?>
          Créez d'abord une <a href="addCompetence.php">compétence</a>.
        <?php endif; ?>
      </p>
    <?php else: ?>
    <div class="competences-admin-tableau">
      <table>
        <tr>
            <th>ID</th>
            <th>Visuel</th>
            <th>Nom</th>
            <th>Compétence</th>
            <th>Seuil XP</th>
            <th>Description</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($liste as $totem) { ?>
          <tr>
            <td><?= htmlspecialchars((string) $totem['id_totem'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><model-viewer class="competences-admin-visuel" src="../../models/totems/<?= htmlspecialchars(rawurlencode($totem['visuel']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="<?= htmlspecialchars($totem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" loading="lazy" auto-rotate></model-viewer></td>
            <td class="competences-admin-totem"><?= htmlspecialchars($totem['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($totem['nom_competence'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $totem['seuil'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> XP</td>
            <td class="competences-admin-description"><?= htmlspecialchars($totem['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td>
              <div class="competences-admin-actions">
                <a class="competences-admin-bouton competences-admin-bouton-petit" href="updateTotem.php?id=<?= urlencode((string) $totem['id_totem']) ?>">Modifier</a>
                <form action="deleteTotem.php" method="POST" onsubmit="return confirm('Supprimer ce totem ? Les membres qui le portent le perdront.');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string) $totem['id_totem'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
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

<script type="module" nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../lib/model-viewer/model-viewer.min.js"></script>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
