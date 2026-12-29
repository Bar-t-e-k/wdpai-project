<div class="page hero">
    <h1><?= htmlspecialchars($t('community.new_post_title'), ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= htmlspecialchars($t('community.post_review_notice'), ENT_QUOTES, 'UTF-8') ?></p>
    <section class="surface-card">
        <form action="/community/posts" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php include __DIR__ . '/shared/form-error.html.php'; ?>

            <p>
                <label for="community-category"><?= htmlspecialchars($t('community.category'), ENT_QUOTES, 'UTF-8') ?></label><br>
                <select class="form-control-full" id="community-category" name="category_id" required>
                    <option value=""><?= htmlspecialchars($t('community.choose_category'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['id'] ?>" <?= (string)$category['id'] === $submitted['categoryId'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['label'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="community-title"><?= htmlspecialchars($t('community.title'), ENT_QUOTES, 'UTF-8') ?></label><br>
                <input
                    class="form-control-full"
                    type="text"
                    id="community-title"
                    name="title"
                    maxlength="180"
                    required
                    value="<?= htmlspecialchars($submitted['title'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </p>

            <p>
                <label for="community-body"><?= htmlspecialchars($t('community.post_body'), ENT_QUOTES, 'UTF-8') ?></label><br>
                <textarea
                    class="form-control-full"
                    id="community-body"
                    name="body"
                    rows="8"
                    maxlength="20000"
                    required
                ><?= htmlspecialchars($submitted['body'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </p>

            <p class="form-actions">
                <a class="btn-secondary" href="/community"><?= htmlspecialchars($t('community.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('community.submit_post'), ENT_QUOTES, 'UTF-8') ?></button>
            </p>
        </form>
    </section>
</div>
