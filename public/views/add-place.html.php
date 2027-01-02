<div class="page hero">
        <h1><?= htmlspecialchars($t('add_place.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($notice !== null): ?>
            <p class="form-notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <section
            class="surface-card decibel-meter"
            id="decibel-meter"
            aria-labelledby="noise-measure-heading"
            data-unsupported="<?= htmlspecialchars($t('add_place.meter_unsupported'), ENT_QUOTES, 'UTF-8') ?>"
            data-insecure="<?= htmlspecialchars($t('add_place.meter_insecure'), ENT_QUOTES, 'UTF-8') ?>"
            data-denied="<?= htmlspecialchars($t('add_place.meter_denied'), ENT_QUOTES, 'UTF-8') ?>"
            data-not-found="<?= htmlspecialchars($t('add_place.meter_not_found'), ENT_QUOTES, 'UTF-8') ?>"
            data-not-readable="<?= htmlspecialchars($t('add_place.meter_not_readable'), ENT_QUOTES, 'UTF-8') ?>"
            data-error="<?= htmlspecialchars($t('add_place.meter_error'), ENT_QUOTES, 'UTF-8') ?>"
            data-running="<?= htmlspecialchars($t('add_place.meter_running'), ENT_QUOTES, 'UTF-8') ?>"
            data-stopped="<?= htmlspecialchars($t('add_place.meter_stopped'), ENT_QUOTES, 'UTF-8') ?>"
            data-cleanup-error="<?= htmlspecialchars($t('add_place.meter_cleanup_error'), ENT_QUOTES, 'UTF-8') ?>"
        >
            <h2 id="noise-measure-heading"><?= htmlspecialchars($t('add_place.measure_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="decibel-meter__warning" id="noise-meter-warning"><?= htmlspecialchars($t('add_place.meter_warning'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="decibel-meter__reading">
                <meter
                    id="noise-meter"
                    aria-label="<?= htmlspecialchars($t('add_place.meter_label'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-describedby="noise-meter-warning"
                    min="-60"
                    max="0"
                    low="-45"
                    high="-20"
                    optimum="-60"
                    value="-60"
                >-60 dBFS</meter>
                <output id="noise-value" for="noise-meter">— dBFS</output>
            </div>
            <div class="decibel-meter__controls">
                <button
                    type="button"
                    id="start-mic"
                    data-start-label="<?= htmlspecialchars($t('add_place.start_measurement'), ENT_QUOTES, 'UTF-8') ?>"
                    data-restart-label="<?= htmlspecialchars($t('add_place.restart_measurement'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= htmlspecialchars($t('add_place.start_measurement'), ENT_QUOTES, 'UTF-8') ?></button>
                <button type="button" id="stop-mic" hidden><?= htmlspecialchars($t('add_place.stop_measurement'), ENT_QUOTES, 'UTF-8') ?></button>
            </div>
            <p class="decibel-meter__status" id="noise-status" role="status" aria-live="polite"><?= htmlspecialchars($t('add_place.start_prompt'), ENT_QUOTES, 'UTF-8') ?></p>
        </section>

        <section class="surface-card">
            <h2><?= htmlspecialchars($t('add_place.form_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($t('add_place.noise_limit'), ENT_QUOTES, 'UTF-8') ?> <strong><?= (int)$maxAllowedNoise ?> dB</strong></p>
            <form class="place-submission-form" action="/places/add" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php include __DIR__ . '/shared/form-error.html.php'; ?>

                <p>
                    <label for="name"><?= htmlspecialchars($t('add_place.name'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <input class="form-control-full" type="text" id="name" name="name" required value="<?= htmlspecialchars($submitted['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars($t('add_place.name_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </p>

                <p>
                    <label for="category"><?= htmlspecialchars($t('add_place.category'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <select class="form-control-full" id="category" name="category" required>
                        <option value=""><?= htmlspecialchars($t('add_place.choose_category'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="park" <?= $submitted['category'] === 'park' ? 'selected' : '' ?>><?= htmlspecialchars($t('add_place.park'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="kawiarnia" <?= $submitted['category'] === 'kawiarnia' ? 'selected' : '' ?>><?= htmlspecialchars($t('add_place.cafe'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="biblioteka" <?= $submitted['category'] === 'biblioteka' ? 'selected' : '' ?>><?= htmlspecialchars($t('add_place.library'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="inne" <?= $submitted['category'] === 'inne' ? 'selected' : '' ?>><?= htmlspecialchars($t('add_place.other'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </p>

                <p>
                    <label for="location"><?= htmlspecialchars($t('add_place.location'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <input class="form-control-full" type="text" id="location" name="location" required maxlength="200" value="<?= htmlspecialchars($submitted['location'], ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars($t('add_place.location_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                </p>

                <p id="place-picker-help"><?= htmlspecialchars($t('add_place.map_pick_help'), ENT_QUOTES, 'UTF-8') ?></p>
                <div
                    class="explore-map place-picker-map"
                    id="place-picker-map"
                    role="region"
                    aria-label="<?= htmlspecialchars($t('add_place.map_aria'), ENT_QUOTES, 'UTF-8') ?>"
                    aria-describedby="place-picker-help place-picker-status"
                    data-selected-label="<?= htmlspecialchars($t('add_place.map_selected'), ENT_QUOTES, 'UTF-8') ?>"
                    data-unavailable-message="<?= htmlspecialchars($t('home.map_unavailable'), ENT_QUOTES, 'UTF-8') ?>"
                ></div>
                <p id="place-picker-status" role="status" aria-live="polite"></p>

                <div class="place-coordinates">
                    <p>
                        <label for="latitude"><?= htmlspecialchars($t('add_place.latitude'), ENT_QUOTES, 'UTF-8') ?></label><br>
                        <input class="form-control-full" type="number" id="latitude" name="latitude" min="-90" max="90" step="any" required value="<?= htmlspecialchars($submitted['latitude'], ENT_QUOTES, 'UTF-8') ?>">
                    </p>
                    <p>
                        <label for="longitude"><?= htmlspecialchars($t('add_place.longitude'), ENT_QUOTES, 'UTF-8') ?></label><br>
                        <input class="form-control-full" type="number" id="longitude" name="longitude" min="-180" max="180" step="any" required value="<?= htmlspecialchars($submitted['longitude'], ENT_QUOTES, 'UTF-8') ?>">
                    </p>
                </div>

                <p>
                    <label for="noise-db"><?= htmlspecialchars($t('add_place.noise'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <input class="form-control-full" type="number" id="noise-db" name="noise_db" min="20" max="100" required value="<?= htmlspecialchars($submitted['noiseDb'], ENT_QUOTES, 'UTF-8') ?>">
                </p>

                <p>
                    <label for="description"><?= htmlspecialchars($t('add_place.description'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <textarea class="form-control-full" id="description" name="description" rows="4" maxlength="5000" placeholder="<?= htmlspecialchars($t('add_place.description_placeholder'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($submitted['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </p>

                <p class="place-submission-form__photos">
                    <label for="place-photos"><?= htmlspecialchars($t('place.photos_upload_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input
                        class="form-control-full"
                        type="file"
                        id="place-photos"
                        name="photos[]"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        aria-describedby="place-photos-help"
                    >
                    <small id="place-photos-help"><?= htmlspecialchars($t('place.photos_upload_help'), ENT_QUOTES, 'UTF-8') ?></small>
                </p>

                <button class="btn-primary place-submission-form__submit" type="submit">
                    <?= htmlspecialchars($t('add_place.submit'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </form>
        </section>
</div>