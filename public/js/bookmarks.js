/**
 * Zapisywanie spotu w zakładkach przez Fetch API (POST /spot/bookmark/{id}), bez przeładowania strony.
 *
 * Działa jak upvote: delegacja zdarzenia submit, stan ładowania na przycisku i komunikat o wyniku.
 * Bez JavaScriptu formularz wysyła się zwykłym POST-em z przekierowaniem.
 */
import {feedbackElement, setBusy, showFeedback, showRequestError} from './modules/action-feedback.js';
import {HttpError, INVALID_RESPONSE_ERROR, requestJson} from './modules/http.js';

/** Wysyła przełączenie zakładki i zwraca jej nowy stan. */
async function toggleBookmark(form) {
    const result = await requestJson(form.action, {method: 'POST', body: new FormData(form)});
    if (typeof result.bookmarked !== 'boolean') throw new HttpError(INVALID_RESPONSE_ERROR, 200);

    return result.bookmarked;
}

function renderBookmark(button, bookmarked) {
    const label = bookmarked ? 'Usuń z zapisanych' : 'Zapisz spot';
    button.classList.toggle('is-bookmarked', bookmarked);
    button.setAttribute('aria-pressed', String(bookmarked));
    button.title = label;
    button.setAttribute('aria-label', `${label}: ${button.dataset.spotTitle || ''}`);
}

document.addEventListener('submit', async event => {
    const form = event.target.closest('.spot-bookmark-form');
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('.spot-bookmark-button');
    if (!button || button.disabled) return;

    // Zakładka i upvote dzielą jeden komunikat: na stronie spotu w .spot-hero-actions, na kafelku pod
    // licznikiem głosów (osobny komunikat zasłaniałby licznik). Na profilu kafelek nie ma głosowania.
    const container = form.closest('.spot-hero-actions') || form.closest('.spot-card')?.querySelector('.spot-card-vote') || form;
    const feedback = feedbackElement(container);
    setBusy(button, true);
    showFeedback(feedback, 'Zapisywanie…', {pending: true});

    try {
        const bookmarked = await toggleBookmark(form);
        renderBookmark(button, bookmarked);
        showFeedback(feedback, bookmarked ? 'Zapisano spot.' : 'Usunięto z zapisanych.');
        // profile.js aktualizuje licznik zapisanych spotów.
        document.dispatchEvent(new CustomEvent('spot-bookmark-updated', {detail: {form, bookmarked}}));
    } catch (error) {
        showRequestError(feedback, error, 'Nie udało się zapisać spotu.');
    } finally {
        setBusy(button, false);
    }
});
