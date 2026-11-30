'use strict';

(function () {
    const header = document.querySelector('.site-header');
    if (!header) return;

    const updateHeaderSpace = () => {
        const height = Math.ceil(header.getBoundingClientRect().height);
        document.documentElement.style.setProperty('--site-header-height', `${height}px`);
    };

    updateHeaderSpace();
    new ResizeObserver(updateHeaderSpace).observe(header);

    const notificationMenu = document.querySelector('.notification-menu[data-unread-url]');
    if (!notificationMenu) return;

    const notificationItems = notificationMenu.querySelector('[data-notification-items]');
    const notificationLoading = notificationMenu.querySelector('[data-notification-loading]');
    const notificationError = notificationMenu.querySelector('[data-notification-error]');
    const notificationCount = notificationMenu.querySelector('[data-notification-count]');
    const notificationReadForm = notificationMenu.querySelector('[data-notification-read-form]');
    const notificationReadIds = notificationMenu.querySelector('[data-notification-read-ids]');

    function renderNotifications(notifications) {
        notificationItems.replaceChildren();
        notificationReadIds.replaceChildren();
        if (notifications.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'notification-empty';
            emptyMessage.textContent = 'Brak nowych powiadomień.';
            notificationItems.appendChild(emptyMessage);
            notificationReadForm.hidden = true;
            return;
        }

        notifications.forEach(notification => {
            const item = document.createElement('article');
            item.className = 'notification-item';
            const message = document.createElement('span');
            message.className = 'notification-message';
            message.textContent = notification.message;
            const time = document.createElement('time');
            time.dateTime = notification.createdAt;
            time.textContent = notification.createdAtLabel;
            item.append(message, time);
            notificationItems.appendChild(item);

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'notification_ids[]';
            idInput.value = String(notification.id);
            notificationReadIds.appendChild(idInput);
        });
        notificationReadForm.hidden = false;
    }

    async function loadNotifications() {
        notificationLoading.hidden = false;
        notificationError.hidden = true;
        try {
            const response = await fetch(notificationMenu.dataset.unreadUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' },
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
            notificationCount.textContent = result.count > 99 ? '99+' : String(result.count);
            notificationCount.hidden = result.count === 0;
        } catch (error) {
            notificationError.textContent = error instanceof Error
                ? `Nie udało się pobrać powiadomień: ${error.message}`
                : 'Nie udało się pobrać powiadomień.';
            notificationError.hidden = false;
        } finally {
            notificationLoading.hidden = true;
        }
    }

    notificationMenu.addEventListener('toggle', () => {
        if (notificationMenu.open) loadNotifications();
    });
})();
