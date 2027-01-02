<div class="my-places-page">
    <header class="places-heading">
        <div>
            <span class="places-eyebrow"><?= htmlspecialchars($t('places.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('places.mine_page_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="my-places-intro"><?= htmlspecialchars($t('places.mine_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <section class="my-places-list" aria-label="<?= htmlspecialchars($t('places.mine_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($ownedPlaces === []): ?>
            <div class="my-places-empty">
                <h2><?= htmlspecialchars($t('places.mine_empty'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('places.mine_empty_help'), ENT_QUOTES, 'UTF-8') ?></p>
                <a class="btn-primary icon-link" href="/places/add">
                    <?php $uiIconName = 'plus'; include __DIR__ . '/shared/icon.html.php'; ?>
                    <?= htmlspecialchars($t('home.register_new_place'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($ownedPlaces as $place): ?>
                <article class="my-place-card<?= $place['photoId'] !== null ? ' my-place-card--has-photo' : '' ?>">
                    <?php if ($place['photoId'] !== null): ?>
                        <img
                            class="my-place-card__photo"
                            src="/places/<?= (int)$place['id'] ?>/photos/<?= (int)$place['photoId'] ?>"
                            alt="<?= htmlspecialchars($t('place.photo_alt', [
                                'name' => $place['name'],
                                'number' => '1',
                            ]), ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                        >
                    <?php endif; ?>
                    <div class="my-place-card__content">
                        <div class="my-place-card__heading">
                            <div>
                                <span class="my-place-card__category"><?= htmlspecialchars($place['category'], ENT_QUOTES, 'UTF-8') ?></span>
                                <h2><?= htmlspecialchars($place['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                            </div>
                            <span class="my-place-status my-place-status--<?= htmlspecialchars($place['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($t('places.status_' . $place['status']), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <p class="my-place-card__location"><?= htmlspecialchars($place['location'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="my-place-card__noise">
                            <strong><?= (int)$place['noiseDb'] ?> dB</strong>
                            <span><?= htmlspecialchars($t('places.noise'), ENT_QUOTES, 'UTF-8') ?></span>
                        </p>
                        <?php if ($place['status'] === 'approved'): ?>
                            <p class="my-place-card__hint"><?= htmlspecialchars($t('places.manage_photos_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            <a class="btn-primary" href="/places/<?= (int)$place['id'] ?>#place-photos"><?= htmlspecialchars($t('places.manage_place'), ENT_QUOTES, 'UTF-8') ?></a>
                        <?php elseif ($place['status'] === 'pending'): ?>
                            <p class="my-place-card__hint"><?= htmlspecialchars($t('places.status_pending_help'), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php else: ?>
                            <p class="my-place-card__hint"><?= htmlspecialchars($t('places.status_rejected_help'), ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <time datetime="<?= htmlspecialchars($place['updatedAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($t('places.last_updated', ['date' => $place['updatedLabel']]), ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
