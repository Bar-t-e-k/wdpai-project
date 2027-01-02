<div class="place-detail-page">
    <nav class="place-breadcrumb" aria-label="<?= htmlspecialchars($t('place.breadcrumb_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <a href="/places"><?= htmlspecialchars($t('place.catalog'), ENT_QUOTES, 'UTF-8') ?></a>
        <svg class="ui-icon place-breadcrumb__separator" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="m9 18 6-6-6-6"></path>
        </svg>
        <span><?= htmlspecialchars($placeName, ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <header class="place-detail-heading">
        <div>
            <span class="place-detail-eyebrow"><?= htmlspecialchars($placeCategory, ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($placeName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($placeLocation, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="place-detail-actions">
            <a class="btn-secondary icon-link" href="/places">
                <?php $uiIconName = 'arrow-left'; include __DIR__ . '/shared/icon.html.php'; ?>
                <?= htmlspecialchars($t('place.back'), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <?php if ($navigationUrl !== null): ?>
                <a class="btn-primary" href="<?= htmlspecialchars($navigationUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <?= htmlspecialchars($t('place.navigate'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php else: ?>
                <span class="place-detail-note"><?= htmlspecialchars($t('home.no_coordinates'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    </header>

    <div class="place-detail-layout">
        <section class="place-detail-main" aria-label="<?= htmlspecialchars($t('place.details_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($placePhotos !== [] || $canUploadPhotos): ?>
                <section class="place-detail-card place-photo-section" id="place-photos" aria-labelledby="place-photos-heading">
                    <div class="place-detail-card__heading">
                        <div>
                            <span class="place-detail-eyebrow"><?= htmlspecialchars($t('place.photos_eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 id="place-photos-heading"><?= htmlspecialchars($t('place.photos_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                        </div>
                    </div>
                    <?php if ($photoNotice !== null): ?>
                        <p class="form-notice" role="status"><?= htmlspecialchars($photoNotice, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($photoError !== null): ?>
                        <p class="form-error" role="alert"><?= htmlspecialchars($photoError, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($placePhotos !== []): ?>
                        <div class="place-photo-gallery">
                            <?php foreach ($placePhotos as $index => $photo): ?>
                                <img
                                    src="/places/<?= (int)$placeId ?>/photos/<?= (int)$photo['id'] ?>"
                                    alt="<?= htmlspecialchars($t('place.photo_alt', [
                                        'name' => $placeName,
                                        'number' => (string)($index + 1),
                                    ]), ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($canUploadPhotos): ?>
                        <?php if ($placePhotoCount < $maxPhotoCount): ?>
                            <form class="place-photo-upload" action="/places/<?= (int)$placeId ?>/photos" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <label for="add-place-photos"><?= htmlspecialchars($t('place.photos_upload_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <input
                                    class="form-control-full"
                                    type="file"
                                    id="add-place-photos"
                                    name="photos[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    required
                                    aria-describedby="add-place-photos-help add-place-photos-remaining"
                                >
                                <small id="add-place-photos-help"><?= htmlspecialchars($t('place.photos_upload_help'), ENT_QUOTES, 'UTF-8') ?></small>
                                <small id="add-place-photos-remaining"><?= htmlspecialchars($t('place.photos_remaining_help', [
                                    'count' => (string)max(0, $maxPhotoCount - $placePhotoCount),
                                ]), ENT_QUOTES, 'UTF-8') ?></small>
                                <small><?= htmlspecialchars($t(
                                    $canManagePhotos
                                        ? 'place.photos_owner_notice'
                                        : 'place.photos_review_notice',
                                ), ENT_QUOTES, 'UTF-8') ?></small>
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('place.photos_upload_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        <?php else: ?>
                            <p class="place-detail-note"><?= htmlspecialchars($t('place.photos_limit_reached'), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="place-detail-note">
                            <a href="/login"><?= htmlspecialchars($t('place.photos_login_to_upload'), ENT_QUOTES, 'UTF-8') ?></a>
                        </p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="place-detail-card" aria-labelledby="sensory-heading">
                <div class="place-detail-card__heading">
                    <div>
                        <span class="place-detail-eyebrow"><?= htmlspecialchars($t('place.sensory_index'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="sensory-heading"><?= htmlspecialchars($t('place.conditions'), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <span class="sensory-score"><?= htmlspecialchars($sensoryScore, ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <dl class="place-detail-metrics">
                    <div>
                        <dt><?= htmlspecialchars($t('place.noise'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><strong><?= (int)$noiseLevel ?></strong> dB</dd>
                    </div>
                    <div>
                        <dt><?= htmlspecialchars($t('place.lighting'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars($placeLight, ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt><?= htmlspecialchars($t('places.crowd'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars($placeCrowd, ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                    <div>
                        <dt><?= htmlspecialchars($t('place.scents'), ENT_QUOTES, 'UTF-8') ?></dt>
                        <dd><?= htmlspecialchars($placeScent, ENT_QUOTES, 'UTF-8') ?></dd>
                    </div>
                </dl>
            </section>

            <?php if ($placeDescription !== ''): ?>
                <section class="place-detail-card" aria-labelledby="place-description-heading">
                    <h2 id="place-description-heading"><?= htmlspecialchars($t('place.description'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= nl2br(htmlspecialchars($placeDescription, ENT_QUOTES, 'UTF-8')) ?></p>
                </section>
            <?php endif; ?>

            <section class="place-detail-card" aria-labelledby="noise-chart-heading">
                <div class="place-detail-card__heading">
                    <div>
                        <span class="place-detail-eyebrow"><?= htmlspecialchars($t('place.recent_measurements'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="noise-chart-heading"><?= htmlspecialchars($t('place.noise_distribution'), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                    <span class="place-detail-verified"><?= htmlspecialchars($t('place.verification', ['date' => $lastUpdated]), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <p id="noise-chart-description" class="visually-hidden">
                    <?= htmlspecialchars($t('place.chart_description'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <ol id="noise-chart-values" class="visually-hidden">
                    <?php foreach ($noiseHistory as $index => $value): ?>
                        <li>
                            <?= htmlspecialchars($t('place.chart_measurement', [
                                'time' => sprintf('%02d:00', 8 + $index),
                                'value' => (string)(int)$value,
                            ]), ENT_QUOTES, 'UTF-8') ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <div
                    class="noise-chart"
                    role="img"
                    aria-label="<?= htmlspecialchars($t('place.chart_aria'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-describedby="noise-chart-description noise-chart-values"
                >
                    <?php foreach ($noiseHistory as $index => $value): ?>
                        <div class="noise-chart__column">
                            <?php
                            $noiseHeightClass = 'noise-height-' . max(20, min(60, (int)(ceil($value / 10) * 10)));
                            ?>
                            <span
                                class="noise-chart__bar <?= $noiseHeightClass ?>"
                                title="<?= (int)$value ?> dB"
                            ></span>
                            <?php if ($index % 2 === 0): ?>
                                <small><?= sprintf('%02d:00', 8 + $index) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="place-detail-note">
                    <?= htmlspecialchars($t('place.quiet_hours'), ENT_QUOTES, 'UTF-8') ?> <strong><?= htmlspecialchars($quietHours, ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
            </section>

            <section class="place-detail-card" aria-labelledby="reviews-heading">
                <div class="place-detail-card__heading">
                    <div>
                        <span class="place-detail-eyebrow"><?= htmlspecialchars($t('place.community'), ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="reviews-heading"><?= htmlspecialchars($t('place.reviews'), ENT_QUOTES, 'UTF-8') ?></h2>
                    </div>
                </div>
                <?php if ($placeReview['text'] !== ''): ?>
                    <article class="place-review">
                        <header>
                            <h3><?= htmlspecialchars($placeReview['author'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <time datetime="<?= htmlspecialchars($placeReview['datetime'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($placeReview['date'], ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </header>
                        <p><?= htmlspecialchars($placeReview['text'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php else: ?>
                    <p class="place-detail-note"><?= htmlspecialchars($t('place.no_reviews'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </section>
        </section>

        <aside class="place-detail-summary">
            <h2><?= htmlspecialchars($t('place.summary'), ENT_QUOTES, 'UTF-8') ?></h2>
            <div class="place-detail-summary__noise">
                <span><?= htmlspecialchars($t('place.current_level'), ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= (int)$noiseLevel ?> dB</strong>
            </div>
            <dl>
                <div><dt><?= htmlspecialchars($t('place.category'), ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($placeCategory, ENT_QUOTES, 'UTF-8') ?></dd></div>
                <div><dt><?= htmlspecialchars($t('place.index'), ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($sensoryScore, ENT_QUOTES, 'UTF-8') ?></dd></div>
                <div><dt><?= htmlspecialchars($t('place.verification', ['date' => $lastUpdated]), ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($lastUpdated, ENT_QUOTES, 'UTF-8') ?></dd></div>
            </dl>
            <a class="btn-primary place-detail-summary__action" href="/places"><?= htmlspecialchars($t('place.compare_other'), ENT_QUOTES, 'UTF-8') ?></a>
        </aside>
    </div>
</div>