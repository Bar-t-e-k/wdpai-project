<div class="moderation-page">
    <header class="moderation-heading">
        <div>
            <span class="moderation-eyebrow"><?= htmlspecialchars($t('moderation.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('moderation.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('moderation.pending_places_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <?php if ($decisionNotice !== null): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($decisionNotice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="moderation-queue" aria-labelledby="moderation-queue-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-queue-heading"><?= htmlspecialchars($t('moderation.pending_places'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.pending_places_queue_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($pendingPlaces)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($pendingPlaces === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.pending_places_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($pendingPlaces as $place): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($place['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($place['submittedAtDateTime'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($place['submittedAt'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($place['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($place['location'], ENT_QUOTES, 'UTF-8') ?></p>
                    <dl class="moderation-place-details">
                        <div>
                            <dt><?= htmlspecialchars($t('place.noise'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= (int)$place['noiseDb'] ?> dB</dd>
                        </div>
                        <div>
                            <dt><?= htmlspecialchars($t('add_place.latitude'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars((string)$place['latitude'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt><?= htmlspecialchars($t('add_place.longitude'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars((string)$place['longitude'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                    <?php if ($place['description'] !== ''): ?>
                        <p class="moderation-place-description"><?= htmlspecialchars($place['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <footer>
                        <span><?= htmlspecialchars($t('moderation.place_verification'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <form action="/moderation/places/<?= (int)$place['id'] ?>/reject" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <form action="/moderation/places/<?= (int)$place['id'] ?>/approve" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_place'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
