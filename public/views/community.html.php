<div class="community-page">
    <header class="community-heading">
        <div>
            <span class="community-eyebrow"><?= htmlspecialchars($t('community.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('community.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('community.intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="community-heading__actions">
            <a class="btn-secondary" href="/knowledge"><?= htmlspecialchars($t('knowledge.open_knowledge'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php if ($isAuthenticated): ?>
                <a class="btn-primary icon-link" href="/community/new">
                    <?php $uiIconName = 'plus'; include __DIR__ . '/shared/icon.html.php'; ?>
                    <?= htmlspecialchars($t('community.new_post'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php else: ?>
                <a class="btn-primary" href="/login"><?= htmlspecialchars($t('community.login_to_post'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($notice !== null): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="community-search" action="/community" method="GET">
        <label for="community-query"><?= htmlspecialchars($t('community.search'), ENT_QUOTES, 'UTF-8') ?></label>
        <input
            type="search"
            id="community-query"
            name="q"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="<?= htmlspecialchars($t('community.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
        >
        <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <button class="btn-primary" type="submit"><?= htmlspecialchars($t('community.search_submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>

    <div class="community-layout community-layout--forum">
        <aside class="community-categories" aria-label="<?= htmlspecialchars($t('community.categories_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <h2><?= htmlspecialchars($t('community.categories'), ENT_QUOTES, 'UTF-8') ?></h2>
            <nav>
                <a class="<?= $category === '' ? 'active' : '' ?>" href="/community">
                    <?= htmlspecialchars($t('community.all_posts'), ENT_QUOTES, 'UTF-8') ?>
                    <span><?= (int)$allPostsCount ?></span>
                </a>
                <?php foreach ($categories as $communityCategory): ?>
                    <a
                        class="<?= $category === $communityCategory['slug'] ? 'active' : '' ?>"
                        href="/community?category=<?= rawurlencode($communityCategory['slug']) ?>"
                    >
                        <?= htmlspecialchars($communityCategory['label'], ENT_QUOTES, 'UTF-8') ?>
                        <span><?= (int)$communityCategory['postCount'] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="community-tip">
                <strong><?= htmlspecialchars($t('community.opinion_space'), ENT_QUOTES, 'UTF-8') ?></strong>
                <p><?= htmlspecialchars($t('community.opinion_tip'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </aside>

        <section class="community-feed" aria-labelledby="community-feed-heading">
            <header class="community-feed__header">
                <div>
                    <h2 id="community-feed-heading"><?= htmlspecialchars($t('community.latest'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('community.latest_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span><?= htmlspecialchars($t('community.sort_latest'), ENT_QUOTES, 'UTF-8') ?></span>
            </header>

            <?php if ($posts === []): ?>
                <p class="community-empty"><?= htmlspecialchars($t('community.no_posts'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <article class="community-post">
                        <header>
                            <span class="tag"><?= htmlspecialchars($post['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            <time datetime="<?= htmlspecialchars($post['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($post['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </header>
                        <h3><a href="/community/posts/<?= (int)$post['id'] ?>"><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></a></h3>
                        <p><?= htmlspecialchars($post['excerpt'], ENT_QUOTES, 'UTF-8') ?></p>
                        <footer>
                            <span><?= htmlspecialchars($t('community.author_label', ['name' => $post['author']]), ENT_QUOTES, 'UTF-8') ?></span>
                            <span><?= htmlspecialchars($t('community.comment_count', ['count' => (string)$post['commentCount']]), ENT_QUOTES, 'UTF-8') ?></span>
                            <a href="/community/posts/<?= (int)$post['id'] ?>"><?= htmlspecialchars($t('community.open_post'), ENT_QUOTES, 'UTF-8') ?></a>
                        </footer>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <aside class="community-sidebar" aria-label="<?= htmlspecialchars($t('community.sidebar_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <section class="community-reports" aria-labelledby="community-reports-heading">
                <header>
                    <h2 id="community-reports-heading"><?= htmlspecialchars($t('community.incident_center'), ENT_QUOTES, 'UTF-8') ?></h2>
                </header>
                <?php if ($incidentReports === []): ?>
                    <p class="community-reports__empty"><?= htmlspecialchars($t('community.incident_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <?php foreach ($incidentReports as $report): ?>
                        <article>
                            <header>
                                <span><?= htmlspecialchars($t('community.incident_category_' . $report['category']), ENT_QUOTES, 'UTF-8') ?></span>
                                <time datetime="<?= htmlspecialchars($report['createdAt'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($report['dateLabel'], ENT_QUOTES, 'UTF-8') ?></time>
                            </header>
                            <strong><?= htmlspecialchars($report['location'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <p><?= htmlspecialchars($report['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($isAuthenticated): ?>
                    <a class="community-knowledge__all" href="/community/reports/new"><?= htmlspecialchars($t('community.incident_report_button'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php else: ?>
                    <a class="community-knowledge__all" href="/login"><?= htmlspecialchars($t('community.incident_login'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
            </section>
            <section class="community-knowledge" aria-labelledby="community-knowledge-heading">
                <header>
                    <h2 id="community-knowledge-heading"><?= htmlspecialchars($t('knowledge.open_knowledge'), ENT_QUOTES, 'UTF-8') ?></h2>
                </header>
                <?php if ($featuredKnowledge === []): ?>
                    <p class="community-knowledge__empty"><?= htmlspecialchars($t('community.knowledge_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <?php foreach ($featuredKnowledge as $article): ?>
                        <a href="/knowledge/articles/<?= (int)$article['id'] ?>">
                            <span><?= htmlspecialchars($article['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small><?= htmlspecialchars($t('community.author_label', ['name' => $article['author']]), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($article['dateLabel'], ENT_QUOTES, 'UTF-8') ?></small>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
                <a class="community-knowledge__all" href="/knowledge"><?= htmlspecialchars($t('knowledge.open_knowledge'), ENT_QUOTES, 'UTF-8') ?></a>
            </section>
        </aside>
    </div>
</div>
