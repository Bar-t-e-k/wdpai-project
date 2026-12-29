<div class="community-page">
    <header class="community-heading">
        <div>
            <span class="community-eyebrow"><?= htmlspecialchars($t('knowledge.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('knowledge.new_article_title'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('knowledge.author_publishing_notice'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <section class="community-form-card">
        <form action="/knowledge/articles" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php include __DIR__ . '/shared/form-error.html.php'; ?>

            <p>
                <label for="knowledge-category"><?= htmlspecialchars($t('knowledge.category'), ENT_QUOTES, 'UTF-8') ?></label>
                <select class="form-control-full" id="knowledge-category" name="category_id" required>
                    <option value=""><?= htmlspecialchars($t('knowledge.choose_category'), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === $submitted['categoryId'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['label'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="knowledge-title"><?= htmlspecialchars($t('knowledge.title'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    class="form-control-full"
                    type="text"
                    id="knowledge-title"
                    name="title"
                    maxlength="180"
                    required
                    value="<?= htmlspecialchars($submitted['title'], ENT_QUOTES, 'UTF-8') ?>"
                >
            </p>

            <p>
                <label for="knowledge-summary"><?= htmlspecialchars($t('knowledge.summary'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea
                    class="form-control-full"
                    id="knowledge-summary"
                    name="summary"
                    rows="3"
                    maxlength="500"
                    required
                ><?= htmlspecialchars($submitted['summary'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </p>

            <p>
                <label for="knowledge-body"><?= htmlspecialchars($t('knowledge.body'), ENT_QUOTES, 'UTF-8') ?></label>
                <textarea
                    class="form-control-full"
                    id="knowledge-body"
                    name="body"
                    rows="12"
                    maxlength="30000"
                    required
                ><?= htmlspecialchars($submitted['body'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </p>

            <p class="knowledge-form-actions">
                <a class="btn-secondary" href="/knowledge"><?= htmlspecialchars($t('community.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('knowledge.publish_article'), ENT_QUOTES, 'UTF-8') ?></button>
            </p>
        </form>
    </section>
</div>
