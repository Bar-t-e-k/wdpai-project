<div class="page hero">
    <p class="community-post__breadcrumb">
        <a class="btn-secondary icon-link" href="/community">
            <?php $uiIconName = 'arrow-left'; include __DIR__ . '/shared/icon.html.php'; ?>
            <?= htmlspecialchars($t('community.back_to_forum'), ENT_QUOTES, 'UTF-8') ?>
        </a>
    </p>
    <section class="community-form-card" aria-labelledby="incident-report-heading">
        <span class="community-eyebrow"><?= htmlspecialchars($t('community.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
        <h1 id="incident-report-heading"><?= htmlspecialchars($t('community.incident_form_title'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($t('community.incident_form_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        <form action="/community/reports" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php include __DIR__ . '/shared/form-error.html.php'; ?>

            <p>
                <label for="incident-category"><?= htmlspecialchars($t('community.incident_category_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <select class="form-control-full" id="incident-category" name="category" required>
                    <option value=""><?= htmlspecialchars($t('community.incident_choose_category'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach (['traffic', 'construction', 'business', 'other'] as $category): ?>
                        <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= $submitted['category'] === $category ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t('community.incident_category_' . $category), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="incident-location"><?= htmlspecialchars($t('community.incident_location'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    class="form-control-full"
                    id="incident-location"
                    name="location"
                    type="text"
                    maxlength="180"
                    required
                    value="<?= htmlspecialchars($submitted['location'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </p>

            <p>
                <label for="incident-description"><?= htmlspecialchars($t('community.incident_description'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea
                    class="form-control-full"
                    id="incident-description"
                    name="description"
                    rows="6"
                    maxlength="2000"
                    required
                ><?= htmlspecialchars($submitted['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </p>

            <p class="form-actions">
                <a class="btn-secondary" href="/community"><?= htmlspecialchars($t('community.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('community.incident_submit'), ENT_QUOTES, 'UTF-8') ?></button>
            </p>
        </form>
    </section>
</div>
