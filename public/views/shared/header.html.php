<header class="site-header">
    <div class="page header-inner">
        <a class="logo-group" href="/" aria-label="Radar Ciszy — strona główna">
            <span class="logo-mark" aria-hidden="true"></span>
            <span class="logo-title">Radar Ciszy</span>
        </a>

        <nav class="main-nav" aria-label="Główna nawigacja">
            <button
                class="main-nav__toggle"
                type="button"
                aria-controls="main-nav-list"
                aria-expanded="false"
                aria-label="Otwórz menu"
                hidden
            >
                <span class="main-nav__toggle-icon" aria-hidden="true">☰</span>
                <span>Menu</span>
            </button>
            <ul class="main-nav__list" id="main-nav-list">
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'home' ? 'active' : '' ?>" href="/">Eksploruj</a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'places' ? 'active' : '' ?>" href="/places">Korytarze Ciszy</a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'community' ? 'active' : '' ?>" href="/community">Społeczność</a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'about' ? 'active' : '' ?>" href="/about">O projekcie</a></li>
                <li><a class="main-nav__link <?= ($activePage ?? '') === 'add-place' ? 'active' : '' ?>" href="/places/add">Decybelomierz Live</a></li>
            </ul>
        </nav>

        <div class="header-actions">
            <?php if (($_SESSION['authenticated'] ?? false) === true): ?>
                <?php if (in_array((string)($_SESSION['role'] ?? \App\Model\User::ROLE_USER), [
                    \App\Model\User::ROLE_MODERATOR,
                    \App\Model\User::ROLE_ADMIN,
                ], true)): ?>
                    <a class="header-actions__link <?= ($activePage ?? '') === 'moderation' ? 'active' : '' ?>" href="/moderation">Moderacja</a>
                <?php endif; ?>
                <a href="/places/add" class="btn-primary header-actions__primary">+ Zarejestruj obiekt</a>
                <form action="/logout" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="header-actions__link header-actions__logout" type="submit">Wyloguj</button>
                </form>
            <?php else: ?>
                <a href="/login" class="btn-primary header-actions__primary">Zaloguj</a>
                <a class="header-actions__link" href="/register">Rejestracja</a>
            <?php endif; ?>
        </div>
    </div>
</header>
