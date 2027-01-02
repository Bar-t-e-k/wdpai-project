<header class="site-header">
    <div class="page header-inner">
        <a class="logo-group" href="/" aria-label="<?= htmlspecialchars($t('nav.home_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="logo-mark" aria-hidden="true"></span>
            <span class="logo-title">Radar Ciszy</span>
        </a>

        <form class="header-search" action="/places" method="GET" role="search">
            <label class="visually-hidden" for="header-place-search"><?= htmlspecialchars($t('nav.search_label'), ENT_QUOTES, 'UTF-8') ?></label>
            <svg class="ui-icon header-search__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 4.5 4.5"></path>
            </svg>
            <input
                type="search"
                id="header-place-search"
                name="search"
                placeholder="<?= htmlspecialchars($t('nav.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
            >
        </form>

        <nav class="main-nav" aria-label="<?= htmlspecialchars($t('nav.main_aria'), ENT_QUOTES, 'UTF-8') ?>">
            <button
                class="main-nav__toggle"
                type="button"
                aria-controls="main-nav-list"
                aria-expanded="false"
                aria-label="<?= htmlspecialchars($t('nav.open_menu'), ENT_QUOTES, 'UTF-8') ?>"
                data-label-open="<?= htmlspecialchars($t('nav.open_menu'), ENT_QUOTES, 'UTF-8') ?>"
                data-label-close="<?= htmlspecialchars($t('nav.close_menu'), ENT_QUOTES, 'UTF-8') ?>"
                hidden
            >
                <svg class="ui-icon main-nav__toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
                <span><?= htmlspecialchars($t('nav.menu'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <ul class="main-nav__list" id="main-nav-list">
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'home' ? 'active' : '' ?>" href="/"><?= htmlspecialchars($t('nav.explore'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'places' ? 'active' : '' ?>" href="/places"><?= htmlspecialchars($t('nav.places'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php if (($_SESSION['authenticated'] ?? false) === true): ?>
                    <li><a class="main-nav__link <?= ($activePage ?? '') === 'my-places' ? 'active' : '' ?>" href="/places/mine"><?= htmlspecialchars($t('nav.my_places'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <?php endif; ?>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'community' ? 'active' : '' ?>" href="/community"><?= htmlspecialchars($t('nav.community'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'about' ? 'active' : '' ?>" href="/about"><?= htmlspecialchars($t('nav.about'), ENT_QUOTES, 'UTF-8') ?></a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'add-place' ? 'active' : '' ?>" href="/places/add"><?= htmlspecialchars($t('nav.measure'), ENT_QUOTES, 'UTF-8') ?></a></li>
            </ul>
        </nav>

        <button
            class="theme-toggle"
            type="button"
            aria-label="<?= htmlspecialchars($t('theme.toggle'), ENT_QUOTES, 'UTF-8') ?>"
            aria-pressed="false"
            title="<?= htmlspecialchars($t('theme.toggle'), ENT_QUOTES, 'UTF-8') ?>"
        >
            <svg class="ui-icon theme-toggle__icon theme-toggle__icon--dark" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M20.2 15.4A8.5 8.5 0 0 1 8.6 3.8 8.5 8.5 0 1 0 20.2 15.4Z"></path>
            </svg>
            <svg class="ui-icon theme-toggle__icon theme-toggle__icon--light" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
            </svg>
        </button>

        <div class="header-actions">
            <?php if (($_SESSION['authenticated'] ?? false) === true): ?>
                <?php if (in_array((string)($_SESSION['role'] ?? \App\Model\User::ROLE_USER), [
                    \App\Model\User::ROLE_MODERATOR,
                    \App\Model\User::ROLE_ADMIN,
                ], true)): ?>
                    <a class="header-actions__link <?= ($activePage ?? '') === 'moderation' ? 'active' : '' ?>" href="/moderation"><?= htmlspecialchars($t('nav.moderation'), ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
                <a href="/places/add" class="btn-primary header-actions__primary icon-link">
                    <?php $uiIconName = 'plus'; include __DIR__ . '/icon.html.php'; ?>
                    <?= htmlspecialchars($t('nav.register_place'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <form action="/logout" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="header-actions__link header-actions__logout" type="submit"><?= htmlspecialchars($t('nav.logout'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            <?php else: ?>
                <a href="/login" class="btn-primary header-actions__primary"><?= htmlspecialchars($t('nav.login'), ENT_QUOTES, 'UTF-8') ?></a>
                <a class="header-actions__link" href="/register"><?= htmlspecialchars($t('nav.register'), ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
            <div class="language-switch" role="group" aria-label="<?= htmlspecialchars($t('language.label'), ENT_QUOTES, 'UTF-8') ?>">
                <?php foreach (['pl' => 'language.polish', 'en' => 'language.english'] as $language => $labelKey): ?>
                    <a
                        href="<?= htmlspecialchars($languageUrls[$language], ENT_QUOTES, 'UTF-8') ?>"
                        hreflang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"
                        lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="<?= htmlspecialchars($t($labelKey), ENT_QUOTES, 'UTF-8') ?>"
                        <?= $locale === $language ? 'aria-current="true"' : '' ?>
                    ><?= strtoupper($language) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</header>
