<div class="dashboard">
    <div class="system-pulse" role="group" aria-label="<?= htmlspecialchars($t('home.system_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="system-pulse__status">
            <span class="pulse-dot" aria-hidden="true"></span>
            <strong>Radar Ciszy</strong>
            <span><?= htmlspecialchars($t('home.monitor_active'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <div class="system-pulse__metrics">
            <span><strong>14</strong> <?= htmlspecialchars($t('home.active_zones'), ENT_QUOTES, 'UTF-8') ?></span>
            <span><strong>42.4 dB</strong> <?= htmlspecialchars($t('home.city_average'), ENT_QUOTES, 'UTF-8') ?></span>
            <button class="system-pulse__action" type="button"><?= htmlspecialchars($t('home.register_measurement'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>

    <div class="dashboard-grid">
        <section class="map-view" id="map-container" aria-label="<?= htmlspecialchars($t('home.map_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <div class="map-canvas" data-current-layer="azyl">
                <span class="map-canvas__title"><?= htmlspecialchars($t('home.map'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </section>

        <aside class="sidebar-panel" aria-label="<?= htmlspecialchars($t('home.results_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <header class="result-header">
                <div>
                    <h2><?= htmlspecialchars($t('home.found_sanctuaries'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('home.cluster'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a href="/places" class="filter-link"><?= htmlspecialchars($t('home.filter'), ENT_QUOTES, 'UTF-8') ?></a>
            </header>

            <article class="place-card place-card--featured">
                <div class="place-card__head">
                    <span class="tag"><?= htmlspecialchars($t('home.featured_tag'), ENT_QUOTES, 'UTF-8') ?></span>
                    <small><?= htmlspecialchars($t('home.open_until'), ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <h3>Ogród BUW — Dziedziniec Różany</h3>
                <p class="place-card__meta"><?= htmlspecialchars($t('home.featured_meta'), ENT_QUOTES, 'UTF-8') ?></p>
                <dl class="place-card__metrics">
                    <div><dt><?= htmlspecialchars($t('home.fountain_noise'), ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($t('home.fountain_yes'), ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt><?= htmlspecialchars($t('home.shade_light'), ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($t('home.shade_percent'), ENT_QUOTES, 'UTF-8') ?></dd></div>
                </dl>
                <footer class="place-card__footer">
                    <a href="/places/1" class="btn-primary"><?= htmlspecialchars($t('home.navigate_quiet_route'), ENT_QUOTES, 'UTF-8') ?></a>
                    <a href="/places/1"><?= htmlspecialchars($t('home.details'), ENT_QUOTES, 'UTF-8') ?></a>
                </footer>
            </article>

            <article class="place-card">
                <div class="place-card__head">
                    <span class="tag tag-cyan"><?= htmlspecialchars($t('home.second_tag'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h3>Czytelnia Główna Biblioteki Rolniczej</h3>
                <p class="place-card__meta"><?= htmlspecialchars($t('home.deep_work'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="place-card__occupancy"><?= htmlspecialchars($t('home.occupancy'), ENT_QUOTES, 'UTF-8') ?> <strong>35%</strong></p>
                <a href="/places/2" class="place-card__details"><?= htmlspecialchars($t('home.sensory_index'), ENT_QUOTES, 'UTF-8') ?></a>
            </article>

            <article class="place-card place-card--contribute">
                <h3><?= htmlspecialchars($t('home.hidden_oasis'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('home.help_find_peace'), ENT_QUOTES, 'UTF-8') ?></p>
                <a href="/places/add" class="btn-primary"><?= htmlspecialchars($t('home.register_new_place'), ENT_QUOTES, 'UTF-8') ?></a>
            </article>
        </aside>
    </div>
</div>