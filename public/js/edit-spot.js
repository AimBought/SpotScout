/**
 * Strona edycji spotu: mapa zsynchronizowana z polami współrzędnych, walidacja formularza
 * i potwierdzenie przed usunięciem zdjęcia.
 */
import {initCharCounters} from './modules/char-counter.js';
import {confirmBeforeSubmit} from './modules/dialog.js';
import {enableValidation, textLengthError} from './modules/form-validation.js';
import {DEFAULT_SPOT_CENTER, createLocationPicker, createMap, isLeafletAvailable, readCoordinates} from './modules/map.js';
import {LOCATION_ERROR, spotCategoriesRule, spotDescriptionRule, spotTitleRule} from './modules/spot-form.js';

const REASON_ERROR = 'Podaj powód (od 1 do 1000 znaków).';

function initSpotForm(form) {
    const latitudeInput = document.getElementById('spot-latitude');
    const longitudeInput = document.getElementById('spot-longitude');
    const moderationReason = document.getElementById('moderation-reason');

    initCharCounters(form);
    initLocationMap(latitudeInput, longitudeInput);

    const rules = [
        spotTitleRule(document.getElementById('spot-title')),
        spotDescriptionRule(document.getElementById('spot-description')),
        spotCategoriesRule(form.querySelector('fieldset')),
        {
            name: 'location',
            field: latitudeInput,
            relatedFields: [longitudeInput],
            // Pod oboma polami współrzędnych, w tym samym miejscu co błąd z serwera.
            after: latitudeInput.closest('.form-row') ?? longitudeInput,
            validate: () => (readCoordinates(latitudeInput, longitudeInput) ? null : LOCATION_ERROR),
        },
    ];
    if (moderationReason) {
        rules.push({
            name: 'moderation_reason',
            field: moderationReason,
            validate: () => textLengthError(moderationReason, {max: 1000, message: 'Podaj powód zmian (maksymalnie 1000 znaków).'}),
        });
    }
    enableValidation(form, rules);
}

/** Kliknięcie w mapę wpisuje współrzędne do pól, a współrzędne wpisane ręcznie przesuwają pinezkę. */
function initLocationMap(latitudeInput, longitudeInput) {
    const mapElement = document.getElementById('edit-spot-map');
    if (!mapElement || !isLeafletAvailable()) return;

    const initialPosition = readCoordinates(latitudeInput, longitudeInput) ?? DEFAULT_SPOT_CENTER;
    const map = createMap(mapElement, initialPosition, 14);
    const picker = createLocationPicker(map, {latitudeInput, longitudeInput, initialPosition});

    const moveMarkerToTypedCoordinates = event => {
        // Zdarzenie wysłane przez createLocationPicker po kliknięciu w mapę nie przesuwa widoku ponownie.
        if (!event.isTrusted) return;
        const position = readCoordinates(latitudeInput, longitudeInput);
        if (position === null) return;
        picker.moveMarker(position);
        map.panTo(position);
    };
    latitudeInput.addEventListener('change', moveMarkerToTypedCoordinates);
    longitudeInput.addEventListener('change', moveMarkerToTypedCoordinates);
}

/** Formularze usuwania zdjęć: powód (dla moderacji usuwającej cudze zdjęcie) i potwierdzenie. */
function initPhotoDeleteForms() {
    const forms = [...document.querySelectorAll('.edit-photo-delete-form')];
    forms.forEach(form => {
        const reason = form.querySelector('textarea[name="reason"]');
        if (!reason) return;
        enableValidation(form, [{
            name: reason.id,
            field: reason,
            validate: () => textLengthError(reason, {max: 1000, message: REASON_ERROR}),
        }]);
    });
    // Potwierdzenie podpinane po walidacji, więc nie pojawia się, gdy brakuje powodu.
    confirmBeforeSubmit(forms, 'Usunąć to zdjęcie?');
}

const spotForm = document.querySelector('.edit-spot-form');
if (spotForm) initSpotForm(spotForm);
initPhotoDeleteForms();
