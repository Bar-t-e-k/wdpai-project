<div class="places-page">
    <header class="places-heading">
        <div>
            <span class="places-eyebrow"><?= htmlspecialchars($t('places.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
    </header>

    <form class="places-search" action="/places" method="GET">
        <label class="places-search__query" for="search">
            <span><?= htmlspecialchars($t('places.search'), ENT_QUOTES, 'UTF-8') ?></span>
            <input
                type="search"
                id="search"
                name="search"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="<?= htmlspecialchars($t('places.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
            >
        </label>

        <label for="category">
            <span><?= htmlspecialchars($t('places.category'), ENT_QUOTES, 'UTF-8') ?></span>
            <select id="category" name="category">
                <option value="" <?= $category === '' ? 'selected' : '' ?>><?= htmlspecialchars($t('places.all_categories'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="park" <?= $category === 'park' ? 'selected' : '' ?>><?= htmlspecialchars($t('category.park'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="cafe" <?= $category === 'cafe' ? 'selected' : '' ?>><?= htmlspecialchars($t('category.cafe'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="library" <?= $category === 'library' ? 'selected' : '' ?>><?= htmlspecialchars($t('category.library'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="other" <?= $category === 'other' ? 'selected' : '' ?>><?= htmlspecialchars($t('category.other'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>
        </label>

        <label for="max-noise">
            <span><?= htmlspecialchars($t('places.max_noise'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="places-search__range">
                <input type="range" id="max-noise" name="max_noise" min="20" max="60" value="<?= (int)$maxNoise ?>">
                <output for="max-noise"><?= (int)$maxNoise ?> dB</output>
            </div>
        </label>

        <label for="place-sort">
            <span><?= htmlspecialchars($t('places.sort'), ENT_QUOTES, 'UTF-8') ?></span>
            <select id="place-sort" name="sort">
                <option value="noise_asc" <?= $sort === 'noise_asc' ? 'selected' : '' ?>><?= htmlspecialchars($t('places.sort_quietest'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="noise_desc" <?= $sort === 'noise_desc' ? 'selected' : '' ?>><?= htmlspecialchars($t('places.sort_loudest'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>><?= htmlspecialchars($t('places.sort_name'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>
        </label>

        <button class="btn-primary places-search__submit" type="submit"><?= htmlspecialchars($t('places.apply_filters'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>

    <section class="places-results" aria-label="<?= htmlspecialchars($t('places.results_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <header class="places-results__header">
            <div>
                <h2><?= htmlspecialchars($t('places.results_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                <?php
                $placeCount = count($placesList);
                $matchesKey = $placeCount === 1
                    ? 'places.matches_one'
                    : (
                        $locale === 'pl'
                        && $placeCount % 10 >= 2
                        && $placeCount % 10 <= 4
                        && !in_array($placeCount % 100, [12, 13, 14], true)
                            ? 'places.matches_few'
                            : 'places.matches_many'
                    );
                ?>
                <p><?= htmlspecialchars($t($matchesKey, ['count' => $placeCount]), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="places-view-toggle" role="group" aria-label="<?= htmlspecialchars($t('places.view_mode'), ENT_QUOTES, 'UTF-8') ?>">
                <span class="active" aria-current="true"><?= htmlspecialchars($t('places.list'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </header>

        <form class="places-layout" action="/places" method="GET">
            <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="category" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="max_noise" value="<?= (int)$maxNoise ?>">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <div class="places-list">
                <?php foreach ($placesList as $place): ?>
                    <article class="place-result">
                        <?php if ($place['photoId'] !== null): ?>
                            <img
                                class="place-result__photo"
                                src="/places/<?= (int)$place['id'] ?>/photos/<?= (int)$place['photoId'] ?>"
                                alt="<?= htmlspecialchars($t('place.photo_alt', [
                                    'name' => $place['name'],
                                    'number' => '1',
                                ]), ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                            >
                        <?php endif; ?>
                        <div class="place-result__main">
                            <div class="place-result__head">
                                <span class="tag <?= (int)$place['noiseDb'] <= 30 ? 'tag-cyan' : '' ?>">
                                    <?= (int)$place['noiseDb'] ?> dB
                                </span>
                                <span class="place-result__category"><?= htmlspecialchars($place['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <h3><?= htmlspecialchars($place['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p><?= htmlspecialchars($place['location'], ENT_QUOTES, 'UTF-8') ?></p>

                            <dl class="place-result__metrics">
                                <div>
                                    <dt><?= htmlspecialchars($t('places.light'), ENT_QUOTES, 'UTF-8') ?></dt>
                                    <dd><?= htmlspecialchars($place['light'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                                <div>
                                    <dt><?= htmlspecialchars($t('places.crowd'), ENT_QUOTES, 'UTF-8') ?></dt>
                                    <dd><?= htmlspecialchars($place['crowd'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                            </dl>
                        </div>

                        <footer class="place-result__footer">
                            <label>
                                <input
                                    type="checkbox"
                                    name="compare[]"
                                    value="<?= (int)$place['id'] ?>"
                                    <?= in_array((int)$place['id'], $selectedComparisonIds, true) ? 'checked' : '' ?>
                                >
                                <?= htmlspecialchars($t('places.add_to_compare'), ENT_QUOTES, 'UTF-8') ?>
                            </label>
                            <a class="icon-link" href="/places/<?= (int)$place['id'] ?>">
                                <?= htmlspecialchars($t('places.view_details'), ENT_QUOTES, 'UTF-8') ?>
                                <?php $uiIconName = 'arrow-right'; include __DIR__ . '/shared/icon.html.php'; ?>
                            </a>
                        </footer>
                    </article>
                <?php endforeach; ?>

                <?php if ($placesList === []): ?>
                    <p class="places-empty"><?= htmlspecialchars($t('places.empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <aside class="places-compare" aria-label="<?= htmlspecialchars($t('places.comparison'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="places-compare__heading">
                    <h2><?= htmlspecialchars($t('places.comparison'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <span><?= htmlspecialchars($t('places.place_count', ['count' => count($comparisonPlaces)]), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('places.compare_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                <?php if (count($comparisonPlaces) < 2): ?>
                    <p><?= htmlspecialchars($t('places.compare_help'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <div class="places-compare__table-wrap">
                        <table class="places-compare__table">
                            <caption><?= htmlspecialchars($t('places.comparison'), ENT_QUOTES, 'UTF-8') ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col"><?= htmlspecialchars($t('places.metric'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <th scope="col"><?= htmlspecialchars($place->getName(), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('places.noise'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= (int)$place->getNoiseDb() ?> dB</td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('places.category'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($t('category.' . $place->getCategoryKey()), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('places.light'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getLight(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('places.crowd'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getCrowd(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('place.scents'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getScent(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('place.quiet_hours'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getQuietHours(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('place.index'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getSensoryScore(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($t('places.location'), ENT_QUOTES, 'UTF-8') ?></th>
                                    <?php foreach ($comparisonPlaces as $place): ?>
                                        <td><?= htmlspecialchars($place->getLocation(), ENT_QUOTES, 'UTF-8') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <ul class="places-compare__map-links">
                        <?php foreach ($comparisonPlaces as $place): ?>
                            <?php if ($place->getLatitude() !== null && $place->getLongitude() !== null): ?>
                                <li>
                                    <a href="/?place_id=<?= (int)$place->getId() ?>">
                                        <?= htmlspecialchars($t('places.open_on_map', ['name' => $place->getName()]), ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>
        </div>
        </form>
    </section>
</div>