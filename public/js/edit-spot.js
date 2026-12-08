/**
 * Strona edycji spotu: formularz spotu (modules/spot-form.js) z powodem zmian dla moderacji
 * oraz formularze usuwania zdjęć z potwierdzeniem.
 */
import {confirmBeforeSubmit} from './modules/dialog.js';
import {enableValidation, maxLengthRule} from './modules/form-validation.js';
import {t} from './modules/i18n.js';
import {DEFAULT_SPOT_CENTER} from './modules/map.js';
import {initSpotForm, reasonMessage} from './modules/spot-form.js';

function initEditForm() {
    const form = document.getElementById('spot-edit-form');
    if (!form) return;

    // Powód zmian podaje moderacja edytująca cudzy spot (pole jest tylko wtedy w formularzu).
    const moderationReason = document.getElementById('moderation-reason');
    const reasonRule = () => maxLengthRule(
        moderationReason,
        max => t('validation.moderation_reason_required', {max}),
        {name: 'moderation_reason'},
    );
    initSpotForm(form, {
        fallbackCenter: DEFAULT_SPOT_CENTER,
        fallbackZoom: 14,
        finalRules: moderationReason ? [reasonRule()] : [],
    });
}

/** Formularze usuwania zdjęć: powód (dla moderacji usuwającej cudze zdjęcie) i potwierdzenie. */
function initPhotoDeleteForms() {
    const forms = [...document.querySelectorAll('.edit-photo-delete-form')];
    forms.forEach(form => {
        const reason = form.querySelector('textarea[name="reason"]');
        if (reason) enableValidation(form, [maxLengthRule(reason, reasonMessage)]);
    });
    // Potwierdzenie podpinane po walidacji, więc nie pojawia się, gdy brakuje powodu.
    confirmBeforeSubmit(forms, t('js.spot.confirm_delete_photo'));
}

initEditForm();
initPhotoDeleteForms();
