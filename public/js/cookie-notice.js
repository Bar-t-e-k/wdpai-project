(() => {
    const notice = document.getElementById('cookie-notice');
    const dismissButton = document.getElementById('cookie-notice-dismiss');
    const status = document.getElementById('cookie-notice-status');

    if (
        !(notice instanceof HTMLElement)
        || !(dismissButton instanceof HTMLButtonElement)
        || !(status instanceof HTMLElement)
    ) {
        return;
    }

    const storageKey = 'cookie-notice-dismissed';
    let storageAvailable = true;

    try {
        if (window.localStorage.getItem(storageKey) === '1') {
            notice.hidden = true;
        }
    } catch {
        storageAvailable = false;
    }

    dismissButton.addEventListener('click', () => {
        try {
            window.localStorage.setItem(storageKey, '1');
            storageAvailable = true;
        } catch {
            storageAvailable = false;
        }

        notice.hidden = true;
        if (!storageAvailable) {
            status.textContent = notice.dataset.storageError;
            status.hidden = false;
        }
    });
})();
