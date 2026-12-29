<div class="community-page">
    <header class="community-heading">
        <div>
            <span class="community-eyebrow"><?= htmlspecialchars($t('community.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('community.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('community.intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <button class="btn-primary" type="button"><?= htmlspecialchars($t('community.new_post'), ENT_QUOTES, 'UTF-8') ?></button>
    </header>

    <form class="community-search" action="/community" method="GET">
        <label for="community-query"><?= htmlspecialchars($t('community.search'), ENT_QUOTES, 'UTF-8') ?></label>
        <input
            type="search"
            id="community-query"
            name="q"
            placeholder="<?= htmlspecialchars($t('community.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
        >
        <button class="btn-primary" type="submit"><?= htmlspecialchars($t('community.search_submit'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>

    <div class="community-layout">
        <aside class="community-categories" aria-label="<?= htmlspecialchars($t('community.categories_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <h2><?= htmlspecialchars($t('community.categories'), ENT_QUOTES, 'UTF-8') ?></h2>
            <nav>
                <a class="active" href="/community"><?= htmlspecialchars($t('community.all_posts'), ENT_QUOTES, 'UTF-8') ?> <span>24</span></a>
                <a href="/community?category=places"><?= htmlspecialchars($t('community.quiet_places'), ENT_QUOTES, 'UTF-8') ?> <span>12</span></a>
                <a href="/community?category=research"><?= htmlspecialchars($t('community.research'), ENT_QUOTES, 'UTF-8') ?> <span>7</span></a>
                <a href="/community?category=accessibility"><?= htmlspecialchars($t('community.accessibility'), ENT_QUOTES, 'UTF-8') ?> <span>5</span></a>
                <a href="/community?category=guides"><?= htmlspecialchars($t('community.guides'), ENT_QUOTES, 'UTF-8') ?> <span>6</span></a>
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

            <article class="community-post community-post--featured">
                <header>
                    <span class="tag">Badania i pomiary</span>
                    <time datetime="2026-11-20T10:30:00"><?= htmlspecialchars($t('community.today'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('community.post_one_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('community.post_one_text'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('community.author_marta'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.replies_12'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.followers_34'), ENT_QUOTES, 'UTF-8') ?></span>
                </footer>
            </article>

            <article class="community-post">
                <header>
                    <span class="tag tag-cyan"><?= htmlspecialchars($t('community.quiet_places'), ENT_QUOTES, 'UTF-8') ?></span>
                    <time datetime="2026-11-19T16:10:00"><?= htmlspecialchars($t('community.yesterday'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('community.post_two_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('community.post_two_text'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('community.author_adam'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.replies_8'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.followers_21'), ENT_QUOTES, 'UTF-8') ?></span>
                </footer>
            </article>

            <article class="community-post">
                <header>
                    <span class="tag"><?= htmlspecialchars($t('community.guides'), ENT_QUOTES, 'UTF-8') ?></span>
                    <time datetime="2026-11-18T09:45:00"><?= htmlspecialchars($t('community.date_nov_18'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('community.post_three_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('community.post_three_text'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('community.author_team'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.replies_15'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('community.followers_42'), ENT_QUOTES, 'UTF-8') ?></span>
                </footer>
            </article>
        </section>

        <aside class="community-knowledge" aria-label="<?= htmlspecialchars($t('community.knowledge_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <h2><?= htmlspecialchars($t('community.knowledge'), ENT_QUOTES, 'UTF-8') ?></h2>

            <a href="/about">
                <span><?= htmlspecialchars($t('community.article'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= htmlspecialchars($t('community.article_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                <small><?= htmlspecialchars($t('community.read_5'), ENT_QUOTES, 'UTF-8') ?></small>
            </a>
            <a href="/about">
                <span><?= htmlspecialchars($t('community.guide'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= htmlspecialchars($t('community.guide_title'), ENT_QUOTES, 'UTF-8') ?></strong>
                <small><?= htmlspecialchars($t('community.read_7'), ENT_QUOTES, 'UTF-8') ?></small>
            </a>
            <a href="/about">
                <span><?= htmlspecialchars($t('community.standard'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= htmlspecialchars($t('about.standard'), ENT_QUOTES, 'UTF-8') ?></strong>
                <small><?= htmlspecialchars($t('community.document'), ENT_QUOTES, 'UTF-8') ?></small>
            </a>

            <section class="community-stat">
                <strong>84%</strong>
                <span><?= htmlspecialchars($t('community.confirmed_measurements'), ENT_QUOTES, 'UTF-8') ?></span>
            </section>
        </aside>
    </div>
</div>
