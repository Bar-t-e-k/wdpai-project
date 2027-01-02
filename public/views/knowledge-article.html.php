<div class="community-page">
    <nav class="community-post__breadcrumb" aria-label="<?= htmlspecialchars($t('community.breadcrumb_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <a class="icon-link" href="/knowledge">
            <?php $uiIconName = 'arrow-left'; include __DIR__ . '/shared/icon.html.php'; ?>
            <?= htmlspecialchars($t('knowledge.back_to_knowledge'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </nav>

    <article class="community-post community-post--detail knowledge-article">
        <header>
            <span class="tag"><?= htmlspecialchars($article['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
            <time datetime="<?= htmlspecialchars($article['publishedAt'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($article['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
            </time>
        </header>
        <h1><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="community-post__author"><?= htmlspecialchars($t('community.author_label', ['name' => $article['author']]), ENT_QUOTES, 'UTF-8') ?></p>
        <p class="knowledge-article__summary"><?= htmlspecialchars($article['summary'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="community-post__body"><?= nl2br(htmlspecialchars($article['body'], ENT_QUOTES, 'UTF-8')) ?></div>
    </article>
</div>
