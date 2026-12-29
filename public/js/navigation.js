const navigationToggle = document.querySelector('.main-nav__toggle');
const navigationList = document.querySelector('#main-nav-list');
const desktopNavigation = window.matchMedia('(min-width: 64rem)');

if (navigationToggle && navigationList) {
    function setMenuOpen(isOpen) {
        const isMobile = !desktopNavigation.matches;
        const menuIsOpen = isMobile && isOpen;

        navigationToggle.hidden = !isMobile;
        navigationToggle.setAttribute('aria-expanded', String(menuIsOpen));
        navigationToggle.setAttribute(
            'aria-label',
            menuIsOpen
                ? navigationToggle.dataset.labelClose
                : navigationToggle.dataset.labelOpen
        );
        navigationList.hidden = isMobile && !menuIsOpen;
    }

    navigationToggle.addEventListener('click', () => {
        const isOpen = navigationToggle.getAttribute('aria-expanded') === 'true';
        setMenuOpen(!isOpen);
    });

    navigationList.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('a')) {
            return;
        }

        setMenuOpen(false);
    });

    document.addEventListener('keydown', (event) => {
        const isOpen = navigationToggle.getAttribute('aria-expanded') === 'true';

        if (event.key !== 'Escape' || !isOpen) {
            return;
        }

        setMenuOpen(false);
        navigationToggle.focus();
    });

    desktopNavigation.addEventListener('change', () => setMenuOpen(false));
    setMenuOpen(false);
}
