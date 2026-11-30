document.addEventListener('submit', async event => {
    const form = event.target.closest('.spot-upvote-form');
    if (!form) return;

    event.preventDefault();
    const button = form.querySelector('.spot-upvote-button');
    if (!button || button.disabled) return;

    const container = form.closest('.spot-card-vote') || form.closest('.spot-hero-actions');
    let feedback = container?.querySelector('.spot-upvote-feedback');
    if (!feedback && container) {
        feedback = document.createElement('span');
        feedback.className = 'spot-upvote-feedback';
        feedback.setAttribute('role', 'status');
        feedback.setAttribute('aria-live', 'polite');
        feedback.hidden = true;
        container.appendChild(feedback);
    }

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.classList.add('is-loading');
    if (feedback) {
        feedback.classList.remove('is-error');
        feedback.setAttribute('role', 'status');
        feedback.setAttribute('aria-live', 'polite');
        feedback.textContent = 'Zapisywanie głosu…';
        feedback.hidden = false;
    }

    try {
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

        button.classList.toggle('is-upvoted', result.upvoted);
        button.setAttribute('aria-pressed', String(result.upvoted));
        const actionLabel = result.upvoted ? 'Usuń swój upvote' : 'Upvote spot';
        button.title = actionLabel;
        button.setAttribute('aria-label', `${actionLabel}: ${button.dataset.spotTitle || ''}`);
        const countContainer = form.closest('.spot-card-vote') || form.closest('.spot-hero-actions')?.parentElement;
        countContainer?.querySelectorAll('[data-upvote-count]').forEach(count => {
            count.textContent = String(result.count);
            count.setAttribute('aria-label', `Liczba upvote’ów: ${result.count}`);
        });

        const spotCard = form.closest('.spot-card');
        if (spotCard) {
            spotCard.dataset.upvotes = String(result.count);
            document.dispatchEvent(new Event('spot-upvote-updated'));
        }
        if (feedback) feedback.textContent = result.upvoted ? 'Dodano upvote.' : 'Usunięto upvote.';
    } catch (error) {
        const message = error instanceof Error ? error.message : 'Nie udało się zapisać głosu.';
        if (feedback) {
            feedback.classList.add('is-error');
            feedback.setAttribute('role', 'alert');
            feedback.setAttribute('aria-live', 'assertive');
            feedback.textContent = message;
            feedback.hidden = false;
        }
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.classList.remove('is-loading');
    }
});
