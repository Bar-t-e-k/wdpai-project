<div class="dashboard">
    <div class="dashboard-grid">
        <section class="map-view" id="map-container" aria-label="<?= htmlspecialchars($t('home.map_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <h2 class="visually-hidden"><?= htmlspecialchars($t('home.map'), ENT_QUOTES, 'UTF-8') ?></h2>
            <div
                class="explore-map"
                id="explore-map"
                role="region"
                aria-label="<?= htmlspecialchars($t('home.map_aria'), ENT_QUOTES, 'UTF-8') ?>"
                data-empty-message="<?= htmlspecialchars($mapEmptyMessage, ENT_QUOTES, 'UTF-8') ?>"
                data-unavailable-message="<?= htmlspecialchars($mapUnavailableMessage, ENT_QUOTES, 'UTF-8') ?>"
                data-navigate-label="<?= htmlspecialchars($mapNavigateLabel, ENT_QUOTES, 'UTF-8') ?>"
                data-selected-place-id="<?= $selectedPlaceId === null ? '' : (int)$selectedPlaceId ?>"
            ></div>
            <script type="application/json" id="map-places"><?=
                json_encode(
                    $mapPlaces,
                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
                )
            ?></script>
        </section>

        <aside class="sidebar-panel" aria-label="<?= htmlspecialchars($t('home.results_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <header class="result-header">
                <div>
                    <h2><?= htmlspecialchars($t('home.found_sanctuaries'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('home.cluster'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a href="/places" class="filter-link"><?= htmlspecialchars($t('home.filter'), ENT_QUOTES, 'UTF-8') ?></a>
            </header>

            <?php foreach ($featuredPlaces as $index => $place): ?>
                <article class="place-card<?= $index === 0 ? ' place-card--featured' : '' ?>">
                    <?php $featuredPhoto = $photosByPlace[$place->getId() ?? 0][0] ?? null; ?>
                    <?php if ($featuredPhoto !== null): ?>
                        <img
                            class="place-card__photo"
                            src="/places/<?= (int)$place->getId() ?>/photos/<?= (int)$featuredPhoto['id'] ?>"
                            alt="<?= htmlspecialchars($t('place.photo_alt', [
                                'name' => $place->getName(),
                                'number' => '1',
                            ]), ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                        >
                    <?php endif; ?>
                    <div class="place-card__head">
                        <span class="tag<?= $index === 0 ? '' : ' tag-cyan' ?>">
                            <?= htmlspecialchars(
                                $index === 0
                                    ? $t('home.quietest_tag')
                                    : $featuredCategories[$place->getId() ?? 0],
                                ENT_QUOTES,
                                'UTF-8',
                            ) ?>
                        </span>
                        <small><?= (int)$place->getNoiseDb() ?> dB</small>
                    </div>
                    <h3><?= htmlspecialchars($place->getName(), ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="place-card__meta"><?= htmlspecialchars($place->getLocation(), ENT_QUOTES, 'UTF-8') ?></p>
                    <dl class="place-card__metrics">
                        <div>
                            <dt><?= htmlspecialchars($t('places.light'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars($place->getLight(), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt><?= htmlspecialchars($t('places.crowd'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars($place->getCrowd(), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                    <footer class="place-card__footer">
                        <?php if ($place->getLatitude() !== null && $place->getLongitude() !== null): ?>
                            <?php
                            $navigationUrl = 'https://www.google.com/maps/dir/?api=1&destination='
                                . rawurlencode($place->getLatitude() . ',' . $place->getLongitude())
                                . '&travelmode=walking';
                            ?>
                            <a
                                href="<?= htmlspecialchars($navigationUrl, ENT_QUOTES, 'UTF-8') ?>"
                                class="btn-primary"
                                target="_blank"
                                rel="noopener noreferrer"
                            ><?= htmlspecialchars($t('home.navigate'), ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                            <span class="place-card__unavailable"><?= htmlspecialchars($t('home.no_coordinates'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <a class="icon-link" href="/places/<?= (int)$place->getId() ?>">
                            <?= htmlspecialchars($t('home.details'), ENT_QUOTES, 'UTF-8') ?>
                            <?php $uiIconName = 'arrow-right'; include __DIR__ . '/shared/icon.html.php'; ?>
                        </a>
                    </footer>
                </article>
            <?php endforeach; ?>

            <?php if ($featuredPlaces === []): ?>
                <p class="places-empty"><?= htmlspecialchars($t('home.no_places'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <article class="place-card place-card--contribute">
                <h3><?= htmlspecialchars($t('home.hidden_oasis'), ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($t('home.help_find_peace'), ENT_QUOTES, 'UTF-8') ?></p>
                <a href="/places/add" class="btn-primary icon-link">
                    <?php $uiIconName = 'plus'; include __DIR__ . '/shared/icon.html.php'; ?>
                    <?= htmlspecialchars($t('home.register_new_place'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </article>
        </aside>
    </div>
</div>
