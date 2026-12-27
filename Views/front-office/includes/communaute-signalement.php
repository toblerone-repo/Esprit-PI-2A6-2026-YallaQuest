<?php
if (!isset($publicationId, $escape)) {
    http_response_code(404);
    return;
}
$reportKey = $commentId === null ? (string) $publicationId : 'commentaire-' . $commentId;
$reportOpen = $reportFormId === $publicationId && $reportCommentId === $commentId;
?>
<details class="publication-report" <?= $reportOpen ? 'open' : '' ?>>
  <summary><?= $commentId === null ? 'Signaler cette publication' : 'Signaler le commentaire' ?></summary>
  <form id="community-report-form-<?= $reportKey ?>" action="<?= $escape($discussionUrl) ?>#community-discussions"
        method="post" class="community-report-form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <input type="hidden" name="action" value="report">
    <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
    <?php if ($commentId !== null) { ?><input type="hidden" name="comment_id" value="<?= $commentId ?>"><?php } ?>
    <label for="community-reason-<?= $reportKey ?>">Quel est le problème ?</label>
    <select id="community-reason-<?= $reportKey ?>" name="reason">
      <option value="">Choisir un motif</option>
      <?php foreach ($reportReasons as $key => $label) { ?>
        <option value="<?= $escape($key) ?>" <?= $reportOpen && $reportFormReason === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
      <?php } ?>
    </select>
    <label for="community-details-<?= $reportKey ?>">Précisions (facultatif)</label>
    <textarea id="community-details-<?= $reportKey ?>" name="details" rows="3"
              placeholder="Explique ce qui pose problème…"><?= $reportOpen ? $escape($reportFormDetails) : '' ?></textarea>
    <button type="submit" class="primary-button">Envoyer le signalement →</button>
  </form>
</details>
