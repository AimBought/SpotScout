/**
 * Strona szczegółów spotu: mapa, galeria z podglądem, okna usuwania i zgłoszenia
 * oraz walidacja formularzy (zgłoszenie, powód usunięcia, dodawanie zdjęć).
 */
import {createCarousel} from './modules/carousel.js';
import {bindDialog, confirmBeforeSubmit} from './modules/dialog.js';
import {enableValidation, imageFilesError, maxLengthRule} from './modules/form-validation.js';
import {t} from './modules/i18n.js';
import {DEFAULT_SPOT_CENTER, createLocationPicker, createMap, isLeafletAvailable} from './modules/map.js';
import {readPageData} from './modules/page-data.js';
import {reasonMessage, spotLocationRule} from './modules/spot-form.js';

const IMAGE_STATUS_LABELS = {pending: 'js.gallery.image_pending', rejected: 'js.gallery.image_rejected'};
const ownImageLimitError = limit => t('js.spot.own_image_limit', {max: limit});

/** Okno usuwania spotu; moderacja usuwająca cudzy spot musi podać powód. */
function initDeleteSpotDialog() {
    const dialog = document.getElementById('delete-spot-dialog');
    bindDialog(dialog, {
        openButton: document.getElementById('open-delete-spot'),
        closeButtons: [document.getElementById('close-delete-spot')],
    });

    const reason = document.getElementById('delete-spot-reason');
    if (reason) enableValidation(reason.form, [maxLengthRule(reason, reasonMessage)]);
}

/** Okno zgłoszenia: pola zależne od typu, mapa proponowanej lokalizacji i walidacja zamiast alert(). */
function initReportDialog(spot) {
    const dialog = document.getElementById('report-dialog');
    if (!dialog) return;

    const fields = {
        typeSelect: document.getElementById('report-type'),
        photoPicker: document.getElementById('report-photo-picker'),
        latitudeInput: document.getElementById('report-proposed-latitude'),
        longitudeInput: document.getElementById('report-proposed-longitude'),
        description: document.getElementById('report-description'),
    };
    const {typeSelect, photoPicker} = fields;
    const locationPicker = document.getElementById('report-location-picker');
    const showLocationMap = lazyLocationMap(spot, document.getElementById('report-location-map'), fields);

    bindDialog(dialog, {
        openButton: document.getElementById('open-report-dialog'),
        closeButtons: [document.getElementById('close-report-dialog')],
    });
    typeSelect.addEventListener('change', () => {
        locationPicker.hidden = typeSelect.value !== 'location';
        photoPicker.hidden = typeSelect.value !== 'photo';
        if (typeSelect.value === 'location') requestAnimationFrame(showLocationMap);
    });
    enableValidation(dialog.querySelector('form'), reportRules(fields));
}

/**
 * Mapa proponowanej lokalizacji powstaje przy pierwszym wywołaniu, czyli po wybraniu typu „Lokalizacja”:
 * Leaflet musi znać wymiary widocznego kontenera.
 */
function lazyLocationMap(spot, mapElement, {latitudeInput, longitudeInput}) {
    let map = null;

    return () => {
        if (map) {
            map.invalidateSize();
            return;
        }
        if (!isLeafletAvailable()) return;
        const currentPosition = spot.latitude !== null && spot.longitude !== null
            ? [spot.latitude, spot.longitude]
            : null;
        map = createMap(mapElement, currentPosition ?? DEFAULT_SPOT_CENTER, 13);
        if (currentPosition) {
            const currentLabel = t('js.map.current_location');
            L.marker(currentPosition, {alt: currentLabel}).addTo(map).bindPopup(currentLabel);
        }
        createLocationPicker(map, {latitudeInput, longitudeInput});
    };
}

function reportRules({typeSelect, photoPicker, latitudeInput, longitudeInput, description}) {
    const photoCheckboxes = [...photoPicker.querySelectorAll('input[name="photo_keys[]"]')];

    return [
        {
            name: 'report-type',
            field: typeSelect,
            validate: () => (typeSelect.value === '' ? t('validation.report_type_required') : null),
        },
        spotLocationRule(latitudeInput, longitudeInput, {
            name: 'report-location',
            isRequired: () => typeSelect.value === 'location',
        }),
        {
            name: 'report-photos',
            field: photoPicker,
            // Komunikat opisuje też każde pole wyboru, więc czytnik ekranu odczyta go po wejściu w listę.
            relatedFields: photoCheckboxes,
            markInvalid: false,
            after: photoPicker.lastElementChild,
            focusTarget: photoCheckboxes[0] ?? typeSelect,
            validate: () => (typeSelect.value === 'photo' && !photoCheckboxes.some(checkbox => checkbox.checked)
                ? t('validation.report_photos_required')
                : null),
        },
        maxLengthRule(description, max => t('validation.report_description_length', {max})),
    ];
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

    const deleteForm = document.getElementById('delete-gallery-photo-form');
    const carousel = createCarousel(images, (image, index) => {
        galleryImage.src = image.path;
        galleryImage.alt = t('js.gallery.image_alt', {index: index + 1, count: images.length, title: spot.title});
        document.getElementById('gallery-current').textContent = String(index + 1);
        const statusKey = IMAGE_STATUS_LABELS[image.status];
        document.getElementById('gallery-image-status').textContent = statusKey ? t(statusKey) : '';
        renderContributor(image);
        if (deleteForm) updateDeleteForm(deleteForm, spot, image);
    });

    carousel.show(0);
    if (images.length > 1) {
        document.getElementById('gallery-previous')?.addEventListener('click', carousel.previous);
        document.getElementById('gallery-next')?.addEventListener('click', carousel.next);
    }
    initLightbox(carousel, galleryImage);
    if (deleteForm) initGalleryDeleteForm(deleteForm);
}

function renderContributor(image) {
    const contributor = document.getElementById('gallery-contributor');
    const authorName = image.author_name || t('js.spot.unknown_author');
    contributor.replaceChildren(document.createTextNode(`${t('js.spot.added_by_prefix')} `));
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
function updateDeleteForm(deleteForm, spot, image) {
    const photoAuthorId = image.contributor_user_id === null ? null : Number(image.contributor_user_id);
    deleteForm.hidden = !(spot.spotOwner || spot.moderator || photoAuthorId === spot.userId);
    document.getElementById('gallery-photo-key').value = image.is_cover ? 'cover' : String(image.image_id);
}

/** Podgląd zdjęcia na pełnym ekranie. Zdjęcie jest w przycisku, więc podgląd otwiera także Enter i spacja. */
function initLightbox(carousel, galleryImage) {
    const lightbox = document.getElementById('spot-lightbox');
    const lightboxImage = document.getElementById('spot-lightbox-image');
    document.getElementById('gallery-zoom').addEventListener('click', () => {
        lightboxImage.src = carousel.current.path;
        lightboxImage.alt = galleryImage.alt;
        lightbox.showModal();
    });
    bindDialog(lightbox, {closeButtons: [document.getElementById('spot-lightbox-close')], closeOnBackdrop: true});
}

/** Moderacja usuwa cudze zdjęcie przez okno z powodem; właściciel i autor potwierdzają usunięcie. */
function initGalleryDeleteForm(form) {
    const dialog = document.getElementById('gallery-delete-dialog');
    const reason = document.getElementById('gallery-delete-reason');
    if (!dialog || !reason) {
        confirmBeforeSubmit([form], t('js.spot.confirm_delete_photo'));
        return;
    }

    bindDialog(dialog, {
        openButton: document.getElementById('open-gallery-delete'),
        closeButtons: [document.getElementById('cancel-gallery-delete')],
    });
    enableValidation(form, [maxLengthRule(reason, reasonMessage)]);
}

/**
 * Dodawanie zdjęć do spotu: liczba, rozmiar i typ plików oraz limit własnych zdjęć przy spocie
 * (z atrybutów data-*).
 */
function initContributionForm() {
    const input = document.getElementById('contribution-images');
    if (!input || input.disabled) return;

    const remainingSlots = Number(input.dataset.remainingSlots);
    const ownImageLimit = Number(input.dataset.ownImageLimit);
    enableValidation(input.form, [{
        name: 'contribution-images',
        field: input,
        // Formularz układa pola w jednym wierszu, więc komunikat stoi pod całym formularzem.
        after: input.form,
        validate: () => imageFilesError(input.files)
            ?? (input.files.length > remainingSlots ? ownImageLimitError(ownImageLimit) : null),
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
