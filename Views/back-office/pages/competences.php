<?php
// Darine : liste des compétences (CRUD). Houssem : protection CSRF/XSS.
require_once __DIR__ . '/../../../Controllers/AuthController.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'competences';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

/* [DARINE · CRUD COMPÉTENCE] Read : liste 
   Ajout : addCompetence.php · Modification : updateCompetence.php?id=...
   Suppression : formulaire POST vers deleteCompetence.php. */

require_once __DIR__ . '/../../../Controllers/competenceC.php';
$competenceC = new CompetenceC();
// [DARINE · RECHERCHE] Recherche par nom ou id, lue dans l'adresse (formulaire GET de recherche.php).
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
// Filtre comme sur les pages Aventuriers et Quêtes : compétences avec ou sans totem.
$optionsTotem = ['avec' => 'Avec totem', 'sans' => 'Sans totem'];
$filtreTotem = isset($optionsTotem[$_GET['totem'] ?? '']) ? $_GET['totem'] : '';
$liste = $competenceC->listCompetences($q, ['totem' => $filtreTotem]);
$recherche = [
  'q' => $q, 'placeholder' => 'Nom, description ou id…', 'nb' => count($liste),
  'total' => count($competenceC->listCompetences()), 'noms' => ['compétence', 'compétences'],
  'filtres' => [['nom' => 'totem', 'libelle' => 'Totem', 'tous' => 'Tous', 'options' => $optionsTotem, 'valeur' => $filtreTotem]],
];
$totalParts = $competenceC->totalPourcentages();
$stats = $competenceC->statistiques(); // [DARINE · STATISTIQUES]
// [DARINE · ÉQUILIBRE] Compétence le plus souvent « à rattraper » chez les membres (même règle que la page Compétences).
$aRattraper = $competenceC->competencesARattraper();
$plusARattraper = ($aRattraper[0]['membres'] ?? 0) > 0 ? $aRattraper[0] : null;

// Message laissé par addCompetence / updateCompetence / deleteCompetence, affiché une seule fois.
$message = $_SESSION['flash_competences'] ?? null;
unset($_SESSION['flash_competences']);

$title = 'Compétences | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <h1>Compétences</h1>
    </div>
    <a class="competences-admin-bouton competences-admin-bouton-principal" href="addCompetence.php">+ Nouvelle compétence</a>
  </div>

  <?php if ($message): ?>
    <p class="competences-admin-message competences-admin-message-<?= $message['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status">
      <?= htmlspecialchars($message['texte'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </p>
  <?php endif; ?>

  <section class="competences-admin-bloc">
    <div class="competences-admin-bloc-titre">
      <h2>Liste des compétences</h2>
      <p class="competences-admin-info">
        <?= count($liste) ?> compétence<?= count($liste) > 1 ? 's' : '' ?>
        · chaque membre les possède toutes
        · objectif conseillé : part de l'XP à viser dans chaque compétence
        · total des objectifs :<?= htmlspecialchars(CompetenceC::formatPourcentage($totalParts), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> %
      </p>
    </div>

    <!-- [DARINE · STATISTIQUES] -->
    <div class="stats-chiffres">
      <div class="stats-chiffre"><span class="stats-valeur"><?= (int) $stats['xp_totale'] ?> XP</span><span class="stats-libelle">gagnée par les membres</span></div>
      <div class="stats-chiffre"><span class="stats-valeur"><?= htmlspecialchars($stats['plus'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><span class="stats-libelle">compétence la plus travaillée</span></div>
      <div class="stats-chiffre"><span class="stats-valeur"><?= htmlspecialchars($stats['moins'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><span class="stats-libelle">compétence la moins travaillée</span></div>
      <div class="stats-chiffre" title="<?= htmlspecialchars(implode(' · ', array_map(fn($l) => $l['nom'] . ' : ' . (int) $l['membres'], $aRattraper)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <span class="stats-valeur"><?= htmlspecialchars($plusARattraper['nom'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <span class="stats-libelle"><?php if ($plusARattraper): ?>à rattraper chez <?= (int) $plusARattraper['membres'] ?> membre<?= (int) $plusARattraper['membres'] > 1 ? 's' : '' ?> sur <?= (int) $plusARattraper['total_membres'] ?><?php else: ?>aucune compétence à rattraper<?php endif; ?></span>
      </div>
    </div>

    <?php require __DIR__ . '/recherche.php'; ?>

    <?php if (empty($liste) && $rechercheActive): ?>
      <p class="competences-admin-vide">Aucune compétence ne correspond à cette recherche. <a href="?">Voir toutes les compétences</a>.</p>
    <?php elseif (empty($liste)): ?>
      <p class="competences-admin-vide">Aucune compétence pour l'instant. <a href="addCompetence.php">Ajouter la première compétence</a>.</p>
    <?php else: ?>
    <div class="competences-admin-tableau">
      <table>
        <tr>
            <th>ID</th>
            <th>Visuel</th>
            <th>Nom</th>
            <th>Description</th>
            <th>Objectif XP</th>
            <th>Totem</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($liste as $competence) { ?>
          <tr>
            <td><?= htmlspecialchars((string) $competence['id_competence'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td>
              <?php if (!empty($competence['visuel'])): ?>
                <img class="competences-admin-visuel" src="../../img/competences/<?= htmlspecialchars(rawurlencode($competence['visuel']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>?v=<?= (int) @filemtime(__DIR__ . '/../../img/competences/' . basename((string) $competence['visuel'])) ?>" alt="<?= htmlspecialchars($competence['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
              <?php else: ?>
                <span class="competences-admin-info">Aucun</span>
              <?php endif; ?>
            </td>
            <td><strong><?= htmlspecialchars($competence['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></td>
            <td class="competences-admin-description"><?= htmlspecialchars($competence['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><span class="competences-admin-pourcentage"><?= htmlspecialchars(CompetenceC::formatPourcentage($competence['pourcentage'] ?? 0), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> %</span></td>
            <td class="competences-admin-totem"><?= $competence['nom_totem'] !== null ? htmlspecialchars($competence['nom_totem'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '<span class="competences-admin-info">Aucun</span>' ?></td>
            <td>
              <div class="competences-admin-actions">
                <a class="competences-admin-bouton competences-admin-bouton-petit" href="updateCompetence.php?id=<?= urlencode((string) $competence['id_competence']) ?>">Modifier</a>
                <form action="deleteCompetence.php" method="POST" onsubmit="return confirm('Supprimer cette compétence ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string) $competence['id_competence'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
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
