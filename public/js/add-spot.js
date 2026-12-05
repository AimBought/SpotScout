/**
 * Strona dodawania spotu: wybór lokalizacji (mapa, klawiatura albo wpisane współrzędne),
 * licznik znaków opisu i walidacja formularza.
 */
import {initCharCounters} from './modules/char-counter.js';
import {enableValidation, imageFilesError} from './modules/form-validation.js';
import {POLAND_VIEW, createLocationPicker, createMap, isLeafletAvailable, readCoordinates} from './modules/map.js';
import {LOCATION_ERROR, spotCategoriesRule, spotDescriptionRule, spotTitleRule} from './modules/spot-form.js';

function initAddSpotPage() {
    const form = document.getElementById('spot-add-form');
    if (!form) return;

    const mapElement = document.getElementById('spot-map');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const imageInput = document.getElementById('image');

    initCharCounters(form);
    if (isLeafletAvailable()) {
        // Po błędzie walidacji serwer odsyła wybraną lokalizację: mapa pokazuje ją od razu.
        const savedPosition = readCoordinates(latitudeInput, longitudeInput);
        const map = createMap(mapElement, savedPosition ?? POLAND_VIEW.center, savedPosition ? 14 : POLAND_VIEW.zoom);
        createLocationPicker(map, {latitudeInput, longitudeInput, initialPosition: savedPosition});
    }

    enableValidation(form, [
        spotTitleRule(document.getElementById('title')),
        spotDescriptionRule(document.getElementById('description')),
        spotCategoriesRule(form.querySelector('.category-fieldset')),
        {
            name: 'image',
            field: imageInput,
            // Komunikat pod ramką pola, w tym samym miejscu co błąd z serwera.
            after: imageInput.closest('.upload-dropzone') ?? imageInput,
            validate: () => imageFilesError(imageInput.files),
        },
        {
            name: 'location',
            field: latitudeInput,
            relatedFields: [longitudeInput],
            // Pod oboma polami współrzędnych, w tym samym miejscu co błąd z serwera.
            after: latitudeInput.closest('.coordinate-fields') ?? longitudeInput,
            validate: () => (readCoordinates(latitudeInput, longitudeInput) ? null : LOCATION_ERROR),
        },
    ]);
}

initAddSpotPage();
