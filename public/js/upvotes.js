/**
 * Upvote przez Fetch API (POST /spot/upvote/{id}) na kafelkach Explore i na stronie spotu.
 * Wspólną obsługę formularza (stan ładowania, komunikaty) zapewnia modules/toggle-button.js.
 */
import {HttpError, INVALID_RESPONSE_ERROR, requestJson} from './modules/http.js';
import {t, tPlural} from './modules/i18n.js';
import {handleToggleForms, setToggleState} from './modules/toggle-button.js';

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
    setToggleState(button, upvoted);

    // Licznik jest w stopce kafelka albo pod przyciskami w nagłówku strony spotu.
    const countContainer = form.closest('.spot-card') || form.closest('.spot-hero-actions')?.parentElement;
    countContainer?.querySelectorAll('[data-upvote-count]').forEach(counter => {
        counter.textContent = String(count);
    });
    // Słowo przy liczniku na stronie spotu ma formę zależną od liczby (1 głos, 2 głosy, 5 głosów).
    countContainer?.querySelectorAll('[data-upvote-word]').forEach(word => {
        word.textContent = tPlural('js.spot.upvote_word', count);
    });

    const spotCard = form.closest('.spot-card');
    if (spotCard) {
        spotCard.dataset.upvotes = String(count);
        // Własne zdarzenie: explore-filters.js ponownie stosuje filtr minimalnej liczby głosów i sortowanie.
        document.dispatchEvent(new Event('spot-upvote-updated'));
    }
}

handleToggleForms({
    formSelector: '.spot-upvote-form',
    buttonSelector: '.spot-upvote-button',
    feedbackContainer: form => form.closest('.spot-card-vote') || form.closest('.spot-hero-actions'),
    pendingMessage: t('js.upvote.saving'),
    send: sendVote,
    render: renderVote,
    successMessage: result => t(result.upvoted ? 'js.upvote.added' : 'js.upvote.removed'),
    errorMessage: t('js.upvote.error'),
});
