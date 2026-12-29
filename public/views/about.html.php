<div class="page">
    <section class="surface-card about-card">
            <h1><?= htmlspecialchars($t('about.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="about-intro">
                <?= htmlspecialchars($t('about.intro'), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <div class="about-grid">
                <article>
                    <h3 class="about-mission"><?= htmlspecialchars($t('about.mission'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($t('about.mission_text'), ENT_QUOTES, 'UTF-8') ?></p>
                </article>
                <article>
                    <h3 class="about-tech"><?= htmlspecialchars($t('about.technology'), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($t('about.technology_text'), ENT_QUOTES, 'UTF-8') ?></p>
                </article>
            </div>

            <hr class="about-divider">

            <h2><?= htmlspecialchars($t('about.standard'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($t('about.standard_text'), ENT_QUOTES, 'UTF-8') ?></p>

            <div class="about-action">
                <a href="/" class="btn-primary"><?= htmlspecialchars($t('about.back'), ENT_QUOTES, 'UTF-8') ?></a>
            </div>
    </section>
</div>
