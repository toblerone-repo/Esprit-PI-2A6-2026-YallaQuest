<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/CommunauteC.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'signalements';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

(function () use ($csrfToken, $cspNonce) {
    $publicationStatuses = CommunauteC::STATUTS_PUBLICATION;
    $reportReasons = CommunauteC::MOTIFS;
    $reportStatuses = CommunauteC::STATUTS_SIGNALEMENT;
    $reportFilters = ['open' => 'À examiner', 'closed' => 'Historique', 'all' => 'Tous'] + $reportStatuses;
    $page = CommunauteC::texte($_GET, 'action', 'liste');
    $id = (int) filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $title = 'Signalements';
    $flash = CommunauteC::lireFlash();
    $pageError = '';
    try {
        $communaute = new CommunauteC();
        if ($page === 'liste') {
            $selectedStatus = CommunauteC::texte($_GET, 'statut', 'open');
            $search = CommunauteC::texte($_GET, 'recherche');
            $publicationId = (int) filter_var($_GET['publication'] ?? null, FILTER_VALIDATE_INT);
            $counts = $communaute->compterSignalements();
            $reports = $communaute->listerSignalements($selectedStatus, $search, $publicationId ?: null);
        } elseif ($page === 'voir' || $page === 'supprimer') {
            $report = $communaute->trouverSignalement($id);
            if ($report === null) {
                throw new OutOfBoundsException('Ce signalement est introuvable.');
            }
            $title = 'Signalement #' . $id;
            $isOpen = in_array($report['status'], ['pending', 'reviewing'], true);
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if ($page === 'supprimer') {
                    $communaute->supprimerSignalement($id);
                    CommunauteC::rediriger('signalements.php', 'Signalement supprimé.');
                }
                $communaute->modererSignalement($id, CommunauteC::texte($_POST, 'action'));
                CommunauteC::rediriger('signalements.php?action=voir&id=' . $id, 'Décision de modération enregistrée.');
            }
        } else {
            throw new OutOfBoundsException('Cette page est introuvable.');
        }
    } catch (OutOfBoundsException $e) {
        http_response_code(404);
        $pageError = $e->getMessage();
    } catch (DomainException $e) {
        $flash = ['type' => 'error', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        $pageError = 'Impossible d’accéder aux signalements pour le moment.';
    }
    $standalone = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)
        && realpath(get_included_files()[0] ?? '') === realpath(__FILE__);
?>
<?php if ($standalone) {
    $pageTitle   = $title . ' — YallaQuest';
    $currentPage = 'signalements';
    require_once __DIR__ . '/../partials/head.php';
} else { ?>
<link rel="stylesheet" href="../../css/communaute-base.css">
<link rel="stylesheet" href="../../css/communaute-admin.css">
<?php } ?>
<div class="yq-community yq-community-admin">
  <?php if ($flash) { ?>
    <p role="status" class="feedback <?= htmlspecialchars((string) ($flash['type'] == 'error' ? 'feedback-error' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
  <?php } ?>
  <?php if ($pageError != '') { ?>
    <section class="panel empty-state">
      <h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars($pageError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
      <a href="signalements.php" class="button">Revenir à la liste</a>
    </section>
  <?php } else { ?>
<?php if ($page == 'liste') { ?>
<div class="page-heading">
  <div><p class="eyebrow">Modération du camp</p><h1>Signalements<span>.</span></h1><p>Examiner les contenus signalés et consulter les décisions.</p></div>
</div>
<div class="stat-grid">
  <?php foreach ($reportStatuses as $key => $label) { ?>
    <article class="stat-card"><p><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><strong><?= htmlspecialchars((string) ((int) ($counts[$key])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
  <?php } ?>
</div>
<section class="panel">
  <nav class="tabs" aria-label="État des signalements">
    <?php foreach (['open' => 'À examiner', 'closed' => 'Historique', 'all' => 'Tous'] as $key => $label) { ?>
      <a href="signalements.php?statut=<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>&amp;recherche=<?= htmlspecialchars(urlencode($search), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php if ($publicationId > 0) { ?>&amp;publication=<?= htmlspecialchars((string) ($publicationId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>" <?php if ($selectedStatus == $key) { ?>aria-current="page"<?php } ?>><?= htmlspecialchars((string) ($label), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    <?php } ?>
  </nav>
  <form action="signalements.php" method="get" class="filter-form" novalidate>
    <input type="hidden" name="module" value="signalements">
    <?php if ($publicationId) { ?><input type="hidden" name="publication" value="<?= htmlspecialchars((string) ((int) $publicationId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php } ?>
    <div><label for="community-admin-search">Rechercher</label><input id="community-admin-search" type="search" name="recherche" value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Publication, auteur, précisions…"></div>
    <div><label for="community-admin-status">Statut</label><select id="community-admin-status" name="statut">
      <?php foreach ($reportFilters as $key => $label) { ?>
        <option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($selectedStatus == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
      <?php } ?>
    </select></div>
    <button type="submit" class="button">Filtrer</button><a href="signalements.php" class="text-link">Réinitialiser</a>
  </form>
  <div class="table-scroll">
    <table>
      <caption><?= htmlspecialchars((string) (count($reports)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> signalement<?php if (count($reports) > 1) { ?>s<?php } ?> affiché<?php if (count($reports) > 1) { ?>s<?php } ?></caption>
      <thead><tr><th scope="col">Publication</th><th scope="col">Motif</th><th scope="col">Statut</th><th scope="col">Reçu le</th><th scope="col">Action</th></tr></thead>
      <tbody>
        <?php foreach ($reports as $report) { ?>
          <tr>
            <td><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><small><?= htmlspecialchars($report['publication_author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></td>
            <td><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></td>
            <td><span class="badge status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></td>
            <td><?= htmlspecialchars((string) (date('d/m/Y', strtotime($report['created_at']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><a href="signalements.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if ($report['status'] == 'pending' || $report['status'] == 'reviewing') { ?>Examiner<?php } else { ?>Consulter<?php } ?> →</a></td>
          </tr>
        <?php } ?>
        <?php if (empty($reports)) { ?><tr><td colspan="5" class="empty-state">Aucun signalement à afficher.</td></tr><?php } ?>
      </tbody>
    </table>
  </div>
</section>

<?php } elseif ($page == 'voir') { ?>
<a href="signalements.php" class="back-link">← Signalements</a>
<div class="page-heading">
  <div><p class="eyebrow">Modération du camp</p><h1>Signalement #<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><span>.</span></h1><p>Reçu le <?= htmlspecialchars((string) (date('d/m/Y', strtotime($report['created_at']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div>
  <span class="badge status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span>
</div>
<div class="detail-grid">
  <div class="side-panels">
    <section class="panel">
      <h2>Motif du signalement</h2><p><strong><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></strong></p>
      <p class="story-text"><?php if (($report['details'] ?? '') !== '') { echo htmlspecialchars($report['details'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { ?>Aucune précision ajoutée.<?php } ?></p>
    </section>
    <article class="panel story-panel">
      <h2>Publication signalée</h2>
      <a href="publications.php?action=voir&amp;id=<?= (int) $report['publication_id'] ?>" class="text-link">Voir la publication →</a>
      <div class="complement">
        <p class="muted"><?= htmlspecialchars($report['publication_author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <h3><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
        <p class="story-text"><?= htmlspecialchars($report['publication_content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
      </div>
      <p class="muted">Statut de la publication : <?= htmlspecialchars($publicationStatuses[$report['publication_status']] ?? $report['publication_status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    </article>
  </div>
  <aside class="side-panels">
    <?php if ($isOpen) { ?>
      <section class="panel form-panel">
        <h2>Traiter le signalement</h2>
        <form id="community-moderation-form" action="signalements.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" method="post" class="form-panel" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
          <?php if ($report['status'] === 'pending') { ?>
            <button type="submit" name="action" value="review" class="button-secondary">Prendre en charge</button>
          <?php } ?>
          <button type="submit" name="action" value="keep" class="button">Conserver et classer</button>
          <button type="submit" name="action" value="hide" class="button-danger">Masquer la publication</button>
        </form>
      </section>
    <?php } else { ?>
      <section class="panel">
        <h2>Signalement clôturé</h2>
        <p><?= htmlspecialchars($reportStatuses[$report['status']] ?? $report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <a href="signalements.php?statut=closed" class="button-secondary">Consulter l’historique</a>
      </section>
    <?php } ?>
    <a href="signalements.php?action=supprimer&amp;id=<?= (int) $report['id'] ?>" class="button-danger">Supprimer le signalement</a>
    <section class="panel charter-panel"><h2>La charte en trois mots</h2><p>Bienveillance. Partage. Respect du rythme de chacun.</p></section>
  </aside>
</div>
<?php } elseif ($page === 'supprimer') { ?>
<section class="panel delete-panel">
  <h1>Supprimer le signalement #<?= (int) $report['id'] ?> ?</h1>
  <p>Le signalement concernant « <?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> » sera supprimé définitivement.</p>
  <form action="signalements.php?action=supprimer&amp;id=<?= (int) $report['id'] ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <div class="actions"><button type="submit" class="button-danger">Confirmer la suppression</button><a href="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" class="button-secondary">Annuler</a></div>
  </form>
</section>
<?php } ?>
  <?php } ?>
</div>
<?php if ($standalone) { ?>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
<?php } ?>
<?php })(); ?>
