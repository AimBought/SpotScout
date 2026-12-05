/**
 * Strona szczegółów spotu: mapa, galeria z podglądem, okna usuwania i zgłoszenia
 * oraz walidacja formularzy (zgłoszenie, powód usunięcia, dodawanie zdjęć).
 */
import {createCarousel} from './modules/carousel.js';
import {bindDialog, confirmBeforeSubmit} from './modules/dialog.js';
import {enableValidation, imageFilesError, textLengthError} from './modules/form-validation.js';
import {DEFAULT_SPOT_CENTER, createLocationPicker, createMap, isLeafletAvailable, readCoordinates} from './modules/map.js';
import {readPageData} from './modules/page-data.js';
import {LOCATION_ERROR} from './modules/spot-form.js';

const REASON_ERROR = 'Podaj powód (od 1 do 1000 znaków).';

/** Okno usuwania spotu; moderacja usuwająca cudzy spot musi podać powód. */
function initDeleteSpotDialog() {
    const dialog = document.getElementById('delete-spot-dialog');
    bindDialog(dialog, {
        openButton: document.getElementById('open-delete-spot'),
        closeButtons: [document.getElementById('close-delete-spot')],
    });

    const reason = document.getElementById('delete-spot-reason');
    if (reason) {
        enableValidation(reason.form, [{
            name: 'delete-spot-reason',
            field: reason,
            validate: () => textLengthError(reason, {max: 1000, message: REASON_ERROR}),
        }]);
    }
}

/** Okno zgłoszenia: pola zależne od typu, mapa proponowanej lokalizacji i walidacja zamiast alert(). */
function initReportDialog(spot) {
    const dialog = document.getElementById('report-dialog');
    if (!dialog) return;

    const form = dialog.querySelector('form');
    const typeSelect = document.getElementById('report-type');
    const locationPicker = document.getElementById('report-location-picker');
    const photoPicker = document.getElementById('report-photo-picker');
    const mapElement = document.getElementById('report-location-map');
    const latitudeInput = document.getElementById('report-proposed-latitude');
    const longitudeInput = document.getElementById('report-proposed-longitude');
    const description = document.getElementById('report-description');
    const photoCheckboxes = [...photoPicker.querySelectorAll('input[name="photo_keys[]"]')];
    let map = null;

    bindDialog(dialog, {
        openButton: document.getElementById('open-report-dialog'),
        closeButtons: [document.getElementById('close-report-dialog')],
    });

    // Mapa powstaje dopiero po wybraniu typu „Lokalizacja”: Leaflet musi znać wymiary widocznego kontenera.
    function showLocationMap() {
        if (map) {
            map.invalidateSize();
            return;
        }
        if (!isLeafletAvailable()) return;
        const currentPosition = spot.latitude !== null && spot.longitude !== null ? [spot.latitude, spot.longitude] : null;
        map = createMap(mapElement, currentPosition ?? DEFAULT_SPOT_CENTER, 13);
        if (currentPosition) L.marker(currentPosition, {alt: 'Obecna lokalizacja'}).addTo(map).bindPopup('Obecna lokalizacja');
        createLocationPicker(map, {latitudeInput, longitudeInput});
    }

    typeSelect.addEventListener('change', () => {
        locationPicker.hidden = typeSelect.value !== 'location';
        photoPicker.hidden = typeSelect.value !== 'photo';
        if (typeSelect.value === 'location') requestAnimationFrame(showLocationMap);
    });

    enableValidation(form, [
        {
            name: 'report-type',
            field: typeSelect,
            validate: () => (typeSelect.value === '' ? 'Wybierz typ zgłoszenia.' : null),
        },
        {
            name: 'report-location',
            field: latitudeInput,
            relatedFields: [longitudeInput],
            after: latitudeInput.closest('.coordinate-fields') ?? longitudeInput,
            validate: () => (typeSelect.value === 'location' && !readCoordinates(latitudeInput, longitudeInput) ? LOCATION_ERROR : null),
        },
        {
            name: 'report-photos',
            field: photoPicker,
            // Komunikat opisuje też każde pole wyboru, więc czytnik ekranu odczyta go po wejściu w listę.
            relatedFields: photoCheckboxes,
            markInvalid: false,
            after: photoPicker.lastElementChild,
            focusTarget: photoCheckboxes[0] ?? typeSelect,
            validate: () => (typeSelect.value === 'photo' && !photoCheckboxes.some(checkbox => checkbox.checked)
                ? 'Wybierz co najmniej jedno zdjęcie z galerii spotu.'
                : null),
        },
        {
            name: 'report-description',
            field: description,
            validate: () => textLengthError(description, {max: 2000, message: 'Opisz problem (od 1 do 2000 znaków).'}),
        },
    ]);
}

function initLocationMap(spot) {
    const mapElement = document.getElementById('spot-location-map');
    if (!mapElement || !isLeafletAvailable() || spot.latitude === null || spot.longitude === null) return;

    const position = [spot.latitude, spot.longitude];
    const map = createMap(mapElement, position, 15);
    L.marker(position, {alt: spot.title}).addTo(map).bindPopup(spot.title);
}

/** Galeria: przewijanie zdjęć, autor zdjęcia, podgląd na pełnym ekranie i usuwanie wybranego zdjęcia. */
function initGallery(spot) {
    const images = spot.images;
    const galleryImage = document.getElementById('gallery-image');
    if (images.length === 0 || !galleryImage) return;

    const lightbox = document.getElementById('spot-lightbox');
    const lightboxImage = document.getElementById('spot-lightbox-image');
    const deleteForm = document.getElementById('delete-gallery-photo-form');

    const describe = index => `Zdjęcie ${index + 1} z ${images.length}: ${spot.title}`;
    const carousel = createCarousel(images, (image, index) => {
        galleryImage.src = image.path;
        galleryImage.alt = describe(index);
        document.getElementById('gallery-current').textContent = String(index + 1);
        renderContributor(image);
        document.getElementById('gallery-image-status').textContent = image.status === 'pending'
            ? 'Oczekuje na weryfikację'
            : (image.status === 'rejected' ? 'Zdjęcie odrzucone' : '');
        updateDeleteForm(image);
    });

    function renderContributor(image) {
        const contributor = document.getElementById('gallery-contributor');
        const authorName = image.author_name || 'Użytkownik';
        contributor.replaceChildren(document.createTextNode('Dodano przez '));
        if (image.contributor_user_id !== null) {
            const link = document.createElement('a');
            link.href = `/users/${Number(image.contributor_user_id)}`;
            link.textContent = authorName;
            contributor.appendChild(link);
        } else {
            contributor.appendChild(document.createTextNode(authorName));
        }
    }

    // Przycisk usuwania widzi właściciel spotu, moderacja i autor danego zdjęcia.
    function updateDeleteForm(image) {
        if (!deleteForm) return;
        const photoAuthorId = image.contributor_user_id === null ? null : Number(image.contributor_user_id);
        deleteForm.hidden = !(spot.spotOwner || spot.moderator || photoAuthorId === spot.userId);
        document.getElementById('gallery-photo-key').value = image.is_cover ? 'cover' : String(image.image_id);
    }

    carousel.show(0);
    if (images.length > 1) {
        document.getElementById('gallery-previous')?.addEventListener('click', carousel.previous);
        document.getElementById('gallery-next')?.addEventListener('click', carousel.next);
    }

    // Zdjęcie jest w przycisku, więc podgląd otwiera także Enter i spacja.
    document.getElementById('gallery-zoom').addEventListener('click', () => {
        lightboxImage.src = carousel.current.path;
        lightboxImage.alt = galleryImage.alt;
        lightbox.showModal();
    });
    bindDialog(lightbox, {closeButtons: [document.getElementById('spot-lightbox-close')], closeOnBackdrop: true});

    if (deleteForm) initGalleryDeleteForm(deleteForm);
}

/** Moderacja usuwa cudze zdjęcie przez okno z powodem; właściciel i autor potwierdzają usunięcie. */
function initGalleryDeleteForm(form) {
    const dialog = document.getElementById('gallery-delete-dialog');
    const reason = document.getElementById('gallery-delete-reason');
    if (!dialog || !reason) {
        confirmBeforeSubmit([form], 'Usunąć to zdjęcie?');
        return;
    }

    bindDialog(dialog, {
        openButton: document.getElementById('open-gallery-delete'),
        closeButtons: [document.getElementById('cancel-gallery-delete')],
    });
    enableValidation(form, [{
        name: 'gallery-delete-reason',
        field: reason,
        validate: () => textLengthError(reason, {max: 1000, message: REASON_ERROR}),
    }]);
}

/** Dodawanie zdjęć do spotu: liczba, rozmiar i typ plików oraz limit 5 własnych zdjęć przy spocie. */
function initContributionForm() {
    const input = document.getElementById('contribution-images');
    if (!input || input.disabled) return;

    const remainingSlots = Number(input.dataset.remainingSlots);
    enableValidation(input.form, [{
        name: 'contribution-images',
        field: input,
        // Formularz układa pola w jednym wierszu, więc komunikat stoi pod całym formularzem.
        after: input.form,
        validate: () => imageFilesError(input.files) ?? (input.files.length > remainingSlots
            ? 'Możesz mieć maksymalnie 5 własnych zdjęć przy jednym spocie. Usuń jedno ze swoich zdjęć, aby dodać kolejne.'
            : null),
    }]);
}

function initSpotDetailsPage() {
    const spot = readPageData('spot-details-config');
    if (!spot) return;

    initDeleteSpotDialog();
    initReportDialog(spot);
    initLocationMap(spot);
    initGallery(spot);
    initContributionForm();
}

initSpotDetailsPage();
