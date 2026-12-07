/**
 * Strona dodawania spotu: formularz spotu (modules/spot-form.js) z polem zdjęć.
 * Bez zapisanej lokalizacji mapa pokazuje całą Polskę.
 */
import {imageFilesError} from './modules/form-validation.js';
import {POLAND_VIEW} from './modules/map.js';
import {initSpotForm} from './modules/spot-form.js';

function initAddSpotPage() {
    const form = document.getElementById('spot-add-form');
    if (!form) return;

    const imageInput = document.getElementById('image');
    initSpotForm(form, {
        fallbackCenter: POLAND_VIEW.center,
        fallbackZoom: POLAND_VIEW.zoom,
        infoRules: [{
            name: 'image',
            field: imageInput,
            // Komunikat pod ramką pola, w tym samym miejscu co błąd z serwera.
            after: imageInput.closest('.upload-dropzone') ?? imageInput,
            validate: () => imageFilesError(imageInput.files),
        }],
    });
}

initAddSpotPage();
