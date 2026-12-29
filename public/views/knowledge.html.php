<div class="community-page">
    <header class="community-heading">
        <div>
            <span class="community-eyebrow"><?= htmlspecialchars($t('knowledge.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('knowledge.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('knowledge.intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="community-heading__actions">
            <a class="btn-secondary" href="/community"><?= htmlspecialchars($t('knowledge.back_to_community'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php if (!$isAuthenticated): ?>
                <a class="btn-primary" href="/login"><?= htmlspecialchars($t('knowledge.login_to_apply'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php elseif ($authorState['isAuthor']): ?>
                <a class="btn-primary" href="/knowledge/new"><?= htmlspecialchars($t('knowledge.new_article'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php elseif ($authorState['requestStatus'] === 'pending'): ?>
                <a class="btn-primary" href="/knowledge/author-request"><?= htmlspecialchars($t('knowledge.view_request_status'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php else: ?>
                <a class="btn-primary" href="/knowledge/author-request"><?= htmlspecialchars($t('knowledge.author_request_button'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </div>
    </header>

    <form class="community-search" action="/knowledge" method="GET">
        <label for="knowledge-query"><?= htmlspecialchars($t('knowledge.search'), ENT_QUOTES, 'UTF-8') ?></label>
        <input
            type="search"
            id="knowledge-query"
            name="q"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="<?= htmlspecialchars($t('knowledge.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
        >
        <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <button class="btn-primary" type="submit"><?= htmlspecialchars($t('knowledge.search_submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>

    <div class="community-layout">
        <aside class="community-categories" aria-label="<?= htmlspecialchars($t('knowledge.categories_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <h2><?= htmlspecialchars($t('knowledge.categories'), ENT_QUOTES, 'UTF-8') ?></h2>
            <nav>
                <a class="<?= $category === '' ? 'active' : '' ?>" href="/knowledge">
                    <?= htmlspecialchars($t('knowledge.all_articles'), ENT_QUOTES, 'UTF-8') ?>
                    <span><?= array_sum(array_column($categories, 'articleCount')) ?></span>
                </a>
                <?php foreach ($categories as $knowledgeCategory): ?>
                    <a
                        class="<?= $category === $knowledgeCategory['slug'] ? 'active' : '' ?>"
                        href="/knowledge?category=<?= rawurlencode($knowledgeCategory['slug']) ?>"
                    >
                        <?= htmlspecialchars($knowledgeCategory['label'], ENT_QUOTES, 'UTF-8') ?>
                        <span><?= (int) $knowledgeCategory['articleCount'] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <section class="community-feed" aria-labelledby="knowledge-feed-heading">
            <header class="community-feed__header">
                <div>
                    <h2 id="knowledge-feed-heading"><?= htmlspecialchars($t('knowledge.articles_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('knowledge.articles_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </header>

            <?php if ($articles === []): ?>
                <p class="community-empty"><?= htmlspecialchars($t('knowledge.no_articles'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <?php foreach ($articles as $article): ?>
                    <article class="community-post knowledge-card">
                        <header>
                            <span class="tag"><?= htmlspecialchars($article['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            <time datetime="<?= htmlspecialchars($article['publishedAt'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($article['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </header>
                        <h3><a href="/knowledge/articles/<?= (int) $article['id'] ?>"><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                        <p><?= htmlspecialchars($article['summary'], ENT_QUOTES, 'UTF-8') ?></p>
                        <footer>
                            <span><?= htmlspecialchars($t('community.author_label', ['name' => $article['author']]), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="/knowledge/articles/<?= (int) $article['id'] ?>"><?= htmlspecialchars($t('knowledge.read_article'), ENT_QUOTES, 'UTF-8') ?></a>
                        </footer>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </div>
</div>
