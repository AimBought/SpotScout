/**
 * Nagłówek strony: zmienna CSS z jego wysokością, menu powiadomień działające przez Fetch API,
 * zamykanie rozwijanych menu klawiszem Escape oraz ponowne wczytanie strony zalogowanego użytkownika
 * przywróconej przyciskiem Wstecz.
 */
import {renderMessage, setBusy} from './modules/action-feedback.js';
import {HttpError, INVALID_RESPONSE_ERROR, requestJson} from './modules/http.js';
import {t} from './modules/i18n.js';

/** Po powrocie do karty licznik odświeża się najwyżej raz na tyle milisekund. */
const REFRESH_ON_RETURN_AFTER_MS = 30000;

/**
 * --site-header-height pozwala w CSS odsunąć treść od nagłówka; ResizeObserver aktualizuje ją
 * przy zmianie wysokości.
 */
function initHeaderHeight(header) {
    const updateHeaderSpace = () => {
        const height = Math.ceil(header.getBoundingClientRect().height);
        document.documentElement.style.setProperty('--site-header-height', `${height}px`);
    };

    updateHeaderSpace();
    new ResizeObserver(updateHeaderSpace).observe(header);
}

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

/** Ukryte pole z identyfikatorem dla formularza „Oznacz jako przeczytane”. */
function readIdInput(notification) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'notification_ids[]';
    input.value = String(notification.id);

    return input;
}

/**
 * Menu powiadomień:
 * - GET /notifications/unread przy każdym otwarciu menu i po powrocie do karty przeglądarki;
 * - POST /notifications/read po kliknięciu „Oznacz jako przeczytane”, bez przeładowania strony.
 */
class NotificationMenu {
    #menu;
    #ui;
    // Bieżące żądanie listy. Nowe żądanie anuluje poprzednie, więc starsza odpowiedź nie nadpisze nowszej.
    #listRequest = null;
    #lastRefresh = Date.now();

    constructor(menu) {
        const readForm = menu.querySelector('[data-notification-read-form]');
        this.#menu = menu;
        this.#ui = {
            summary: menu.querySelector('summary'),
            items: menu.querySelector('[data-notification-items]'),
            loading: menu.querySelector('[data-notification-loading]'),
            error: menu.querySelector('[data-notification-error]'),
            count: menu.querySelector('[data-notification-count]'),
            countLabel: menu.querySelector('[data-notification-count-label]'),
            readForm,
            readIds: menu.querySelector('[data-notification-read-ids]'),
            readButton: readForm.querySelector('button[type="submit"]'),
        };
    }

    bind() {
        const menu = this.#menu;
        menu.addEventListener('toggle', () => {
            if (menu.open) this.#loadNotifications();
            else this.#listRequest?.abort();
        });
        this.#ui.readForm.addEventListener('submit', event => this.#markAsRead(event));
        // Po powrocie do karty (np. po godzinie) licznik na dzwonku pokazuje aktualny stan.
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState !== 'visible') return;
            if (Date.now() - this.#lastRefresh < REFRESH_ON_RETURN_AFTER_MS) return;
            this.#loadNotifications({quiet: !menu.open});
        });
    }

    #renderNotifications(notifications) {
        const {items, readIds, readForm} = this.#ui;
        items.replaceChildren();
        readIds.replaceChildren();
        readForm.hidden = notifications.length === 0;
        if (notifications.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'notification-empty';
            emptyMessage.textContent = t('js.notifications.empty');
            items.appendChild(emptyMessage);
            return;
        }

        items.append(...notifications.map(notificationItem));
        readIds.append(...notifications.map(readIdInput));
    }

    #renderCount(unreadCount) {
        const {count, countLabel} = this.#ui;
        count.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
        count.hidden = unreadCount === 0;
        if (countLabel) countLabel.hidden = count.hidden;
    }

    /** Komunikat błędu z przyciskiem ponowienia (i linkiem do logowania, gdy sesja wygasła). */
    #showError(prefix, exception, retry) {
        const {error} = this.#ui;
        const httpError = exception instanceof HttpError ? exception : new HttpError(INVALID_RESPONSE_ERROR, 0);
        renderMessage(error, `${prefix} ${httpError.message}`, httpError);
        if (!httpError.isUnauthorized) {
            const retryButton = document.createElement('button');
            retryButton.type = 'button';
            retryButton.className = 'notification-retry';
            retryButton.textContent = t('js.notifications.retry');
            retryButton.addEventListener('click', retry);
            error.append(' ', retryButton);
        }
        error.hidden = false;
    }

    async #fetchUnread(signal) {
        const result = await requestJson(this.#menu.dataset.unreadUrl, {signal});
        if (!Array.isArray(result.notifications) || !Number.isInteger(result.count)) {
            throw new HttpError(INVALID_RESPONSE_ERROR, 200);
        }

        return result;
    }

    /**
     * Pobiera nieprzeczytane powiadomienia.
     * @param {{quiet?: boolean}} options quiet: bez komunikatu ładowania i błędu
     *     (odświeżenie w tle przy zamkniętym menu)
     */
    async #loadNotifications({quiet = false} = {}) {
        const {loading, error} = this.#ui;
        this.#listRequest?.abort();
        const request = new AbortController();
        this.#listRequest = request;
        this.#lastRefresh = Date.now();
        if (!quiet) {
            loading.hidden = false;
            error.hidden = true;
        }

        try {
            const result = await this.#fetchUnread(request.signal);
            this.#renderNotifications(result.notifications);
            this.#renderCount(result.count);
        } catch (exception) {
            if (request.signal.aborted) return;
            if (quiet) return;
            this.#showError(t('js.notifications.load_error'), exception, () => this.#loadNotifications());
        } finally {
            if (this.#listRequest === request) {
                this.#listRequest = null;
                loading.hidden = true;
            }
        }
    }

    async #markAsRead(event) {
        const {readForm, readButton, error, summary} = this.#ui;
        event.preventDefault();
        if (readButton.disabled) return;

        // Odświeżana w tym czasie lista nie może przywrócić właśnie oznaczonych powiadomień.
        this.#listRequest?.abort();
        error.hidden = true;
        setBusy(readButton, true);
        try {
            const result = await requestJson(readForm.action, {method: 'POST', body: new FormData(readForm)});
            if (!Number.isInteger(result.marked) || !Number.isInteger(result.count)) {
                throw new HttpError(INVALID_RESPONSE_ERROR, 200);
            }
            this.#renderNotifications([]);
            this.#renderCount(result.count);
            // Przycisk zniknął razem z listą, więc fokus wraca do przycisku menu.
            summary.focus();
            // Powiadomienia, które przyszły po otwarciu menu, nie zostały oznaczone: pokazujemy je.
            if (result.count > 0) this.#loadNotifications();
        } catch (exception) {
            this.#showError(t('js.notifications.mark_error'), exception, () => readForm.requestSubmit());
        } finally {
            setBusy(readButton, false);
        }
    }
}

/**
 * Escape zamyka otwarte menu nagłówka (powiadomienia, panel filtrów) i oddaje fokus jego przyciskowi,
 * jak w innych rozwijanych menu. Element <details> sam tego nie robi.
 */
function closeMenusOnEscape(header) {
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        header.querySelectorAll('details.notification-menu[open], details.search-filter[open]').forEach(menu => {
            menu.open = false;
            if (menu.contains(document.activeElement)) menu.querySelector('summary')?.focus();
        });
    });
}

/**
 * Przyciski Wstecz i Dalej mogą przywrócić stronę z pamięci przeglądarki (bfcache) w stanie z chwili
 * jej opuszczenia, np. sprzed wylogowania. Strona zalogowanego użytkownika (w nagłówku jest formularz
 * wylogowania) wczytuje się wtedy ponownie, żeby o dostępie zdecydował serwer: po wylogowaniu pokaże
 * 401 albo widok dla gościa. Nie zależy to od tego, czy przeglądarka sama usunie stronę z bfcache.
 */
function reloadRestoredSignedInPage(header) {
    if (!header.querySelector('.logout-form')) return;

    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });
}

function initSiteHeader() {
    const header = document.querySelector('.site-header');
    if (!header) return;

    reloadRestoredSignedInPage(header);
    initHeaderHeight(header);
    closeMenusOnEscape(header);
    const notificationMenu = header.querySelector('.notification-menu[data-unread-url]');
    if (notificationMenu) new NotificationMenu(notificationMenu).bind();
}

initSiteHeader();
