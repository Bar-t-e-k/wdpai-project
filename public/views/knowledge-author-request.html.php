<div class="community-page">
    <header class="community-heading">
        <div>
            <span class="community-eyebrow"><?= htmlspecialchars($t('knowledge.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('knowledge.author_request_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('knowledge.author_request_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a class="btn-secondary icon-link" href="/knowledge">
            <?php $uiIconName = 'arrow-left'; include __DIR__ . '/shared/icon.html.php'; ?>
            <?= htmlspecialchars($t('knowledge.back_to_knowledge'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </header>

    <?php if ($submitted): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($t('knowledge.request_submitted'), ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="community-form-card knowledge-author-status">
        <?php if ($authorState['isAuthor']): ?>
            <p class="form-notice" role="status"><?= htmlspecialchars($t('knowledge.author_approved'), ENT_QUOTES, 'UTF-8') ?></p>
            <a class="btn-primary" href="/knowledge/new"><?= htmlspecialchars($t('knowledge.new_article'), ENT_QUOTES, 'UTF-8') ?></a>
        <?php elseif ($authorState['requestStatus'] === 'pending'): ?>
            <p class="community-empty" role="status"><?= htmlspecialchars($t('knowledge.request_pending'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php if ($authorState['requestStatus'] === 'rejected'): ?>
                <p class="form-error" role="status"><?= htmlspecialchars($t('knowledge.request_rejected'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <form action="/knowledge/author-request" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('knowledge.submit_author_request'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
