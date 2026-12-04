/**
 * Nagłówek strony: zmienna CSS z jego wysokością oraz lista powiadomień pobierana przez Fetch API.
 */

/** --site-header-height pozwala w CSS odsunąć treść od nagłówka; ResizeObserver aktualizuje ją przy zmianie wysokości. */
function initHeaderHeight(header) {
    const updateHeaderSpace = () => {
        const height = Math.ceil(header.getBoundingClientRect().height);
        document.documentElement.style.setProperty('--site-header-height', `${height}px`);
    };

    updateHeaderSpace();
    new ResizeObserver(updateHeaderSpace).observe(header);
}

/** Menu powiadomień: po każdym otwarciu pobiera nieprzeczytane powiadomienia z endpointu JSON. */
function initNotificationMenu(menu) {
    const items = menu.querySelector('[data-notification-items]');
    const loading = menu.querySelector('[data-notification-loading]');
    const error = menu.querySelector('[data-notification-error]');
    const count = menu.querySelector('[data-notification-count]');
    const readForm = menu.querySelector('[data-notification-read-form]');
    const readIds = menu.querySelector('[data-notification-read-ids]');

    function notificationItem(notification) {
        const item = document.createElement('div');
        item.className = 'notification-item';
        const message = document.createElement('span');
        message.className = 'notification-message';
        // textContent: treść powiadomienia trafia do strony jako tekst, nie jako HTML.
        message.textContent = notification.message;
        const time = document.createElement('time');
        time.dateTime = notification.createdAt;
        time.textContent = notification.createdAtLabel;
        item.append(message, time);

        return item;
    }

    /** Ukryte pola z identyfikatorami dla formularza „oznacz jako przeczytane”. */
    function readIdInput(notification) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'notification_ids[]';
        input.value = String(notification.id);

        return input;
    }

    function renderNotifications(notifications) {
        items.replaceChildren();
        readIds.replaceChildren();
        readForm.hidden = notifications.length === 0;
        if (notifications.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'notification-empty';
            emptyMessage.textContent = 'Brak nowych powiadomień.';
            items.appendChild(emptyMessage);
            return;
        }

        items.append(...notifications.map(notificationItem));
        readIds.append(...notifications.map(readIdInput));
    }

    function renderCount(unreadCount) {
        count.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
        count.hidden = unreadCount === 0;
    }

    async function loadNotifications() {
        loading.hidden = false;
        error.hidden = true;
        try {
            const response = await fetch(menu.dataset.unreadUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {Accept: 'application/json'},
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('Serwer zwrócił nieprawidłową odpowiedź.');
            }
            if (!response.ok) throw new Error(result.error || `Błąd HTTP ${response.status}.`);
            if (!Array.isArray(result.notifications) || !Number.isInteger(result.count)) {
                throw new Error('Serwer zwrócił nieprawidłowe dane powiadomień.');
            }

            renderNotifications(result.notifications);
            renderCount(result.count);
        } catch (exception) {
            error.textContent = exception instanceof Error
                ? `Nie udało się pobrać powiadomień: ${exception.message}`
                : 'Nie udało się pobrać powiadomień.';
            error.hidden = false;
        } finally {
            loading.hidden = true;
        }
    }

    menu.addEventListener('toggle', () => {
        if (menu.open) loadNotifications();
    });
}

function initSiteHeader() {
    const header = document.querySelector('.site-header');
    if (!header) return;

    initHeaderHeight(header);
    const notificationMenu = header.querySelector('.notification-menu[data-unread-url]');
    if (notificationMenu) initNotificationMenu(notificationMenu);
}

initSiteHeader();
