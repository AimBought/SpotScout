/**
 * Reguły walidacji formularza spotu, wspólne dla dodawania i edycji.
 * Limity i komunikaty odpowiadają SpotController::readSpotForm() na serwerze.
 */
import {textLengthError} from './form-validation.js';

export const LOCATION_ERROR = 'Wskaż prawidłową lokalizację na mapie.';

/** Nazwa: od 1 do 150 znaków. */
export function spotTitleRule(input) {
    return {
        name: 'title',
        field: input,
        validate: () => textLengthError(input, {max: 150, message: 'Podaj nazwę spotu (od 1 do 150 znaków).'}),
    };
}

/** Opis: opcjonalny, limit z atrybutu maxlength. Komunikat stoi pod licznikiem znaków, jak w widoku PHP. */
export function spotDescriptionRule(textarea) {
    const max = Number(textarea.getAttribute('maxlength'));

    return {
        name: 'description',
        field: textarea,
        after: document.getElementById(textarea.dataset.charCounter) ?? textarea,
        validate: () => textLengthError(textarea, {min: 0, max, message: `Opis może mieć maksymalnie ${max} znaków.`}),
    };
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
        validate: () => (checkboxes.some(checkbox => checkbox.checked) ? null : 'Wybierz co najmniej jedną prawidłową kategorię.'),
    };
}
