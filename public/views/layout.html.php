<!doctype html>
<html lang="<?= htmlspecialchars($locale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Radar Ciszy', ENT_QUOTES, 'UTF-8') ?></title>
    <script>
    (function () {
        const storageKey = 'theme';
        let savedTheme = null;

        try {
            savedTheme = localStorage.getItem(storageKey);
        } catch (error) {
            savedTheme = null;
        }

        const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
        const systemPrefersDark = window.matchMedia(
            '(prefers-color-scheme: dark)'
        ).matches;

        document.documentElement.dataset.theme = hasSavedTheme
            ? savedTheme
            : (systemPrefersDark ? 'dark' : 'light');
    })();
</script>

    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/cookie-notice.css">
    <?php foreach ($stylesheets ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <?php foreach ($externalStylesheets ?? [] as $stylesheet): ?>
        <link
            rel="stylesheet"
            href="<?= htmlspecialchars($stylesheet['href'], ENT_QUOTES, 'UTF-8') ?>"
            integrity="<?= htmlspecialchars($stylesheet['integrity'], ENT_QUOTES, 'UTF-8') ?>"
            crossorigin="anonymous"
        >
    <?php endforeach; ?>
    <script src="/js/theme.js" defer></script>
    <script src="/js/navigation.js" defer></script>
    <script src="/js/cookie-notice.js" defer></script>
    <?php foreach ($externalScripts ?? [] as $script): ?>
        <script
            src="<?= htmlspecialchars($script['src'], ENT_QUOTES, 'UTF-8') ?>"
            integrity="<?= htmlspecialchars($script['integrity'], ENT_QUOTES, 'UTF-8') ?>"
            crossorigin="anonymous"
            defer
        ></script>
    <?php endforeach; ?>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= htmlspecialchars($t('layout.skip'), ENT_QUOTES, 'UTF-8') ?></a>
    <div class="app-shell">
    <button
        class="theme-toggle"
        type="button"
        aria-label="<?= htmlspecialchars($t('theme.toggle'), ENT_QUOTES, 'UTF-8') ?>"
        aria-pressed="false"
        title="<?= htmlspecialchars($t('theme.toggle'), ENT_QUOTES, 'UTF-8') ?>"
    > 
        <span class="theme-toggle__icon" aria-hidden="true">🌙</span>
    </button>
    <?php include __DIR__ . '/shared/header.html.php'; ?>

    <main class="app-main" id="main-content" tabindex="-1">
        <?= $content ?>
    </main>

    <footer class="app-footer">
        <div class="page app-footer__inner">
            <p>&copy; 2026 Radar Ciszy — <?= htmlspecialchars($t('footer.tagline'), ENT_QUOTES, 'UTF-8') ?></p>
            <p>
                <?= htmlspecialchars($t('footer.standard'), ENT_QUOTES, 'UTF-8') ?>
                · <a href="/privacy"><?= htmlspecialchars($t('footer.privacy'), ENT_QUOTES, 'UTF-8') ?></a>
            </p>
        </div>
    </footer>
    </div>
    <aside
        class="cookie-notice"
        id="cookie-notice"
        aria-labelledby="cookie-notice-heading"
        data-storage-error="<?= htmlspecialchars($t('cookies.storage_error'), ENT_QUOTES, 'UTF-8') ?>"
    >
        <div>
            <h2 id="cookie-notice-heading"><?= htmlspecialchars($t('cookies.heading'), ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($t('cookies.message'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="cookie-notice__actions">
            <a href="/privacy"><?= htmlspecialchars($t('cookies.policy_link'), ENT_QUOTES, 'UTF-8') ?></a>
            <button type="button" class="btn-primary" id="cookie-notice-dismiss"><?= htmlspecialchars($t('cookies.dismiss'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </aside>
    <p
        class="cookie-notice__status"
        id="cookie-notice-status"
        role="status"
        aria-live="polite"
        hidden
    ></p>
</body>
</html>
