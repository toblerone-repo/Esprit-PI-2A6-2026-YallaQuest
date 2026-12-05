<?php
require_once __DIR__ . '/../../../Controllers/AuthController.php';
require_once __DIR__ . '/../../../Controllers/CommunauteC.php';
$csrfToken = AuthController::getCsrfToken();
$cspNonce = $cspNonce ?? bin2hex(random_bytes(16));
$currentPage = 'communaute';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && !AuthController::verifyCsrfToken($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    exit('Jeton de sécurité invalide. Rechargez la page.');
}

(function () use ($csrfToken, $cspNonce) {
    $pageTitle = 'Communauté — YallaQuest';
    $publicationTypes = CommunauteC::TYPES;
    $reportReasons = CommunauteC::MOTIFS;
    $typeFilters = ['all' => 'Tout le camp'] + array_combine($publicationTypes, $publicationTypes);
    $selectedType = CommunauteC::texte($_GET, 'type', 'all');
    $search = CommunauteC::texte($_GET, 'recherche');
    $action = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? CommunauteC::texte($_POST, 'action') : '';
    if ($action === 'publish' || $action === 'report') {
        AuthController::requireAuth();
    }

    $flash = CommunauteC::lireFlash();
    $publicationError = '';
    $unavailable = false;
    $filteredPublications = [];
    $preview = null;
    $reportFormId = 0;
    $reportFormReason = '';
    $reportFormDetails = '';
    $formValues = ['type' => $publicationTypes[0], 'title' => '', 'content' => '', 'sources' => ''];
    try {
        $communaute = new CommunauteC();
        $filteredPublications = $communaute->listerPublications('published', $selectedType, $search);
        if ($action === 'preview' || $action === 'publish') {
            foreach (array_keys($formValues) as $key) {
                $formValues[$key] = CommunauteC::texte($_POST, $key);
            }
            if ($action === 'preview') {
                CommunauteC::validerContenuPublication($formValues);
                $preview = $formValues + ['id' => 'preview', 'author' => 'Toi', 'created_at' => $communaute->dateSysteme()];
            } else {
                $publication = CommunauteC::preparerPublication($formValues, (int) $_SESSION['user_id'], 'published');
                $id = $communaute->ajouterPublication($publication);
                CommunauteC::rediriger('communaute.php#community-publication-' . $id, 'Ta publication est en ligne.');
            }
        } elseif ($action === 'report') {
            $reportFormId = (int) filter_var($_POST['publication_id'] ?? null, FILTER_VALIDATE_INT);
            $reportFormReason = CommunauteC::texte($_POST, 'reason');
            $reportFormDetails = CommunauteC::texte($_POST, 'details');
            $signalement = new Signalement();
            $signalement->setIdPublication($reportFormId);
            $signalement->setIdUtilisateur((int) $_SESSION['user_id']);
            $signalement->setMotif($reportFormReason);
            $signalement->setCommentaire($reportFormDetails === '' ? null : $reportFormDetails);
            $signalement->setDateSignalement(date('Y-m-d'));
            $signalement->setStatut('pending');
            $communaute->ajouterSignalement($signalement);
            CommunauteC::rediriger('communaute.php#community-discussions', 'Ton signalement a été transmis à la modération.');
        }
    } catch (DomainException $e) {
        if ($action === 'preview' || $action === 'publish') {
            $publicationError = $e->getMessage();
        } else {
            $flash = ['type' => 'error', 'message' => $e->getMessage()];
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(503);
        $unavailable = true;
    }
    $publicationCount = count($filteredPublications);
    $displayPublications = $filteredPublications;
    if ($preview !== null) {
        array_unshift($displayPublications, $preview);
    }
    $standalone = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)
        && realpath(get_included_files()[0] ?? '') === realpath(__FILE__);
?>
<?php if ($standalone) { ?>
<!doctype html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <?php
    $currentPage = 'communaute';
    require_once __DIR__ . '/../includes/head.php';
  ?>
</head>
<body class="yq-community-page">
<?php } else { ?>
<link rel="stylesheet" href="../../css/communaute-base.css">
<link rel="stylesheet" href="../../css/communaute.css">
<?php } ?>
<div class="yq-community yq-community-front">
  <?php include_once __DIR__ . '/../includes/navbar.php'; ?>
  <?php if ($unavailable) { ?>
  <main class="page-shell page-section">
    <h1 class="section-title">La communauté est momentanément indisponible.</h1>
    <p>Les publications n’ont pas pu être chargées. Réessaie dans quelques instants.</p>
    <a href="communaute.php" class="primary-button">Réessayer</a>
  </main>
  <?php } else { ?>
  <main class="page-shell">
    <section class="community-intro">
      <div class="hero-heading">

        <h1 class="hero-title">Le feu de camp<span>.</span></h1>
        <p class="hero-caption">La communauté YallaQuest · Chaque habitude est une quête</p>
      </div>
      <div class="welcome-grid">
        <div class="quest-art" aria-hidden="true">
          <img src="../../img/communaute-mobilite.webp" alt="" class="art-card art-mobility">
          <img src="../../img/communaute-focus.webp" alt="" class="art-card art-focus">
          <img src="../../img/communaute-endurance.webp" alt="" class="art-card art-endurance">
          <span class="art-caption">Chacun son chemin. Ensemble, l’aventure.</span>
        </div>
        <article class="welcome-card">
          <div class="welcome-header">
            <span>Bienvenue autour du feu</span>
            <span class="welcome-badge">Communauté</span>
          </div>
          <h2>Un petit pas pour toi.<br>Une étincelle pour<br>quelqu’un d’autre.</h2>
          <p>Une recette réussie, un nouveau chemin, un moment de calme. Partage ce qui t’a fait du bien. Ton aventure peut en inspirer une autre.</p>
          <div class="welcome-actions">
            <a href="#community-discussions">Explorer les récits</a>
            <a href="#community-publier" class="dark-button">Raconter mon aventure →</a>
          </div>
        </article>
      </div>
    </section>
    <section id="community-discussions" class="page-section">
      <div class="section-header">
        <div>
          <p class="eyebrow">Les voix du camp</p>
          <h2 class="section-title">On a tous quelque chose à partager.</h2>
        </div>
        <span class="publication-count"><?= htmlspecialchars((string) ((int) ($publicationCount)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> publication<?php if ($publicationCount > 1) { ?>s<?php } ?></span>
      </div>
      <div class="discussion-tools">
        <nav aria-label="Filtrer les publications" class="category-filters">
          <?php foreach ($typeFilters as $key => $label) { ?>
            <a href="communaute.php?type=<?= htmlspecialchars(urlencode($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>&amp;recherche=<?= htmlspecialchars(urlencode($search), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>#community-discussions"
               class="filter-chip" <?php if ($selectedType == $key) { ?>aria-current="true"<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
          <?php } ?>
        </nav>
        <form action="communaute.php#community-discussions" method="get" class="search-form" novalidate>
          <input type="hidden" name="type" value="<?= htmlspecialchars($selectedType, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
          <label for="search-publications" class="visually-hidden">Rechercher une publication</label>
          <input id="search-publications" type="search" name="recherche"
                 value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Un mot-clé…">
          <button type="submit">Rechercher</button>
        </form>
        <?php if ($search !== '' || $selectedType !== 'all') { ?>
          <a href="communaute.php#community-discussions" class="reset-search">Tout afficher</a>
        <?php } ?>
      </div>
      <div class="discussion-layout">
        <div class="publication-list">
          <?php if ($flash) { ?>
            <p role="status" class="feedback <?php if ($flash['type'] == 'error') { ?>feedback-error<?php } ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          <?php } ?>
          <?php foreach ($displayPublications as $publication) { $isPreview = $publication['id'] === 'preview'; ?>
            <article id="<?php if ($isPreview) { ?>community-preview<?php } else { ?>community-publication-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?php } ?>" class="publication-card">
              <?php if ($isPreview) { ?><p class="preview-label">Aperçu de ta publication</p><?php } ?>
              <div class="publication-body">
                <div class="publication-header">
                  <div class="publication-author">
                    <span class="publication-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($publication['author'], 0, 2, 'UTF-8'), 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <div>
                      <p class="author-name"><?= htmlspecialchars($publication['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                      <p class="author-context"><?php if ($isPreview) { ?>Aperçu de ta publication<?php } else { ?>Autour du feu de camp<?php } ?></p>
                    </div>
                  </div>
                  <time class="publication-category" datetime="<?= htmlspecialchars(str_replace(' ', 'T', $publication['created_at']), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(CommunauteC::formaterDatePublication($publication['created_at']), ENT_QUOTES, 'UTF-8') ?></time>
                </div>
                <div class="publication-story">
                  <div>
                    <p class="publication-type"><?= htmlspecialchars($publication['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <h3 class="publication-title"><?= htmlspecialchars($publication['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                    <p class="publication-text"><?= htmlspecialchars($publication['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                  </div>
                </div>
                <?php if (($publication['sources'] ?? '') !== '') { ?>
                  <details class="publication-more">
                    <summary>Sources</summary>
                    <p class="publication-text"><?= htmlspecialchars($publication['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                  </details>
                <?php } ?>
              </div>
              <?php if (!$isPreview && AuthController::isAuthenticated()) { ?>
                <details class="publication-report" <?php if ($reportFormId == $publication['id']) { ?>open<?php } ?>>
                  <summary>Signaler ce contenu</summary>
                  <form id="community-report-form-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" action="communaute.php#community-discussions" method="post" class="community-report-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="report">
                    <input type="hidden" name="publication_id" value="<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <label for="community-reason-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Quel est le problème ?</label>
                    <select id="community-reason-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="reason">
                      <option value="">Choisir un motif</option>
                      <?php foreach ($reportReasons as $key => $label) { ?>
                        <option value="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?php if ($reportFormId == $publication['id'] && $reportFormReason == $key) { ?>selected<?php } ?>><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                      <?php } ?>
                    </select>
                    <label for="community-details-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Précisions (facultatif)</label>
                    <textarea id="community-details-<?= htmlspecialchars((string) ((int) $publication['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="details" rows="3"
                              placeholder="Explique ce qui pose problème…"><?php if ($reportFormId == $publication['id']) { echo htmlspecialchars($reportFormDetails, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } ?></textarea>
                    <p class="report-help">Ton signalement est transmis à l’équipe de modération.</p>
                    <button type="submit" class="primary-button">Envoyer le signalement →</button>
                  </form>
                </details>
              <?php } ?>
            </article>
          <?php } ?>
          <?php if (empty($displayPublications)) { ?>
            <div class="empty-publications">
              <p><?php if ($search === '' && $selectedType === 'all') { ?>Aucun récit n’a encore été partagé.<?php } else { ?>Aucun récit ne correspond à ta recherche.<?php } ?></p>
              <?php if ($search === '' && $selectedType === 'all') { ?>
                <a href="#community-publier">Raconter la première aventure →</a>
              <?php } else { ?>
                <a href="communaute.php#community-discussions">Revenir à toutes les publications →</a>
              <?php } ?>
            </div>
          <?php } ?>
        </div>
        <aside class="camp-sidebar">
          <section class="charter-card">
            <svg class="charter-icon" viewBox="0 0 24 24" aria-hidden="true"><use href="../../img/communaute-icons.svg#spark"></use></svg>
            <h3>Un camp où<br>chacun a sa place.</h3>
            <p>On s’encourage. On partage ce qu’on a vécu. On avance sans se comparer.</p>
            <ul>
              <li>La bienveillance avant tout.</li>
              <li>Des conseils simples et sourcés.</li>
              <li>Le respect du rythme de chacun.</li>
            </ul>
          </section>
        </aside>
      </div>
    </section>
    <section id="community-publier" class="page-section">
      <details class="publish-panel" <?php if ($action === 'preview' || $action === 'publish') { ?>open<?php } ?>>
        <summary class="publish-summary">
          <div>
            <p class="eyebrow">Ta voix compte</p>
            <h2 class="section-title">À ton tour de raconter.</h2>
            <p>Une petite victoire, une idée ou une question. Le camp t’écoute.</p>
          </div>
          <span class="primary-button">Écrire ma publication +</span>
        </summary>
        <form id="community-publication-form" action="communaute.php#community-publier" method="post" class="publish-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
          <?php if ($publicationError !== '') { ?>
            <p id="community-preview" role="alert" class="feedback feedback-error form-field-wide"><?= htmlspecialchars($publicationError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
          <?php } ?>
          <div>
            <label for="community-type">Tu partages…</label>
            <select id="community-type" name="type">
              <?php foreach ($publicationTypes as $type) { ?>
                <option <?php if ($formValues['type'] == $type) { ?>selected<?php } ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
              <?php } ?>
            </select>
          </div>
          <div class="form-field-wide">
            <label for="community-title">Le titre de ton histoire</label>
            <input id="community-title" name="title"
                   value="<?= htmlspecialchars($formValues['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="Aujourd’hui, j’ai fait mon premier pas…">
          </div>
          <div class="form-field-wide">
            <label for="community-content">Raconte-nous</label>
            <textarea id="community-content" name="content" rows="5"
                      placeholder="Qu’est-ce qui t’a fait du bien ?"><?= htmlspecialchars($formValues['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
          </div>
          <div class="form-field-wide">
            <label for="community-sources">Sources (facultatif)</label>
            <textarea id="community-sources" name="sources" rows="2"><?= htmlspecialchars($formValues['sources'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
          </div>
          <div class="form-actions form-field-wide">
            <p>Les mots simples font souvent les plus belles histoires.</p>
            <button type="submit" name="action" value="preview" formaction="communaute.php#community-preview" class="primary-button">Prévisualiser</button>
            <?php if (AuthController::isAuthenticated()) { ?>
              <button type="submit" name="action" value="publish" class="primary-button">Publier →</button>
            <?php } else { ?>
              <a href="<?= htmlspecialchars(AuthController::basePath() . '/index.php?action=login', ENT_QUOTES, 'UTF-8') ?>">Se connecter pour publier ou signaler</a>
            <?php } ?>
          </div>
        </form>
      </details>
    </section>
  </main>
  <?php } ?>
</div>
<script nonce="<?= htmlspecialchars($cspNonce ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="../../js/communaute-validation.js" defer></script>
<?php if ($standalone) { ?>
<?php include_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
<?php } ?>
<?php })(); ?>
