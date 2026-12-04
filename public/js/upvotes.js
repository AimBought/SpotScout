/**
 * Upvote przez Fetch API, bez przeładowania strony.
 *
 * Jeden nasłuchiwacz na dokumencie obsługuje wszystkie formularze .spot-upvote-form (delegacja zdarzeń),
 * także na kartach przestawianych przez filtry. Bez JavaScriptu formularz wysyła się zwykłym POST-em.
 */

/** Element z komunikatem o stanie głosu (role="status"), tworzony przy pierwszym kliknięciu. */
function feedbackElement(container) {
    if (!container) return null;

    let feedback = container.querySelector('.spot-upvote-feedback');
    if (!feedback) {
        feedback = document.createElement('span');
        feedback.className = 'spot-upvote-feedback';
        feedback.hidden = true;
        container.appendChild(feedback);
    }

    return feedback;
}

/** Komunikat zwykły jest odczytywany grzecznie (status), a błąd od razu (alert). */
function showFeedback(feedback, message, {isError = false} = {}) {
    if (!feedback) return;
    feedback.classList.toggle('is-error', isError);
    feedback.setAttribute('role', isError ? 'alert' : 'status');
    feedback.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    feedback.textContent = message;
    feedback.hidden = false;
}

function setLoading(button, isLoading) {
    button.disabled = isLoading;
    button.classList.toggle('is-loading', isLoading);
    if (isLoading) button.setAttribute('aria-busy', 'true');
    else button.removeAttribute('aria-busy');
}

/** Wysyła formularz i zwraca sprawdzoną odpowiedź {upvoted: boolean, count: number}. */
async function sendVote(form) {
    const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {Accept: 'application/json'},
    });
    let result;
    try {
        result = await response.json();
    } catch {
        throw new Error('Serwer zwrócił nieprawidłową odpowiedź.');
    }
    if (!response.ok) throw new Error(result.error || `Nie udało się zapisać głosu (HTTP ${response.status}).`);
    if (typeof result.upvoted !== 'boolean' || !Number.isInteger(result.count)) {
        throw new Error('Serwer zwrócił nieprawidłowe dane głosu.');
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

    const countContainer = form.closest('.spot-card-vote') || form.closest('.spot-hero-actions')?.parentElement;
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
    setLoading(button, true);
    showFeedback(feedback, 'Zapisywanie głosu…');

    try {
        const result = await sendVote(form);
        renderVote(form, button, result);
        showFeedback(feedback, result.upvoted ? 'Dodano upvote.' : 'Usunięto upvote.');
    } catch (error) {
        showFeedback(feedback, error instanceof Error ? error.message : 'Nie udało się zapisać głosu.', {isError: true});
    } finally {
        setLoading(button, false);
    }
});
