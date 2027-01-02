<div class="community-page">
    <nav class="community-post__breadcrumb" aria-label="<?= htmlspecialchars($t('community.breadcrumb_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <a class="icon-link" href="/community">
            <?php $uiIconName = 'arrow-left'; include __DIR__ . '/shared/icon.html.php'; ?>
            <?= htmlspecialchars($t('community.back_to_forum'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </nav>

    <?php if ($commentNotice !== null): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($commentNotice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($reportNotice !== null): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($reportNotice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($reportError !== null): ?>
        <p class="form-error" role="alert"><?= htmlspecialchars($reportError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <article class="community-post community-post--detail">
        <header>
            <span class="tag"><?= htmlspecialchars($post['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
            <time datetime="<?= htmlspecialchars($post['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($post['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
            </time>
        </header>
        <h1><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="community-post__author"><?= htmlspecialchars($t('community.author_label', ['name' => $post['author']]), ENT_QUOTES, 'UTF-8') ?></p>
        <div class="community-post__body"><?= nl2br(htmlspecialchars($post['body'], ENT_QUOTES, 'UTF-8')) ?></div>
        <?php if ($isModerator): ?>
            <form class="moderation-inline-action" action="/moderation/posts/<?= (int) $post['id'] ?>/hide" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.hide_post'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        <?php endif; ?>
    </article>

    <section class="community-comments" id="comments" aria-labelledby="community-comments-heading">
        <h2 id="community-comments-heading"><?= htmlspecialchars($t('community.comments'), ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($comments === []): ?>
            <p class="community-empty"><?= htmlspecialchars($t('community.no_comments'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <article class="community-comment" id="comment-<?= (int)$comment['id'] ?>">
                    <header>
                        <strong><?= htmlspecialchars($comment['author'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <time datetime="<?= htmlspecialchars($comment['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($comment['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <p><?= nl2br(htmlspecialchars($comment['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php if ($isModerator): ?>
                        <form class="moderation-inline-action" action="/moderation/comments/<?= (int) $comment['id'] ?>/hide" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.hide_comment'), ENT_QUOTES, 'UTF-8') ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($isAuthenticated): ?>
                        <details class="community-comment__report">
                            <summary><?= htmlspecialchars($t('community.report_comment'), ENT_QUOTES, 'UTF-8') ?></summary>
                            <form action="/community/posts/<?= (int)$post['id'] ?>/comments/<?= (int)$comment['id'] ?>/report" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <label for="report-reason-<?= (int)$comment['id'] ?>"><?= htmlspecialchars($t('community.report_reason'), ENT_QUOTES, 'UTF-8') ?></label>
                                <textarea id="report-reason-<?= (int)$comment['id'] ?>" name="reason" rows="2" maxlength="1000" required></textarea>
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('community.submit_report'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($isAuthenticated): ?>
            <form class="community-comment-form" action="/community/posts/<?= (int)$post['id'] ?>/comments" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($commentError !== null): ?>
                    <p class="form-error" role="alert"><?= htmlspecialchars($commentError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <label for="new-comment"><?= htmlspecialchars($t('community.add_comment'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea id="new-comment" name="body" rows="4" maxlength="5000" required><?= htmlspecialchars($submittedComment, ENT_QUOTES, 'UTF-8') ?></textarea>
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('community.submit_comment'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        <?php else: ?>
            <p class="community-login-prompt">
                <a href="/login"><?= htmlspecialchars($t('community.login_to_comment'), ENT_QUOTES, 'UTF-8') ?></a>
            </p>
        <?php endif; ?>
    </section>
</div>
