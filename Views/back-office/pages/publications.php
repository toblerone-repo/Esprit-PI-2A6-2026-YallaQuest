<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/CommunauteC.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'publications';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}
AuthController::requireRole('admin');

(function () use ($csrfToken, $cspNonce) {
    $publicationTypes = CommunauteC::TYPES;
    $publicationStatuses = CommunauteC::STATUTS_PUBLICATION;
    $reportReasons = CommunauteC::MOTIFS;
    $reportStatuses = CommunauteC::STATUTS_SIGNALEMENT;
    $page = CommunauteC::texte($_GET, 'action', 'liste');
    $id = (int) filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $titles = ['liste' => 'Publications', 'voir' => 'Détail de la publication', 'ajouter' => 'Nouvelle publication',
        'modifier' => 'Modifier la publication', 'supprimer' => 'Supprimer la publication', 'tableau-de-bord' => 'Tableau de bord'];
    $title = $titles[$page] ?? 'Publications';
    $isEdit = $page === 'modifier';
    $submitLabel = $isEdit ? 'Enregistrer les modifications' : 'Créer la publication';
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $flash = CommunauteC::lireFlash();
    $pageError = '';
    try {
        $communaute = new CommunauteC();
        if (!isset($titles[$page])) {
            throw new OutOfBoundsException('Cette page est introuvable.');
        }
        if (in_array($page, ['voir', 'modifier', 'supprimer'], true)) {
            $publication = $communaute->trouverPublication($id);
            if ($publication === null) {
                throw new OutOfBoundsException('Cette publication est introuvable.');
            }
        }

        if ($page === 'ajouter' || $isEdit) {
            $auteurs = $communaute->listerAuteurs();
            $data = [
                'title' => $publication['title'] ?? '', 'content' => $publication['content'] ?? '',
                'sources' => $publication['sources'] ?? '', 'type' => $publication['type'] ?? $publicationTypes[0],
                'author_id' => $publication['author_id'] ?? $_SESSION['user_id'],
                'status' => $publication['status'] ?? 'draft',
            ];
            if ($isPost) {
                foreach (array_keys($data) as $key) {
                    $data[$key] = CommunauteC::texte($_POST, $key);
                }
                if (!isset($auteurs[$data['author_id']])) {
                    throw new DomainException('Choisis un auteur dans la liste des utilisateurs.');
                }
                $modele = CommunauteC::preparerPublication($data, (int) $data['author_id'], $data['status']);
                if ($isEdit) {
                    $modele->setIdPublication($id);
                    $communaute->modifierPublication($modele);
                } else {
                    $id = $communaute->ajouterPublication($modele);
                }
                CommunauteC::rediriger('publications.php?action=voir&id=' . $id, $isEdit ? 'Publication modifiée.' : 'Publication créée.');
            }
        } elseif ($page === 'supprimer' && $isPost) {
            $communaute->supprimerPublication($id);
            CommunauteC::rediriger('publications.php', 'Publication supprimée.');
        } elseif ($page === 'voir') {
            $relatedReports = $communaute->listerSignalements(publication: $id);
            $commentThread = $communaute->listerCommentaires([$id], inclureModeration: true)[$id] ?? [];
        } elseif ($page === 'liste') {
            $search = CommunauteC::texte($_GET, 'recherche');
            $selectedStatus = CommunauteC::texte($_GET, 'statut', 'all');
            $selectedType = CommunauteC::texte($_GET, 'type', 'all');
            $counts = $communaute->compterPublications();
            $publications = $communaute->listerPublications($selectedStatus, $selectedType, $search);
        } elseif ($page === 'tableau-de-bord') {
            $counts = $communaute->compterPublications();
            $reportCounts = $communaute->compterSignalements();
            $typeCounts = $communaute->compterPublicationsParType();
            $recentPublications = $communaute->listerPublications(limite: 5);
            $recentReports = $communaute->listerSignalements('open', limite: 4);
        }
    } catch (OutOfBoundsException $e) {
        http_response_code(404);
        $pageError = $e->getMessage();
    } catch (DomainException $e) {
        $flash = ['type' => 'error', 'message' => $e->getMessage()];
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        $pageError = 'Impossible d’accéder aux publications pour le moment.';
    }
    $standalone = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)
        && realpath(get_included_files()[0] ?? '') === realpath(__FILE__);
?>
<?php if ($standalone) {
    $pageTitle   = $title . ' — YallaQuest';
    $currentPage = 'publications';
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
      <a href="publications.php" class="btn primary">Revenir à la liste</a>
    </section>
  <?php } else { ?>
<?php if ($page == 'liste') { ?>
<div class="title-row">
  <div><p class="kicker">Administration · communauté</p><h1>Publications</h1><p class="about">Consulter et gérer les publications de la communauté.</p></div>
  <div class="actions"><a href="publications.php?action=ajouter" class="btn primary">Nouvelle publication +</a></div>
</div>
<div class="kpis" aria-label="Chiffres clés">
  <article class="kpi"><p class="kpi-label">Total</p><p class="kpi-value"><?= htmlspecialchars((string) (array_sum($counts)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
  <?php foreach ($publicationStatuses as $key => $label) { ?>
    <article class="kpi"><p class="kpi-label"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><p class="kpi-value"><?= htmlspecialchars((string) ((int) ($counts[$key])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
  <?php } ?>
</div>
<h2 class="section">Toutes les publications</h2>
<section class="sheet list-panel">
  <form action="publications.php" method="get" class="filter-form" novalidate>
    <input type="hidden" name="module" value="publications">
    <div class="field"><label for="community-admin-search">Rechercher</label><input class="input" id="community-admin-search" type="search" name="recherche" placeholder="Titre, auteur, contenu…" value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
    <div class="field"><label for="community-admin-status">Statut</label><select class="input" id="community-admin-status" name="statut">
      <option value="all">Tous les statuts</option>
      <?php foreach ($publicationStatuses as $key => $label) { ?><option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($selectedStatus == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <div class="field"><label for="community-filter-type">Type</label><select class="input" id="community-filter-type" name="type">
      <option value="all">Tous les types</option>
      <?php foreach ($publicationTypes as $type) { ?><option <?php if ($selectedType === $type) { ?>selected<?php } ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <div class="actions filter-actions">
      <button type="submit" class="btn primary">Filtrer</button>
      <a href="publications.php" class="btn">Réinitialiser</a>
    </div>
  </form>
  <div class="table-wrap">
    <table class="publications-table">
      <caption><?= htmlspecialchars((string) (count($publications)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> publication<?php if (count($publications) > 1) { ?>s<?php } ?> affichée<?php if (count($publications) > 1) { ?>s<?php } ?></caption>
      <thead><tr><th scope="col">Publication</th><th scope="col">Auteur</th><th scope="col">Type</th><th scope="col">Statut</th><th class="n" scope="col">J’aime</th><th class="n" scope="col">Commentaires</th><th class="n" scope="col">Signalements</th><th class="n" scope="col">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($publications as $publication) { $publicationId = (int) $publication['id']; ?>
          <tr>
            <td class="table-title"><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><span class="pill status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></td>
            <td class="n"><?= (int) $publication['like_count'] ?></td>
            <td class="n"><?= (int) $publication['comment_count'] ?></td>
            <td class="n"><?= (int) $publication['report_count'] ?></td>
            <td>
              <div class="row-actions table-actions">
                <a href="publications.php?action=voir&amp;id=<?= $publicationId ?>" class="btn primary sm">Consulter</a>
                <a href="publications.php?action=modifier&amp;id=<?= $publicationId ?>" class="btn sm">Modifier</a>
                <a href="publications.php?action=supprimer&amp;id=<?= $publicationId ?>" class="btn danger sm">Supprimer</a>
              </div>
            </td>
          </tr>
        <?php } ?>
        <?php if (empty($publications)) { ?><tr><td colspan="8" class="empty-state">Aucune publication à afficher.</td></tr><?php } ?>
      </tbody>
    </table>
  </div>
</section>

<?php } elseif ($page == 'voir') { ?>
<a href="publications.php" class="btn sm back-link"><span aria-hidden="true">←</span> Publications</a>
<div class="title-row">
  <div><p class="kicker">Publication #<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><h1>Détail de la publication</h1></div>
  <div class="actions"><a href="publications.php?action=modifier&amp;id=<?= (int) $publication['id'] ?>" class="btn primary">Modifier</a><a href="publications.php?action=supprimer&amp;id=<?= (int) $publication['id'] ?>" class="btn danger">Supprimer</a></div>
</div>
<div class="detail-grid">
  <article class="panel story-panel">
    <div class="publication-meta"><div><strong><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></div><span class="pill status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></div>
    <p class="kicker"><?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <h2><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
    <p class="story-text"><?= htmlspecialchars($publication['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php if (($publication['sources'] ?? '') !== '') { ?><section class="complement"><h3>Sources</h3><p class="story-text"><?= htmlspecialchars($publication['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></section><?php } ?>
    <section class="complement" aria-labelledby="publication-comments-title">
      <h3 id="publication-comments-title">Commentaires</h3>
      <?php if (!$commentThread) { ?><p class="muted">Aucun commentaire.</p><?php } ?>
      <?php foreach ($commentThread[0] ?? [] as $rootComment) { ?>
        <?php foreach ([$rootComment, ...($commentThread[$rootComment['id']] ?? [])] as $comment) { ?>
          <article id="community-comment-<?= (int) $comment['id'] ?>" class="admin-comment <?= $comment['parent_id'] === null ? '' : 'admin-comment-reply' ?>">
            <p><strong><?= htmlspecialchars($comment['author'] ?: 'Membre supprimé', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
              <small class="muted"><?= htmlspecialchars(CommunauteC::formaterDatePublication($comment['created_at']), ENT_QUOTES, 'UTF-8') ?></small>
            </p>
            <?php if ($comment['deleted_at'] !== null) { ?>
              <p class="muted">Commentaire supprimé par son auteur.</p>
            <?php } else { ?>
              <?php if ($comment['hidden_at'] !== null) { ?><span class="pill status-hidden">Masqué</span><?php } ?>
              <p class="story-text"><?= htmlspecialchars($comment['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php } ?>
          </article>
        <?php } ?>
      <?php } ?>
    </section>
  </article>
  <aside class="side-panels">
    <section class="panel">
      <h2>Informations</h2>
      <dl class="metadata">
        <div><dt>Date de publication</dt><dd><?= htmlspecialchars(CommunauteC::formaterDatePublication($publication['created_at']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
        <div><dt>Mentions J’aime</dt><dd><?= (int) $publication['like_count'] ?></dd></div>
        <div><dt>Commentaires visibles</dt><dd><?= (int) $publication['comment_count'] ?></dd></div>
        <div><dt>Signalements reçus</dt><dd><?= htmlspecialchars((string) (count($relatedReports)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
      </dl>
      <?php if ($publication['status'] === 'published') { ?><a href="../../front-office/pages/communaute.php#community-publication-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn">Voir sur le site ↗</a><?php } ?>
    </section>
    <section class="panel">
      <h2>Signalements liés</h2>
      <?php foreach ($relatedReports as $report) { ?>
        <div class="report-item">
          <span class="pill status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($reportStatuses[$report['status']] ?? $report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
          <p>
            <?php if ($report['comment_id'] !== null) { ?>Commentaire #<?= (int) $report['comment_id'] ?> · <?php } ?>
            <?= htmlspecialchars($reportReasons[$report['reason']] ?? $report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
          </p>
          <a href="signalements.php?action=voir&amp;id=<?= (int) $report['id'] ?>" class="btn sm">Voir le signalement</a>
        </div>
      <?php } ?>
      <?php if (empty($relatedReports)) { ?><p class="muted">Aucun signalement pour ce récit.</p><?php } ?>
    </section>
  </aside>
</div>

<?php } elseif ($page == 'ajouter' || $page == 'modifier') { ?>
<a href="publications.php" class="btn sm back-link"><span aria-hidden="true">←</span> Publications</a>
<div class="title-row"><div><h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1></div></div>
<form id="community-admin-publication-form" action="publications.php?action=<?= htmlspecialchars((string) ($isEdit ? 'modifier' : 'ajouter'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php if ($isEdit) { ?>&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>" method="post" class="detail-grid" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <section class="panel form-panel" aria-label="Contenu de la publication">
    <div class="field"><label for="community-admin-title">Titre</label><input class="input" id="community-admin-title" name="title" value="<?= htmlspecialchars($data['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Le titre de l’histoire"></div>
    <div class="form-columns">
      <div class="field"><label for="community-admin-author">Auteur</label><select class="input" id="community-admin-author" name="author_id">
        <?php foreach ($auteurs as $authorId => $author) { ?>
          <option value="<?= (int) $authorId ?>" <?php if ((string) $data['author_id'] === (string) $authorId) { ?>selected<?php } ?>><?= htmlspecialchars($author, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php } ?>
      </select></div>
      <div class="field"><label for="community-admin-type">Type de publication</label><select class="input" id="community-admin-type" name="type">
        <?php foreach ($publicationTypes as $type) { ?><option <?php if ($data['type'] == $type) { ?>selected<?php } ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
      </select></div>
    </div>
    <div class="field"><label for="community-admin-content">Message</label><textarea class="input" id="community-admin-content" name="content" rows="9" placeholder="Raconter une petite victoire, partager un conseil…"><?= htmlspecialchars($data['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea></div>
    <div class="field"><label for="community-admin-sources">Sources (facultatif)</label><textarea class="input" id="community-admin-sources" name="sources" rows="3"><?= htmlspecialchars($data['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea></div>
  </section>
  <aside class="panel form-panel" aria-label="Options de publication">
    <h2>Visibilité</h2>
    <div class="field"><label for="community-admin-status">Statut</label><select class="input" id="community-admin-status" name="status">
      <?php foreach ($publicationStatuses as $key => $label) { ?><option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($data['status'] == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <p class="muted">Publiée : visible dans la communauté.<br>Brouillon : conservée dans l’administration.<br>Masquée : retirée du fil.</p>
    <button type="submit" class="btn primary"><?= htmlspecialchars($submitLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
    <a href="publications.php" class="btn">Annuler</a>
  </aside>
</form>

<?php } elseif ($page == 'supprimer') { ?>
<a href="publications.php?action=voir&amp;id=<?= (int) $publication['id'] ?>" class="btn sm back-link"><span aria-hidden="true">←</span> Retour à la publication</a>
<section class="panel delete-panel">
  <h1>Supprimer cette publication ?</h1>
  <p>La suppression de cette publication est définitive et efface aussi ses signalements (<?= (int) $publication['report_count'] ?> au total).</p>
  <div class="complement"><strong><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><p class="muted"><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div>
  <form action="publications.php?action=supprimer&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <div class="actions"><button type="submit" class="btn primary destructive">Confirmer la suppression</button><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn">Annuler</a></div>
  </form>
  <p class="muted">Pour retirer temporairement le récit, choisir le statut « Masquée » dans le formulaire de modification.</p>
</section>

<?php } elseif ($page == 'tableau-de-bord') { ?>
<div class="title-row"><div><p class="kicker">Administration · communauté</p><h1>Tableau de bord</h1><p class="about">Les publications et signalements de la communauté.</p></div><div class="actions"><a href="publications.php?action=ajouter" class="btn primary">Nouvelle publication +</a></div></div>
<div class="kpis" aria-label="Chiffres clés">
  <article class="kpi"><p class="kpi-label">Publications</p><p class="kpi-value"><?= (int) array_sum($counts) ?></p></article>
  <article class="kpi"><p class="kpi-label">Publiées</p><p class="kpi-value"><?= htmlspecialchars((string) ((int) ($counts['published'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
  <article class="kpi"><p class="kpi-label">Brouillons</p><p class="kpi-value"><?= htmlspecialchars((string) ((int) ($counts['draft'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
  <article class="kpi"><p class="kpi-label">Signalements ouverts</p><p class="kpi-value"><?= htmlspecialchars((string) ($reportCounts['pending'] + $reportCounts['reviewing']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></article>
</div>
<div class="dashboard-grid">
  <section class="panel">
    <div class="panel-heading"><h2>Dernières publications</h2><a href="publications.php" class="btn sm">Toutes les publications</a></div>
    <?php foreach ($recentPublications as $publication) { ?><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="recent-item"><div><strong><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><small><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></div><span class="pill status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></a><?php } ?>
    <?php if (empty($recentPublications)) { ?><p class="empty-state">Aucune publication pour le moment.</p><?php } ?>
  </section>
  <section class="panel">
    <div class="panel-heading"><h2>Signalements à examiner</h2><a href="signalements.php" class="btn sm">Tous les signalements</a></div>
    <?php foreach ($recentReports as $report) { ?><a href="signalements.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="recent-item"><div><strong><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><small><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></small></div><span class="pill status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></a><?php } ?>
    <?php if (empty($recentReports)) { ?><p class="empty-state">Aucun signalement à traiter.</p><?php } ?>
  </section>
</div>
<section class="panel">
  <h2>Publications visibles par type</h2>
  <div class="category-grid"><?php foreach ($typeCounts as $type => $count) { ?><div><p><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><p class="kpi-value"><?= (int) $count ?></p></div><?php } ?></div>
</section>
<?php } ?>
  <?php } ?>
</main>
</div>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/communaute-validation.js" defer></script>
<?php if ($standalone) { ?>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
<?php } ?>
<?php })(); ?>
