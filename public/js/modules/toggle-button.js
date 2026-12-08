/**
 * Przełączniki spotu (upvote i zakładka) wysyłane przez Fetch API bez przeładowania strony.
 *
 * Formularz renderuje partials/spot-toggle-form.html.php. Etykiety obu stanów i klasa stanu aktywnego
 * są w atrybutach data-* przycisku, więc JavaScript nie powtarza tekstów z widoku PHP.
 * Bez JavaScriptu formularz wysyła się zwykłym POST-em z przekierowaniem.
 */
import {feedbackElement, setBusy, showFeedback, showRequestError} from './action-feedback.js';

/** Ustawia stan przycisku: klasę, aria-pressed, podpowiedź i nazwę dostępną z tytułem spotu. */
export function setToggleState(button, active) {
    const label = active ? button.dataset.activeLabel : button.dataset.label;
    button.classList.toggle(button.dataset.activeClass, active);
    button.setAttribute('aria-pressed', String(active));
    button.title = label;
    button.setAttribute('aria-label', `${label}: ${button.dataset.spotTitle || ''}`);
}

/**
 * Obsługuje wszystkie formularze danego przełącznika jednym nasłuchiwaczem na dokumencie (delegacja
 * zdarzeń), także na kafelkach przestawianych przez filtry: stan ładowania, komunikat o wyniku i o błędzie.
 *
 * @param {object} options
 * @param {string} options.formSelector Formularze przełącznika
 * @param {string} options.buttonSelector Przycisk w formularzu
 * @param {(form: HTMLFormElement) => Element} options.feedbackContainer Element, przy którym stoi komunikat
 * @param {string} options.pendingMessage Komunikat w trakcie zapisu
 * @param {(form: HTMLFormElement) => Promise<object>} options.send Wysyła formularz i zwraca sprawdzoną odpowiedź
 * @param {(form: HTMLFormElement, button: HTMLButtonElement, result: object) => void} options.render Pokazuje nowy stan
 * @param {(result: object) => string} options.successMessage Komunikat po zapisie
 * @param {string} options.errorMessage Komunikat, gdy serwer nie zwrócił własnego
 */
export function handleToggleForms(options) {
    const {formSelector, buttonSelector, feedbackContainer, pendingMessage} = options;
    const {send, render, successMessage, errorMessage} = options;
    document.addEventListener('submit', async event => {
        const form = event.target.closest(formSelector);
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector(buttonSelector);
        if (!button || button.disabled) return;

        const feedback = feedbackElement(feedbackContainer(form));
        setBusy(button, true);
        showFeedback(feedback, pendingMessage, {pending: true});

        try {
            const result = await send(form);
            render(form, button, result);
            showFeedback(feedback, successMessage(result));
        } catch (error) {
            showRequestError(feedback, error, errorMessage);
        } finally {
            setBusy(button, false);
        }
    });
}
