<div class="moderation-page">
    <header class="moderation-heading">
        <div>
            <span class="moderation-eyebrow"><?= htmlspecialchars($t('moderation.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('moderation.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('moderation.intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="moderation-status">
            <span class="pulse-dot" aria-hidden="true"></span>
            <?= htmlspecialchars($t('moderation.system_active'), ENT_QUOTES, 'UTF-8') ?>
        </div>
    </header>

    <section class="moderation-metrics" aria-label="<?= htmlspecialchars($t('moderation.metrics_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <article>
            <span><?= htmlspecialchars($t('moderation.pending'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong>14</strong>
            <small><?= htmlspecialchars($t('moderation.since_last_session'), ENT_QUOTES, 'UTF-8') ?></small>
        </article>
        <article>
            <span><?= htmlspecialchars($t('moderation.measurements'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong>5</strong>
            <small><?= htmlspecialchars($t('moderation.remeasure'), ENT_QUOTES, 'UTF-8') ?></small>
        </article>
        <article>
            <span><?= htmlspecialchars($t('moderation.alerts'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong>18</strong>
            <small><?= htmlspecialchars($t('moderation.locations'), ENT_QUOTES, 'UTF-8') ?></small>
        </article>
        <article>
            <span><?= htmlspecialchars($t('moderation.content_review'), ENT_QUOTES, 'UTF-8') ?></span>
            <strong>7</strong>
            <small><?= htmlspecialchars($t('moderation.forum_reviews'), ENT_QUOTES, 'UTF-8') ?></small>
        </article>
    </section>

    <div class="moderation-layout">
        <section class="moderation-queue" aria-labelledby="moderation-queue-heading">
            <header class="moderation-section-heading">
                <div>
                    <h2 id="moderation-queue-heading"><?= htmlspecialchars($t('moderation.queue'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('moderation.queue_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span><?= htmlspecialchars($t('moderation.active_count'), ENT_QUOTES, 'UTF-8') ?></span>
            </header>

            <article class="moderation-item">
                <header>
                    <span class="moderation-badge moderation-badge--danger"><?= htmlspecialchars($t('moderation.critical_measurement'), ENT_QUOTES, 'UTF-8') ?></span>
                    <time datetime="2026-11-20T11:12:00"><?= htmlspecialchars($t('moderation.minutes_ago_20'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('moderation.place_one'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('moderation.measurement_issue'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('moderation.place_48'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('moderation.reporter_402'), ENT_QUOTES, 'UTF-8') ?></span>
                    <div>
                        <button class="btn-secondary" type="button"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button class="btn-primary" type="button"><?= htmlspecialchars($t('moderation.approve_remeasurement'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </footer>
            </article>

            <article class="moderation-item">
                <header>
                    <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($t('moderation.place_verification'), ENT_QUOTES, 'UTF-8') ?></span>
                    <time datetime="2026-11-20T10:48:00"><?= htmlspecialchars($t('moderation.minutes_ago_44'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('moderation.place_two'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('moderation.place_review_text'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('moderation.new_place'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('moderation.reporter_315'), ENT_QUOTES, 'UTF-8') ?></span>
                    <div>
                        <button class="btn-secondary" type="button"><?= htmlspecialchars($t('moderation.request_details'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button class="btn-primary" type="button"><?= htmlspecialchars($t('moderation.approve_place'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </footer>
            </article>

            <article class="moderation-item">
                <header>
                    <span class="moderation-badge"><?= htmlspecialchars($t('moderation.community_content'), ENT_QUOTES, 'UTF-8') ?></span>
                    <time datetime="2026-11-20T09:20:00"><?= htmlspecialchars($t('moderation.hours_ago_2'), ENT_QUOTES, 'UTF-8') ?></time>
                </header>
                <h3><?= htmlspecialchars($t('moderation.place_three'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('moderation.content_issue'), ENT_QUOTES, 'UTF-8') ?></p>
                <footer>
                    <span><?= htmlspecialchars($t('moderation.forum_research'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($t('moderation.moderation_report'), ENT_QUOTES, 'UTF-8') ?></span>
                    <div>
                        <button class="btn-secondary" type="button"><?= htmlspecialchars($t('moderation.hide_post'), ENT_QUOTES, 'UTF-8') ?></button>
                        <button class="btn-primary" type="button"><?= htmlspecialchars($t('moderation.mark_safe'), ENT_QUOTES, 'UTF-8') ?></button>
                    </div>
                </footer>
            </article>
        </section>

        <aside class="moderation-sidebar">
            <section>
                <header>
                    <h2><?= htmlspecialchars($t('moderation.activity'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <span><?= htmlspecialchars($t('moderation.live'), ENT_QUOTES, 'UTF-8') ?></span>
                </header>
                <div class="moderation-activity">
                    <div><strong>128</strong><span><?= htmlspecialchars($t('moderation.measurements_today'), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>96%</strong><span><?= htmlspecialchars($t('moderation.successful_uploads'), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <div><strong>18</strong><span><?= htmlspecialchars($t('moderation.active_alerts'), ENT_QUOTES, 'UTF-8') ?></span></div>
                </div>
            </section>

            <section>
                <header>
                    <h2><?= htmlspecialchars($t('moderation.recent_decisions'), ENT_QUOTES, 'UTF-8') ?></h2>
                </header>
                <ul class="moderation-decisions">
                    <li><span><?= htmlspecialchars($t('moderation.approved'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($t('moderation.new_location_44'), ENT_QUOTES, 'UTF-8') ?></strong></li>
                    <li><span><?= htmlspecialchars($t('moderation.verified'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($t('moderation.measurement_1208'), ENT_QUOTES, 'UTF-8') ?></strong></li>
                    <li><span><?= htmlspecialchars($t('moderation.hidden'), ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($t('moderation.content_731'), ENT_QUOTES, 'UTF-8') ?></strong></li>
                </ul>
            </section>
        </aside>
    </div>
</div>
