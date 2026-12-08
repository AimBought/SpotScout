/**
 * Formularz spotu wspólny dla dodawania i edycji (widoki partials/spot-form-fields.html.php
 * i partials/location-picker.html.php): reguły walidacji, licznik znaków opisu i wybór lokalizacji.
 * Reguły i komunikaty odpowiadają SpotController::readSpotForm(), a limity długości pochodzą
 * z atrybutów maxlength ustawionych przez widok.
 */
import {initCharCounters} from './char-counter.js';
import {enableValidation, maxLengthRule} from './form-validation.js';
import {createLocationPicker, createMap, isLeafletAvailable, readCoordinates} from './map.js';

const LOCATION_ERROR = 'Wskaż prawidłową lokalizację na mapie.';
const CATEGORIES_ERROR = 'Wybierz co najmniej jedną prawidłową kategorię.';

/** Komunikat dla powodu, który moderacja podaje autorowi (usunięcie spotu lub zdjęcia). */
export const reasonMessage = max => `Podaj powód (od 1 do ${max} znaków).`;

/** Nazwa: od 1 znaku do limitu z maxlength. */
function spotTitleRule(input) {
    return maxLengthRule(input, max => `Podaj nazwę spotu (od 1 do ${max} znaków).`, {name: 'title'});
}

/** Opis: opcjonalny, limit z atrybutu maxlength. Komunikat stoi pod licznikiem znaków, jak w widoku PHP. */
function spotDescriptionRule(textarea) {
    return maxLengthRule(textarea, max => `Opis może mieć maksymalnie ${max} znaków.`, {
        name: 'description',
        min: 0,
        after: document.getElementById(textarea.dataset.charCounter) ?? textarea,
    });
}

/** Kategorie: co najmniej jedna zaznaczona. Panel moderacji podaje własną nazwę, bo ma kilka takich formularzy. */
export function spotCategoriesRule(fieldset, name = 'categories') {
    const checkboxes = [...fieldset.querySelectorAll('input[type="checkbox"]')];

    return {
        name,
        field: fieldset,
        // aria-invalid nie jest dozwolony na <fieldset>; grupa dostaje tylko aria-describedby.
        markInvalid: false,
        after: fieldset.querySelector('legend') ?? fieldset.firstElementChild,
        focusTarget: checkboxes[0],
        validate: () => (checkboxes.some(checkbox => checkbox.checked) ? null : CATEGORIES_ERROR),
    };
}

/**
 * Lokalizacja: obie współrzędne w zakresie. Komunikat stoi pod polami współrzędnych, w tym samym
 * miejscu co błąd z serwera. isRequired pozwala sprawdzać pola tylko wtedy, gdy są potrzebne
 * (zgłoszenie nowej lokalizacji).
 */
export function spotLocationRule(latitudeInput, longitudeInput, {name = 'location', isRequired = () => true} = {}) {
    return {
        name,
        field: latitudeInput,
        relatedFields: [longitudeInput],
        after: latitudeInput.closest('.coordinate-fields') ?? longitudeInput,
        validate: () => (isRequired() && !readCoordinates(latitudeInput, longitudeInput) ? LOCATION_ERROR : null),
    };
}

/**
 * Uruchamia formularz spotu: licznik znaków, mapę zsynchronizowaną z polami współrzędnych
 * (kliknięcie albo Enter na mapie wpisuje współrzędne, wpisane współrzędne przesuwają pinezkę)
 * i walidację pól wspólnych.
 *
 * @param {HTMLFormElement} form
 * @param {object} options
 * @param {[number, number]} options.fallbackCenter Środek mapy, gdy pola współrzędnych są puste
 * @param {number} options.fallbackZoom Powiększenie mapy, gdy pola współrzędnych są puste
 * @param {object[]} [options.infoRules] Dodatkowe reguły pól z części „Informacje o miejscu” (po kategoriach)
 * @param {object[]} [options.finalRules] Dodatkowe reguły pól pod mapą (po lokalizacji)
 */
export function initSpotForm(form, {fallbackCenter, fallbackZoom, infoRules = [], finalRules = []}) {
    const latitudeInput = form.querySelector('#latitude');
    const longitudeInput = form.querySelector('#longitude');

    initCharCounters(form);
    if (isLeafletAvailable()) {
        // Przy edycji i po błędzie walidacji pola mają już lokalizację: mapa pokazuje ją od razu.
        const savedPosition = readCoordinates(latitudeInput, longitudeInput);
        const mapElement = form.querySelector('#spot-map');
        const map = createMap(mapElement, savedPosition ?? fallbackCenter, savedPosition ? 14 : fallbackZoom);
        createLocationPicker(map, {latitudeInput, longitudeInput, initialPosition: savedPosition});
    }

    enableValidation(form, [
        spotTitleRule(form.querySelector('#title')),
        spotDescriptionRule(form.querySelector('#description')),
        spotCategoriesRule(form.querySelector('.category-fieldset')),
        ...infoRules,
        spotLocationRule(latitudeInput, longitudeInput),
        ...finalRules,
    ]);
}
