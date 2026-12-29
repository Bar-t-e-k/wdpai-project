<div class="page hero">
        <h1><?= htmlspecialchars($t('add_place.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <section class="surface-card">
            <h2><?= htmlspecialchars($t('add_place.measure_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($t('add_place.noise_limit'), ENT_QUOTES, 'UTF-8') ?> <strong><?= (int)$maxAllowedNoise ?> dB</strong></p>
            
            <p><button type="button" id="start-mic"><?= htmlspecialchars($t('add_place.start_measurement'), ENT_QUOTES, 'UTF-8') ?></button></p>
            <p><meter id="noise-meter" aria-label="<?= htmlspecialchars($t('add_place.meter_label'), ENT_QUOTES, 'UTF-8') ?>" min="0" max="100" low="35" high="55" optimum="25" value="0">0 dB</meter></p>
            <output id="noise-value"><?= htmlspecialchars($t('add_place.start_prompt'), ENT_QUOTES, 'UTF-8') ?></output>
        </section>

        <section class="surface-card">
            <h2><?= htmlspecialchars($t('add_place.form_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <form action="/places/add" method="POST">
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
                    <label for="noise-db"><?= htmlspecialchars($t('add_place.noise'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <input class="form-control-full" type="number" id="noise-db" name="noise_db" min="20" max="100" required value="<?= (int)($_POST['noise_db'] ?? 35) ?>">
                </p>

                <p>
                    <label for="description"><?= htmlspecialchars($t('add_place.description'), ENT_QUOTES, 'UTF-8') ?></label><br>
                    <textarea class="form-control-full" id="description" name="description" rows="4" placeholder="<?= htmlspecialchars($t('add_place.description_placeholder'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($submitted['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </p>

                <button type="submit"><?= htmlspecialchars($t('add_place.submit'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
        </section>
</div>