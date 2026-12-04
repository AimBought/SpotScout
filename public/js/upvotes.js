/**
 * Upvote przez Fetch API (POST /spot/upvote/{id}), bez przeładowania strony.
 *
 * Jeden nasłuchiwacz na dokumencie obsługuje wszystkie formularze .spot-upvote-form (delegacja zdarzeń),
 * także na kartach przestawianych przez filtry. Bez JavaScriptu formularz wysyła się zwykłym POST-em.
 */
import {feedbackElement, setBusy, showFeedback, showRequestError} from './modules/action-feedback.js';
import {HttpError, INVALID_RESPONSE_ERROR, requestJson} from './modules/http.js';

/** Wysyła głos i zwraca sprawdzoną odpowiedź {upvoted: boolean, count: number}. */
async function sendVote(form) {
    const result = await requestJson(form.action, {method: 'POST', body: new FormData(form)});
    if (typeof result.upvoted !== 'boolean' || !Number.isInteger(result.count)) {
        throw new HttpError(INVALID_RESPONSE_ERROR, 200);
    }

    return result;
}

/** Aktualizuje przycisk, liczniki głosów i dane karty używane przez filtry na stronie Explore. */
function renderVote(form, button, {upvoted, count}) {
    button.classList.toggle('is-upvoted', upvoted);
    button.setAttribute('aria-pressed', String(upvoted));
    const actionLabel = upvoted ? 'Usuń swój upvote' : 'Upvote spot';
    button.title = actionLabel;
    button.setAttribute('aria-label', `${actionLabel}: ${button.dataset.spotTitle || ''}`);

    // Licznik jest w stopce kafelka albo pod przyciskami w nagłówku strony spotu.
    const countContainer = form.closest('.spot-card') || form.closest('.spot-hero-actions')?.parentElement;
    countContainer?.querySelectorAll('[data-upvote-count]').forEach(counter => {
        counter.textContent = String(count);
    });

    const spotCard = form.closest('.spot-card');
    if (spotCard) {
        spotCard.dataset.upvotes = String(count);
        // Własne zdarzenie: explore-filters.js ponownie stosuje filtr minimalnej liczby głosów i sortowanie.
        document.dispatchEvent(new Event('spot-upvote-updated'));
    }
}

document.addEventListener('submit', async event => {
    const form = event.target.closest('.spot-upvote-form');
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('.spot-upvote-button');
    if (!button || button.disabled) return;

    const feedback = feedbackElement(form.closest('.spot-card-vote') || form.closest('.spot-hero-actions'));
    setBusy(button, true);
    showFeedback(feedback, 'Zapisywanie głosu…', {pending: true});

    try {
        const result = await sendVote(form);
        renderVote(form, button, result);
        showFeedback(feedback, result.upvoted ? 'Dodano upvote.' : 'Usunięto upvote.');
    } catch (error) {
        showRequestError(feedback, error, 'Nie udało się zapisać głosu.');
    } finally {
        setBusy(button, false);
    }
});
