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
            $botStats = $communaute->statistiquesBot();
        } elseif ($page === 'voir' || $page === 'supprimer') {
            $report = $communaute->trouverSignalement($id);
            if ($report === null) {
                throw new OutOfBoundsException('Ce signalement est introuvable.');
            }
            $title = 'Signalement #' . $id;
            $isOpen = in_array($report['status'], ['pending', 'reviewing'], true);
            $targetsComment = $report['comment_id'] !== null;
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
<link rel="stylesheet" href="../../css/guilde.css">
<link rel="stylesheet" href="../../css/communaute-admin.css">
<?php } ?>
<div class="app">
<main class="canvas yq-community-admin">
  <?php if ($flash) { ?>
    <p role="status" class="feedback <?= htmlspecialchars((string) ($flash['type'] == 'error' ? 'feedback-error' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
  <?php } ?>
  <?php if ($pageError != '') { ?>
    <section class="panel empty-state">
      <h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
      <p><?= htmlspecialchars($pageError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
      <a href="signalements.php" class="btn primary">Revenir à la liste</a>
    </section>
  <?php } else { ?>
<?php if ($page == 'liste') { ?>
<div class="title-row">
  <div><p class="kicker">Administration · modération</p><h1>Signalements</h1><p class="about">Examiner les contenus signalés et consulter les décisions.</p></div>
</div>
<?php if ($botStats !== null) { ?>
<p class="muted bot-summary">🤖 YallaBot a analysé <strong><?= (int) $botStats['analysees'] ?></strong> publication(s) : <?= (int) $botStats['signalements'] ?> signalée(s), <?= (int) $botStats['masquages'] ?> masquée(s) automatiquement<?php if ($botStats['derniere']) { ?> · dernière analyse le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($botStats['derniere'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>.</p>
<?php } ?>
<div class="kpis" aria-label="Chiffres clés">
  <?php foreach ($reportStatuses as $key => $label) { ?>
    <article class="kpi"><p class="kpi-label"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><p class="kpi-value"><?= htmlspecialchars((string) ((int) ($counts[$key])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
  <?php } ?>
</div>
<h2 class="section">Liste des signalements</h2>
<section class="sheet list-panel">
  <nav class="tabs" aria-label="État des signalements">
    <?php foreach (['open' => 'À examiner', 'closed' => 'Historique', 'all' => 'Tous'] as $key => $label) { ?>
      <a class="btn sm" href="signalements.php?statut=<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>&amp;recherche=<?= htmlspecialchars(urlencode($search), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php if ($publicationId > 0) { ?>&amp;publication=<?= htmlspecialchars((string) ($publicationId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>" <?php if ($selectedStatus == $key) { ?>aria-current="page"<?php } ?>><?= htmlspecialchars((string) ($label), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    <?php } ?>
  </nav>
  <form action="signalements.php" method="get" class="filter-form" novalidate>
    <input type="hidden" name="module" value="signalements">
    <?php if ($publicationId) { ?><input type="hidden" name="publication" value="<?= htmlspecialchars((string) ((int) $publicationId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php } ?>
    <div class="field"><label for="community-admin-search">Rechercher</label><input class="input" id="community-admin-search" type="search" name="recherche" value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Publication, auteur, précisions…"></div>
    <div class="field"><label for="community-admin-status">Statut</label><select class="input" id="community-admin-status" name="statut">
      <?php foreach ($reportFilters as $key => $label) { ?>
        <option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($selectedStatus == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
      <?php } ?>
    </select></div>
    <div class="actions filter-actions">
      <button type="submit" class="btn primary">Filtrer</button>
      <a href="signalements.php" class="btn">Réinitialiser</a>
    </div>
  </form>
  <div class="table-wrap">
    <table>
      <caption><?= htmlspecialchars((string) (count($reports)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> signalement<?php if (count($reports) > 1) { ?>s<?php } ?> affiché<?php if (count($reports) > 1) { ?>s<?php } ?></caption>
      <thead><tr><th scope="col">Contenu signalé</th><th scope="col">Motif</th><th scope="col">Statut</th><th scope="col">Reçu le</th><th scope="col">Action</th></tr></thead>
      <tbody>
        <?php foreach ($reports as $report) {
            $needsReview = in_array($report['status'], ['pending', 'reviewing'], true);
        ?>
          <tr>
            <td><strong class="table-title"><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
              <small><?php if ($report['comment_id'] !== null) { ?>Commentaire #<?= (int) $report['comment_id'] ?> · <?= htmlspecialchars($report['comment_author'] ?: 'Membre supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } else { ?>Publication · <?= htmlspecialchars($report['publication_author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?></small>
            </td>
            <td><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?><?php if (!empty($report['by_bot'])) { ?> <span class="pill bot-badge" title="Signalement automatique">🤖 YallaBot</span><?php } ?></td>
            <td><span class="pill status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></td>
            <td><?= htmlspecialchars((string) (date('d/m/Y', strtotime($report['created_at']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><a href="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" class="btn sm<?= $needsReview ? ' primary' : '' ?>"><?= $needsReview ? 'Examiner' : 'Consulter' ?></a></td>
          </tr>
        <?php } ?>
        <?php if (empty($reports)) { ?><tr><td colspan="5" class="empty-state">Aucun signalement à afficher.</td></tr><?php } ?>
      </tbody>
    </table>
  </div>
</section>

<?php } elseif ($page == 'voir') { ?>
<a href="signalements.php" class="btn sm back-link"><span aria-hidden="true">←</span> Signalements</a>
<div class="title-row">
  <div><p class="kicker">Administration · modération</p><h1>Signalement #<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1><p>Reçu le <?= htmlspecialchars((string) (date('d/m/Y', strtotime($report['created_at']))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div>
  <span class="pill status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span>
</div>
<div class="detail-grid">
  <div class="side-panels">
    <section class="panel">
      <h2>Motif du signalement</h2><p><strong><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></strong></p>
      <p class="muted">Signalé par <?php if (!empty($report['by_bot'])) { ?><span class="pill bot-badge">🤖 YallaBot</span> (analyse automatique : embeddinggemma + qwen3:4b)<?php } else { echo htmlspecialchars($report['reporter'] ?? 'membre supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></p>
      <p class="story-text"><?php if (($report['details'] ?? '') !== '') { echo htmlspecialchars($report['details'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { ?>Aucune précision ajoutée.<?php } ?></p>
    </section>
    <article class="panel story-panel">
      <h2><?= $targetsComment ? 'Commentaire signalé' : 'Publication signalée' ?></h2>
      <a href="publications.php?action=voir&amp;id=<?= (int) $report['publication_id'] ?><?= $targetsComment ? '#community-comment-' . (int) $report['comment_id'] : '' ?>" class="btn sm"><?= $targetsComment ? 'Voir le commentaire dans son fil' : 'Voir la publication' ?></a>
      <div class="complement">
        <?php if ($targetsComment) { ?>
          <p class="muted"><?= htmlspecialchars($report['comment_author'] ?: 'Membre supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          <h3>Dans « <?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> »</h3>
          <p class="story-text"><?= $report['comment_deleted_at'] !== null ? 'Commentaire supprimé par son auteur.' : htmlspecialchars($report['comment_content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          <?php if ($report['comment_hidden_at'] !== null) { ?><span class="pill status-hidden">Commentaire masqué</span><?php } ?>
        <?php } else { ?>
          <p class="muted"><?= htmlspecialchars($report['publication_author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          <h3><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
          <p class="story-text"><?= htmlspecialchars($report['publication_content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php } ?>
      </div>
      <p class="muted">Statut de la publication : <?= htmlspecialchars($publicationStatuses[$report['publication_status']] ?? $report['publication_status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    </article>
  </div>
  <aside class="side-panels">
    <?php if ($isOpen) { ?>
      <section class="panel form-panel moderation-panel">
        <h2>Traiter le signalement</h2>
        <form id="community-moderation-form" action="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" method="post" class="moderation-actions" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
          <?php if ($report['status'] === 'pending') { ?>
            <button type="submit" name="action" value="review" class="btn">Prendre en charge</button>
          <?php } ?>
          <button type="submit" name="action" value="keep" class="btn primary">Conserver et classer</button>
          <button type="submit" name="action" value="hide" class="btn danger"><?= $targetsComment ? 'Masquer le commentaire' : 'Masquer la publication' ?></button>
        </form>
      </section>
    <?php } else { ?>
      <section class="panel moderation-history">
        <h2>Signalement clôturé</h2>
        <p><?= htmlspecialchars($reportStatuses[$report['status']] ?? $report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <a href="signalements.php?statut=closed" class="btn">Consulter l’historique</a>
      </section>
    <?php } ?>
    <div class="actions"><a href="signalements.php?action=supprimer&amp;id=<?= (int) $report['id'] ?>" class="btn danger">Supprimer le signalement</a></div>
    <section class="panel charter-panel"><h2>La charte en trois mots</h2><p>Bienveillance. Partage. Respect du rythme de chacun.</p></section>
  </aside>
</div>
<?php } elseif ($page === 'supprimer') { ?>
<a href="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" class="btn sm back-link"><span aria-hidden="true">←</span> Retour au signalement</a>
<section class="panel delete-panel">
  <h1>Supprimer le signalement #<?= (int) $report['id'] ?> ?</h1>
  <p>Le signalement concernant <?= $targetsComment ? 'un commentaire de la publication' : 'la publication' ?> « <?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> » sera supprimé définitivement.</p>
  <form action="signalements.php?action=supprimer&amp;id=<?= (int) $report['id'] ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <div class="actions"><button type="submit" class="btn primary destructive">Confirmer la suppression</button><a href="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" class="btn">Annuler</a></div>
  </form>
</section>
<?php } ?>
  <?php } ?>
</main>
</div>
<?php if ($standalone) { ?>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
<?php } ?>
<?php })(); ?>
