const storageKey = 'theme';
const themeToggle = document.querySelector('.theme-toggle');
const themeIcon = themeToggle?.querySelector('.theme-toggle__icon') ?? null;

function getCurrentTheme() {
    return document.documentElement.dataset.theme === 'dark'
        ? 'dark'
        : 'light';
}

function saveTheme(theme) {
    try {
        localStorage.setItem(storageKey, theme);
    } catch (error) {
        // Motyw nadal działa w bieżącym dokumencie.
    }
}

function syncThemeToggle() {
    if (!themeToggle) {
        return;
    }

    const isDark = getCurrentTheme() === 'dark';
    themeToggle.setAttribute('aria-pressed', String(isDark));

    if (themeIcon) {
        themeIcon.textContent = isDark ? '☀' : '☾';
    }
}

function setTheme(theme, remember = true) {
    document.documentElement.dataset.theme = theme;

    if (remember) {
        saveTheme(theme);
    }

    syncThemeToggle();
}

themeToggle?.addEventListener('click', () => {
    const nextTheme = getCurrentTheme() === 'dark' ? 'light' : 'dark';
    setTheme(nextTheme);
});

syncThemeToggle();