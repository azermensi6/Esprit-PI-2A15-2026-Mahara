(() => {
    const links = document.querySelectorAll('[data-notification-link][data-count-url]');
    if (!links.length) return;

    const update = async () => {
        try {
            const response = await fetch(links[0].dataset.countUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            if (!response.ok) return;
            const data = await response.json();
            document.querySelectorAll('[data-notification-badge]').forEach((badge) => {
                badge.textContent = String(data.unread);
                badge.hidden = data.unread < 1;
            });
            links.forEach((link) => {
                link.setAttribute('aria-label', `Notifications non lues : ${data.unread}`);
            });
        } catch (_) {
            // Conserve le dernier nombre affiché si la connexion est indisponible.
        }
    };

    window.setInterval(update, 30000);
})();
