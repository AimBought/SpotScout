/**
 * Stan ładowania i komunikat o wyniku akcji wykonanej przez Fetch API (upvote, zapisanie spotu).
 */
import {HttpError} from './http.js';
import {t} from './i18n.js';

const SUCCESS_VISIBLE_MS = 4000;
const hideTimers = new WeakMap();

/** Element komunikatu (.action-feedback) w kontenerze przycisku, tworzony przy pierwszej akcji. */
export function feedbackElement(container) {
    if (!container) return null;

    let feedback = container.querySelector(':scope > .action-feedback');
    if (!feedback) {
        feedback = document.createElement('span');
        feedback.className = 'action-feedback';
        feedback.setAttribute('role', 'status');
        feedback.hidden = true;
        container.appendChild(feedback);
    }

    return feedback;
}

/**
 * Wstawia tekst komunikatu, a przy wygasłej sesji (401) także link do logowania, po którym
 * użytkownik wraca na bieżącą stronę (serwer sprawdza adres powrotu, patrz LoginRedirect).
 * Treść trafia do strony przez textContent, nie jako HTML.
 */
export function renderMessage(element, text, error = null) {
    element.replaceChildren(document.createTextNode(text));
    if (error instanceof HttpError && error.isUnauthorized) {
        const link = document.createElement('a');
        link.href = `/login?next=${encodeURIComponent(window.location.pathname + window.location.search)}`;
        link.textContent = t('js.feedback.log_in');
        element.append(' ', link);
    }
}

/**
 * Pokazuje komunikat. Zwykły komunikat jest odczytywany grzecznie (status) i znika po kilku sekundach,
 * a błąd od razu (alert) i zostaje do następnej próby.
 */
export function showFeedback(feedback, text, {error = null, pending = false} = {}) {
    if (!feedback) return;

    const isError = error !== null;
    clearTimeout(hideTimers.get(feedback));
    feedback.classList.toggle('is-error', isError);
    feedback.setAttribute('role', isError ? 'alert' : 'status');
    renderMessage(feedback, text, error);
    feedback.hidden = false;
    if (!isError && !pending) {
        hideTimers.set(feedback, setTimeout(() => { feedback.hidden = true; }, SUCCESS_VISIBLE_MS));
    }
}

/** Komunikat błędu żądania: tekst z HttpError albo komunikat zapasowy dla nieoczekiwanego wyjątku. */
export function showRequestError(feedback, error, fallbackText) {
    const httpError = error instanceof HttpError ? error : new HttpError(fallbackText, 0);
    showFeedback(feedback, httpError.message, {error: httpError});
}

/** Stan ładowania przycisku: zablokowany (bez podwójnego wysłania), aria-busy i animacja ikony. */
export function setBusy(button, isBusy) {
    button.disabled = isBusy;
    button.classList.toggle('is-loading', isBusy);
    if (isBusy) button.setAttribute('aria-busy', 'true');
    else button.removeAttribute('aria-busy');
}
