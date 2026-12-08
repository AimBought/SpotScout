/**
 * Zapisywanie spotu w zakładkach przez Fetch API (POST /spot/bookmark/{id}) na kafelkach i na stronie spotu.
 * Wspólną obsługę formularza (stan ładowania, komunikaty) zapewnia modules/toggle-button.js.
 */
import {HttpError, INVALID_RESPONSE_ERROR, requestJson} from './modules/http.js';
import {t} from './modules/i18n.js';
import {handleToggleForms, setToggleState} from './modules/toggle-button.js';

/** Wysyła przełączenie zakładki i zwraca sprawdzoną odpowiedź {bookmarked: boolean}. */
async function toggleBookmark(form) {
    const result = await requestJson(form.action, {method: 'POST', body: new FormData(form)});
    if (typeof result.bookmarked !== 'boolean') throw new HttpError(INVALID_RESPONSE_ERROR, 200);

    return result;
}

handleToggleForms({
    formSelector: '.spot-bookmark-form',
    buttonSelector: '.spot-bookmark-button',
    // Zakładka i upvote dzielą jeden komunikat: na stronie spotu w .spot-hero-actions, na kafelku pod
    // licznikiem głosów (osobny komunikat zasłaniałby licznik). Na profilu kafelek nie ma głosowania.
    feedbackContainer: form => form.closest('.spot-hero-actions')
        || form.closest('.spot-card')?.querySelector('.spot-card-vote')
        || form,
    pendingMessage: t('js.bookmark.saving'),
    send: toggleBookmark,
    render: (form, button, {bookmarked}) => {
        setToggleState(button, bookmarked);
        // profile.js aktualizuje licznik zapisanych spotów.
        document.dispatchEvent(new CustomEvent('spot-bookmark-updated', {detail: {form, bookmarked}}));
    },
    successMessage: result => t(result.bookmarked ? 'js.bookmark.added' : 'js.bookmark.removed'),
    errorMessage: t('js.bookmark.error'),
});
