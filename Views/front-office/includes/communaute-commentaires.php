<?php
if (!isset($publicationId, $escape)) {
    http_response_code(404);
    return;
}
$likes = (int) $publication['like_count'];
$commentCount = (int) $publication['comment_count'];
$liked = isset($likedPublications[$publicationId]);
$thread = $commentThreads[$publicationId] ?? [];
$commentAnchor = '#community-comments-' . $publicationId;
$commentFormAction = $escape($discussionUrl) . $commentAnchor;
?>
<div class="publication-interactions">
  <?php if ($viewerId !== null) { ?>
    <form action="<?= $escape($discussionUrl) ?>#community-publication-<?= $publicationId ?>" method="post" class="publication-likes">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
      <button type="submit" name="action" value="<?= $liked ? 'unlike' : 'like' ?>" class="interaction-button interaction-pill"
              aria-pressed="<?= $liked ? 'true' : 'false' ?>">
        <span class="interaction-heart" aria-hidden="true"><?= $liked ? '♥' : '♡' ?></span>
        J’aime <span class="interaction-total"><?= $likes ?></span>
      </button>
    </form>
  <?php } else { ?>
    <span class="publication-likes interaction-tally">
      <span class="interaction-heart" aria-hidden="true">♡</span> J’aime <span class="interaction-total"><?= $likes ?></span>
    </span>
  <?php } ?>
  <details id="community-comments-<?= $publicationId ?>" class="publication-comments" <?= $openCommentsId === $publicationId ? 'open' : '' ?>>
    <summary class="interaction-button interaction-pill">
      <span class="interaction-bubble" aria-hidden="true"></span>
      Commentaires <span class="interaction-total"><?= $commentCount ?></span>
      <span class="interaction-chevron" aria-hidden="true"></span>
    </summary>
    <div class="publication-comments-body">
      <?php if ($viewerId !== null) { ?>
        <form action="<?= $commentFormAction ?>" method="post" class="comment-form">
          <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
          <input type="hidden" name="action" value="comment">
          <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
          <input type="hidden" name="comment_request" value="<?= bin2hex(random_bytes(16)) ?>">
          <label for="community-comment-new-<?= $publicationId ?>">Ajouter un commentaire</label>
          <textarea id="community-comment-new-<?= $publicationId ?>" name="comment_content" rows="3"
                    data-max-length="<?= CommunauteC::LONGUEUR_COMMENTAIRE ?>" required><?= $commentFormId === $publicationId && $commentFormParent === null ? $escape($commentFormText) : '' ?></textarea>
          <button type="submit" class="interaction-button">Publier</button>
        </form>
      <?php } else { ?>
        <a class="interaction-count" href="<?= $escape(AuthController::basePath()) ?>/index.php?action=login">Se connecter pour commenter ou aimer</a>
      <?php } ?>
      <?php foreach ($thread[0] ?? [] as $rootComment) { ?>
        <div class="comment-thread">
          <?php foreach ([$rootComment, ...($thread[$rootComment['id']] ?? [])] as $comment) {
              $commentId = (int) $comment['id'];
              $reply = $comment['parent_id'] !== null;
              $visible = $comment['deleted_at'] === null && $comment['hidden_at'] === null;
          ?>
            <article class="community-comment <?= $reply ? 'community-reply' : '' ?>" id="community-comment-<?= $commentId ?>">
              <?php if ($visible) { ?>
                <header>
                  <?php if (!empty($comment['author_avatar'])) { ?><img class="comment-avatar" src="<?= $escape($comment['author_avatar']) ?>" alt="" width="28" height="28" loading="lazy"><?php } ?>
                  <strong><?= $escape($comment['author'] ?: 'Membre supprimé') ?></strong>
                  <time datetime="<?= $escape(str_replace(' ', 'T', $comment['created_at'])) ?>"><?= $escape(CommunauteC::formaterDatePublication($comment['created_at'])) ?></time>
                </header>
                <p class="comment-content"><?= $escape($comment['content']) ?></p>
                <?php if ($viewerId !== null) { ?>
                  <?php if (!$reply) { ?>
                    <details class="comment-reply-form" <?= $commentFormId === $publicationId && $commentFormParent === $commentId ? 'open' : '' ?>>
                      <summary>Répondre</summary>
                      <form action="<?= $commentFormAction ?>" method="post" class="comment-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="action" value="comment">
                        <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
                        <input type="hidden" name="comment_id" value="<?= $commentId ?>">
                        <input type="hidden" name="comment_request" value="<?= bin2hex(random_bytes(16)) ?>">
                        <label for="community-reply-<?= $commentId ?>">Ta réponse</label>
                        <textarea id="community-reply-<?= $commentId ?>" name="comment_content" rows="3"
                                  data-max-length="<?= CommunauteC::LONGUEUR_COMMENTAIRE ?>" required><?= $commentFormId === $publicationId && $commentFormParent === $commentId ? $escape($commentFormText) : '' ?></textarea>
                        <button type="submit" class="interaction-button">Publier la réponse</button>
                      </form>
                    </details>
                  <?php } ?>
                  <?php if ($viewerId === (int) $comment['author_id']) { ?>
                    <form action="<?= $commentFormAction ?>" method="post" class="comment-delete-form">
                      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                      <input type="hidden" name="publication_id" value="<?= $publicationId ?>">
                      <input type="hidden" name="comment_id" value="<?= $commentId ?>">
                      <button type="submit" name="action" value="delete-comment" class="interaction-button">Supprimer mon commentaire</button>
                    </form>
                  <?php } else {
                      include __DIR__ . '/communaute-signalement.php';
                  } ?>
                <?php } ?>
              <?php } else { ?>
                <p class="interaction-count"><?= $comment['deleted_at'] !== null ? 'Commentaire supprimé' : 'Commentaire masqué par la modération' ?></p>
              <?php } ?>
            </article>
          <?php } ?>
        </div>
      <?php } ?>
    </div>
  </details>
</div>
