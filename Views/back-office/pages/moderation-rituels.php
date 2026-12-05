<?php
// Darine : file de modération des photos de rituels. Houssem : protection CSRF/XSS.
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

/* [DARINE · MODÉRATION] Photos au score intermédiaire (40 à 69) : COCO-SSD n'a pas su trancher.
   L'admin voit la photo, le score, les objets détectés et les critères, puis valide ou rejette.
   Décision : deciderRituel.php (POST) · Photo : photoRituel.php?id=... (admin uniquement). */

require_once __DIR__ . '/../../../Controllers/rituelC.php';
$rituelC = new RituelC();
$enAttente = $rituelC->listTentativesEnAttente();
$decisions = $rituelC->listDernieresDecisions(10);
$objets = RituelC::objets();

$message = $_SESSION['flash_moderation'] ?? null;
unset($_SESSION['flash_moderation']);

$e = fn($texte) => htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$libelle = fn($cle) => $objets[$cle] ?? $cle;
$membre = fn(array $l) => trim($l['prenom'] . ' ' . $l['nom']) . (!empty($l['pseudo']) ? ' (@' . $l['pseudo'] . ')' : '');

$title = 'Modération des rituels | YallaQuest Admin';
require_once __DIR__ . '/../partials/head.php';
?>

<div class="competences-admin">

  <div class="competences-admin-entete">
    <div>
      <p class="competences-admin-sur-titre">Compétences et XP</p>
      <h1>Modération des rituels</h1>
    </div>
    <a class="competences-admin-bouton" href="rituels.php">Gérer les rituels</a>
  </div>

  <?php if ($message): ?>
    <p class="competences-admin-message competences-admin-message-<?= $message['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status">
      <?= $e($message['texte']) ?>
    </p>
  <?php endif; ?>

  <section class="competences-admin-bloc">
    <div class="competences-admin-bloc-titre">
      <h2>Photos à vérifier <span class="moderation-compte"><?= count($enAttente) ?></span></h2>
      <p class="competences-admin-info">
        Score entre <?= RituelC::SEUIL_ECHEC ?> et <?= RituelC::SEUIL_REUSSITE - 1 ?> : la détection n'a pas su trancher · les plus anciennes d'abord
      </p>
    </div>

    <?php if (empty($enAttente)): ?>
      <p class="competences-admin-vide">Aucune photo en attente. 🎉</p>
    <?php else: ?>
    <div class="moderation-grille">
      <?php foreach ($enAttente as $t) {
          $c = $t['criteres'] ?? [];
          $detectes = $t['objets_detectes'];
      ?>
      <article class="moderation-carte">
        <a href="photoRituel.php?id=<?= (int) $t['id_tentative'] ?>" target="_blank" rel="noopener" title="Ouvrir la photo en grand">
          <img class="moderation-photo" src="photoRituel.php?id=<?= (int) $t['id_tentative'] ?>" alt="Photo envoyée par <?= $e($membre($t)) ?>" loading="lazy">
        </a>
        <div class="moderation-contenu">
          <div class="moderation-ligne">
            <strong><?= $e($membre($t)) ?></strong>
            <span class="moderation-score"><?= (int) $t['score'] ?>/100</span>
          </div>
          <p class="competences-admin-info">
            <span class="competences-admin-totem"><?= $e($t['nom_totem']) ?></span> · <?= $e($t['nom_competence'] ?? '') ?>
            · <?= $e(date('d/m/Y H:i', strtotime($t['date_tentative']))) ?>
          </p>
          <p class="moderation-consigne">« <?= $e($t['consigne']) ?> »</p>

          <p class="moderation-titre">Objets demandés (au moins <?= (int) ($c['min'] ?? 1) ?>)</p>
          <ul class="moderation-objets">
            <?php foreach ($c['requis'] ?? [] as $o) { $vu = in_array($o, $detectes, true); ?>
              <li class="<?= $vu ? 'moderation-ok' : '' ?>"><?= $vu ? '✅' : '⬜' ?> <?= $e($libelle($o)) ?></li>
            <?php } ?>
            <?php foreach ($c['interdits'] ?? [] as $o) { $vu = in_array($o, $detectes, true); ?>
              <li class="<?= $vu ? 'moderation-interdit' : '' ?>"><?= $vu ? '⛔' : '🚫' ?> <?= $e($libelle($o)) ?></li>
            <?php } ?>
          </ul>
          <p class="competences-admin-info">
            Détecté sur la photo : <?= $detectes ? $e(implode(', ', array_map($libelle, $detectes))) : 'aucun objet de la liste' ?>
          </p>

          <form action="deciderRituel.php" method="POST" class="moderation-formulaire">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $t['id_tentative'] ?>">
            <label for="motif-<?= (int) $t['id_tentative'] ?>">Motif (obligatoire pour un refus, visible par le membre)</label>
            <textarea id="motif-<?= (int) $t['id_tentative'] ?>" name="motif" rows="2" maxlength="<?= RituelC::MOTIF_MAX ?>" placeholder="Ex : on ne voit pas de légumes dans l'assiette."></textarea>
            <?php if ($message && $message['type'] === 'erreur' && ($message['id'] ?? null) === (int) $t['id_tentative']): ?>
              <p class="message-erreur"><?= $e($message['texte']) ?></p>
            <?php endif; ?>
            <div class="competences-admin-actions">
              <button type="submit" name="decision" value="validee" class="competences-admin-bouton competences-admin-bouton-petit competences-admin-bouton-principal">✓ Valider</button>
              <button type="submit" name="decision" value="rejetee" class="competences-admin-bouton competences-admin-bouton-petit competences-admin-bouton-supprimer">✗ Rejeter</button>
            </div>
          </form>
        </div>
      </article>
      <?php } ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="competences-admin-bloc">
    <div class="competences-admin-bloc-titre">
      <h2>Dernières décisions</h2>
      <p class="competences-admin-info">Les photos sont effacées une fois la décision prise</p>
    </div>
    <?php if (empty($decisions)): ?>
      <p class="competences-admin-vide">Aucune décision pour l'instant.</p>
    <?php else: ?>
    <div class="competences-admin-tableau">
      <table>
        <tr>
          <th>Date</th>
          <th>Membre</th>
          <th>Totem</th>
          <th>Score</th>
          <th>Décision</th>
          <th>Motif</th>
        </tr>
        <?php foreach ($decisions as $d) { ?>
          <tr>
            <td><?= $e(date('d/m/Y H:i', strtotime($d['date_tentative']))) ?></td>
            <td><?= $e($membre($d)) ?></td>
            <td class="competences-admin-totem"><?= $e($d['nom_totem']) ?></td>
            <td><?= (int) $d['score'] ?>/100</td>
            <td><span class="rituel-badge <?= $d['statut'] === 'validee' ? 'rituel-badge-valide' : 'rituel-badge-rejete' ?>"><?= $d['statut'] === 'validee' ? 'Validée' : 'Rejetée' ?></span></td>
            <td class="competences-admin-description"><?= $e($d['commentaire_admin'] ?? '') ?></td>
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
