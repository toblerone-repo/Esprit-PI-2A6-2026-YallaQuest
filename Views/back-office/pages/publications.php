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
      <a href="publications.php" class="button">Revenir à la liste</a>
    </section>
  <?php } else { ?>
<?php if ($page == 'liste') { ?>
<div class="page-heading">
  <div><p class="eyebrow">Les récits du camp</p><h1>Publications<span>.</span></h1><p>Consulter et gérer les publications de la communauté.</p></div>
  <a href="publications.php?action=ajouter" class="button">Nouvelle publication +</a>
</div>
<div class="stat-grid">
  <article class="stat-card"><p>Total</p><strong><?= htmlspecialchars((string) (array_sum($counts)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
  <?php foreach ($publicationStatuses as $key => $label) { ?>
    <article class="stat-card"><p><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><strong><?= htmlspecialchars((string) ((int) ($counts[$key])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
  <?php } ?>
</div>
<section class="panel">
  <form action="publications.php" method="get" class="filter-form" novalidate>
    <input type="hidden" name="module" value="publications">
    <div><label for="community-admin-search">Rechercher</label><input id="community-admin-search" type="search" name="recherche" placeholder="Titre, auteur, contenu…" value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></div>
    <div><label for="community-admin-status">Statut</label><select id="community-admin-status" name="statut">
      <option value="all">Tous les statuts</option>
      <?php foreach ($publicationStatuses as $key => $label) { ?><option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($selectedStatus == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <div><label for="community-filter-type">Type</label><select id="community-filter-type" name="type">
      <option value="all">Tous les types</option>
      <?php foreach ($publicationTypes as $type) { ?><option <?php if ($selectedType === $type) { ?>selected<?php } ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <button type="submit" class="button">Filtrer</button>
    <a href="publications.php" class="text-link">Réinitialiser</a>
  </form>
  <div class="table-scroll">
    <table>
      <caption><?= htmlspecialchars((string) (count($publications)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> publication<?php if (count($publications) > 1) { ?>s<?php } ?> affichée<?php if (count($publications) > 1) { ?>s<?php } ?></caption>
      <thead><tr><th scope="col">Publication</th><th scope="col">Auteur</th><th scope="col">Type</th><th scope="col">Statut</th><th scope="col">Signalements</th><th scope="col">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($publications as $publication) { ?>
          <tr>
            <td><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
            <td><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td><span class="badge status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></td>
            <td><?= htmlspecialchars((string) ((int) $publication['report_count']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
            <td class="table-actions"><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Consulter</a><a href="publications.php?action=modifier&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Modifier</a><a href="publications.php?action=supprimer&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="danger-link">Supprimer</a></td>
          </tr>
        <?php } ?>
        <?php if (empty($publications)) { ?><tr><td colspan="6" class="empty-state">Aucune publication à afficher.</td></tr><?php } ?>
      </tbody>
    </table>
  </div>
</section>

<?php } elseif ($page == 'voir') { ?>
<a href="publications.php" class="back-link">← Publications</a>
<div class="page-heading">
  <div><p class="eyebrow">Publication #<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><h1>Détail de la publication<span>.</span></h1></div>
  <div class="actions"><a href="publications.php?action=modifier&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="button">Modifier</a><a href="publications.php?action=supprimer&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="button-secondary">Supprimer</a></div>
</div>
<div class="detail-grid">
  <article class="panel story-panel">
    <div class="publication-meta"><div><strong><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></div><span class="badge status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></div>
    <p class="eyebrow"><?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <h2><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
    <p class="story-text"><?= htmlspecialchars($publication['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php if (($publication['sources'] ?? '') !== '') { ?><section class="complement"><h3>Sources</h3><p class="story-text"><?= htmlspecialchars($publication['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></section><?php } ?>
  </article>
  <aside class="side-panels">
    <section class="panel">
      <h2>Informations</h2>
      <dl class="metadata">
        <div><dt>Date de publication</dt><dd><?= htmlspecialchars(CommunauteC::formaterDatePublication($publication['created_at']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
        <div><dt>Signalements reçus</dt><dd><?= htmlspecialchars((string) (count($relatedReports)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
      </dl>
      <?php if ($publication['status'] === 'published') { ?><a href="../../front-office/pages/communaute.php#community-publication-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="button-secondary">Voir sur le site ↗</a><?php } ?>
    </section>
    <section class="panel">
      <h2>Signalements liés</h2>
      <?php foreach ($relatedReports as $report) { ?>
        <a href="signalements.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="report-link"><span class="badge status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span><p><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></p></a>
      <?php } ?>
      <?php if (empty($relatedReports)) { ?><p class="muted">Aucun signalement pour ce récit.</p><?php } ?>
    </section>
  </aside>
</div>

<?php } elseif ($page == 'ajouter' || $page == 'modifier') { ?>
<a href="publications.php" class="back-link">← Publications</a>
<div class="page-heading"><div><h1><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><span>.</span></h1></div></div>
<form id="community-admin-publication-form" action="publications.php?action=<?= htmlspecialchars((string) ($isEdit ? 'modifier' : 'ajouter'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php if ($isEdit) { ?>&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>" method="post" class="detail-grid" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <section class="panel form-panel" aria-label="Contenu de la publication">
    <div><label for="community-admin-title">Titre</label><input id="community-admin-title" name="title" value="<?= htmlspecialchars($data['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Le titre de l’histoire"></div>
    <div class="form-columns">
      <div><label for="community-admin-author">Auteur</label><select id="community-admin-author" name="author_id">
        <?php foreach ($auteurs as $authorId => $author) { ?>
          <option value="<?= (int) $authorId ?>" <?php if ((string) $data['author_id'] === (string) $authorId) { ?>selected<?php } ?>><?= htmlspecialchars($author, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php } ?>
      </select></div>
      <div><label for="community-admin-type">Type de publication</label><select id="community-admin-type" name="type">
        <?php foreach ($publicationTypes as $type) { ?><option <?php if ($data['type'] == $type) { ?>selected<?php } ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
      </select></div>
    </div>
    <div><label for="community-admin-content">Message</label><textarea id="community-admin-content" name="content" rows="9" placeholder="Raconter une petite victoire, partager un conseil…"><?= htmlspecialchars($data['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea></div>
    <div><label for="community-admin-sources">Sources (facultatif)</label><textarea id="community-admin-sources" name="sources" rows="3"><?= htmlspecialchars($data['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea></div>
  </section>
  <aside class="panel form-panel" aria-label="Options de publication">
    <h2>Visibilité</h2>
    <div><label for="community-admin-status">Statut</label><select id="community-admin-status" name="status">
      <?php foreach ($publicationStatuses as $key => $label) { ?><option value="<?= htmlspecialchars((string) ($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($data['status'] == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php } ?>
    </select></div>
    <p class="muted">Publiée : visible dans la communauté.<br>Brouillon : conservée dans l’administration.<br>Masquée : retirée du fil.</p>
    <button type="submit" class="button"><?= htmlspecialchars($submitLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
    <a href="publications.php" class="button-secondary">Annuler</a>
  </aside>
</form>

<?php } elseif ($page == 'supprimer') { ?>
<a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="back-link">← Retour à la publication</a>
<section class="panel delete-panel">
  <h1>Supprimer cette publication ?</h1>
  <p>La suppression de cette publication est définitive et efface aussi ses signalements (<?= (int) $publication['report_count'] ?> au total).</p>
  <div class="complement"><strong><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><p class="muted"><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div>
  <form action="publications.php?action=supprimer&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <div class="actions"><button type="submit" class="button-danger">Confirmer la suppression</button><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="button-secondary">Annuler</a></div>
  </form>
  <p class="muted">Pour retirer temporairement le récit, choisir le statut « Masquée » dans le formulaire de modification.</p>
</section>

<?php } elseif ($page == 'tableau-de-bord') { ?>
<div class="page-heading"><div><p class="eyebrow">Vue d’ensemble du camp</p><h1>Tableau de bord<span>.</span></h1><p>Les publications et signalements de la communauté.</p></div><a href="publications.php?action=ajouter" class="button">Nouvelle publication +</a></div>
<div class="stat-grid">
  <article class="stat-card"><p>Publications</p><strong><?= (int) array_sum($counts) ?></strong></article>
  <article class="stat-card"><p>Publiées</p><strong><?= htmlspecialchars((string) ((int) ($counts['published'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
  <article class="stat-card"><p>Brouillons</p><strong><?= htmlspecialchars((string) ((int) ($counts['draft'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
  <article class="stat-card"><p>Signalements ouverts</p><strong><?= htmlspecialchars((string) ($reportCounts['pending'] + $reportCounts['reviewing']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></article>
</div>
<div class="dashboard-grid">
  <section class="panel">
    <div class="panel-heading"><h2>Dernières publications</h2><a href="publications.php">Tout consulter →</a></div>
    <?php foreach ($recentPublications as $publication) { ?><a href="publications.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="recent-item"><div><strong><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><small><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></div><span class="badge status-<?= htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($publicationStatuses[$publication['status']])) { echo htmlspecialchars($publicationStatuses[$publication['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($publication['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></a><?php } ?>
    <?php if (empty($recentPublications)) { ?><p class="empty-state">Aucune publication pour le moment.</p><?php } ?>
  </section>
  <section class="panel">
    <div class="panel-heading"><h2>Signalements à examiner</h2><a href="signalements.php">Tout consulter →</a></div>
    <?php foreach ($recentReports as $report) { ?><a href="signalements.php?action=voir&amp;id=<?= htmlspecialchars((string) ((int) $report['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="recent-item"><div><strong><?= htmlspecialchars($report['publication_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><small><?php if (isset($reportReasons[$report['reason']])) { echo htmlspecialchars($reportReasons[$report['reason']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></small></div><span class="badge status-<?= htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?php if (isset($reportStatuses[$report['status']])) { echo htmlspecialchars($reportStatuses[$report['status']], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } else { echo htmlspecialchars($report['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></span></a><?php } ?>
    <?php if (empty($recentReports)) { ?><p class="empty-state">Aucun signalement à traiter.</p><?php } ?>
  </section>
</div>
<section class="panel">
  <h2>Publications visibles par type</h2>
  <div class="category-grid"><?php foreach ($typeCounts as $type => $count) { ?><div><p><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><strong><?= htmlspecialchars((string) ((int) ($count)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></div><?php } ?></div>
</section>
<?php } ?>
  <?php } ?>
</div>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/communaute-validation.js" defer></script>
<?php if ($standalone) { ?>
<?php include_once __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
<?php } ?>
<?php })(); ?>
