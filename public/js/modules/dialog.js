/** Obsługa okien modalnych <dialog> i potwierdzeń przed wysłaniem formularza. */

/**
 * Podpina przyciski otwierające i zamykające okno.
 *
 * @param {HTMLDialogElement|null} dialog
 * @param {{openButton?: Element|null, closeButtons?: Array<Element|null>, closeOnBackdrop?: boolean, onOpen?: function(): void}} options
 *        closeOnBackdrop: zamknięcie kliknięciem w przyciemnione tło (dla podglądu zdjęć,
 *        nie dla formularzy, żeby przypadkowe kliknięcie nie kasowało wpisanego tekstu).
 */
export function bindDialog(dialog, {openButton = null, closeButtons = [], closeOnBackdrop = false, onOpen = null} = {}) {
    if (!dialog) return;

    openButton?.addEventListener('click', () => {
        dialog.showModal();
        onOpen?.();
    });
    closeButtons.forEach(button => button?.addEventListener('click', () => dialog.close()));
    if (closeOnBackdrop) {
        // Kliknięcie w tło trafia w sam element <dialog>, a kliknięcie w treść w jego dzieci.
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });
    }
}

/**
 * Przed wysłaniem każdego z formularzy pyta o potwierdzenie (np. przed usunięciem).
 * Formularz zatrzymany wcześniej przez walidację nie wyświetla pytania.
 */
export function confirmBeforeSubmit(forms, message) {
    forms.forEach(form => form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (!window.confirm(message)) event.preventDefault();
    }));
}
