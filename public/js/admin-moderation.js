/**
 * Panele administratora i moderatora: mapy oczekujących spotów i zgłoszeń, galerie zdjęć
 * z powiększonym podglądem oraz walidacja powodów i wiadomości dla autorów.
 */
import {createCarousel} from './modules/carousel.js';
import {bindDialog} from './modules/dialog.js';
import {enableValidation, maxLengthRule} from './modules/form-validation.js';
import {t} from './modules/i18n.js';
import {createMap, isLeafletAvailable} from './modules/map.js';
import {readPageData} from './modules/page-data.js';
import {spotCategoriesRule} from './modules/spot-form.js';

/** Komunikaty z ModerationController dla pól tekstowych formularzy moderacji (limit z atrybutu maxlength). */
const TEXT_FIELD_ERRORS = {
    reason: max => t('validation.rejection_reason_required', {max}),
    owner_message: max => t('validation.owner_message_required', {max}),
};

const authorLabel = image => t('js.spot.added_by', {name: image.author_name || t('js.spot.unknown_author')});

function initPendingSpotMaps() {
    document.querySelectorAll('.pending-spot-map').forEach(element => {
        const position = [Number(element.dataset.latitude), Number(element.dataset.longitude)];
        const map = createMap(element, position, 14);
        L.marker(position, {alt: element.dataset.title}).addTo(map).bindPopup(element.dataset.title);
    });
}

/** Mapy zgłoszeń lokalizacji: proponowana pinezka i, jeśli jest, obecna lokalizacja spotu. */
function initReportMaps() {
    for (const report of readPageData('report-location-map-data', [])) {
        const map = createMap(`report-location-map-${report.id}`, report.proposed, 13);
        const bounds = [report.proposed];
        const proposedLabel = t('js.map.proposed_location');
        const currentLabel = t('js.map.current_location');
        L.marker(report.proposed, {alt: proposedLabel}).addTo(map).bindPopup(proposedLabel);
        if (report.current[0] !== null && report.current[1] !== null) {
            L.marker(report.current, {alt: currentLabel}).addTo(map).bindPopup(currentLabel);
            bounds.push(report.current);
        }
        map.fitBounds(bounds, {padding: [28, 28], maxZoom: 15});
    }
}

/**
 * Galerie oczekujących spotów. Każda karta ma własną karuzelę, a wszystkie dzielą jedno okno
 * powiększonego podglądu, w którym można przewijać zdjęcia klikniętego spotu.
 */
function initPendingGalleries() {
    const lightbox = document.getElementById('pending-image-lightbox');
    const lightboxImage = document.getElementById('pending-lightbox-image');
    const lightboxAuthor = document.getElementById('pending-lightbox-author');
    if (!lightbox || !lightboxImage) return;

    let lightboxCarousel = null;
    const openLightbox = (images, startIndex) => {
        lightboxCarousel = createCarousel(images, image => {
            lightboxImage.src = image.path;
            lightboxAuthor.textContent = authorLabel(image);
        });
        lightboxCarousel.show(startIndex);
        lightbox.showModal();
    };

    document.querySelectorAll('.pending-spot-gallery').forEach(gallery => {
        const images = JSON.parse(gallery.dataset.images);
        const image = gallery.querySelector('.pending-spot-gallery-image');
        const counter = gallery.querySelector('.pending-gallery-count');
        const author = gallery.querySelector('.pending-gallery-author');
        const carousel = createCarousel(images, (current, index) => {
            image.src = current.path;
            counter.textContent = `${index + 1} / ${images.length}`;
            author.textContent = authorLabel(current);
        });

        gallery.querySelector('.pending-gallery-previous').addEventListener('click', carousel.previous);
        gallery.querySelector('.pending-gallery-next').addEventListener('click', carousel.next);
        image.addEventListener('click', () => openLightbox(images, carousel.index));
        // Zdjęcie ma tabindex="0", więc podgląd można otworzyć także z klawiatury.
        image.addEventListener('keydown', event => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            openLightbox(images, carousel.index);
        });
    });

    document.getElementById('pending-lightbox-previous')?.addEventListener('click', () => lightboxCarousel?.previous());
    document.getElementById('pending-lightbox-next')?.addEventListener('click', () => lightboxCarousel?.next());
    bindDialog(lightbox, {closeButtons: [document.getElementById('pending-lightbox-close')], closeOnBackdrop: true});
}

function initContributionLightbox() {
    const lightbox = document.getElementById('pending-contribution-lightbox');
    if (!lightbox) return;

    const lightboxImage = document.getElementById('pending-contribution-lightbox-image');
    document.querySelectorAll('.pending-contribution-image-button').forEach(button => {
        button.addEventListener('click', () => {
            lightboxImage.src = button.dataset.imageSrc;
            lightbox.showModal();
        });
    });
    const closeButton = document.getElementById('pending-contribution-lightbox-close');
    bindDialog(lightbox, {closeButtons: [closeButton], closeOnBackdrop: true});
}

/** Każdy formularz moderacji z polem powodu lub wiadomości (oraz wyborem kategorii) dostaje walidację. */
function initModerationForms() {
    document.querySelectorAll('#main-content form').forEach((form, formIndex) => {
        const textareas = form.querySelectorAll('textarea[name="reason"], textarea[name="owner_message"]');
        const rules = [...textareas].map((textarea, fieldIndex) => maxLengthRule(
            textarea,
            TEXT_FIELD_ERRORS[textarea.name],
            {
                name: textarea.id || `moderation-${formIndex}-${fieldIndex}`,
                // W zgłoszeniach pole jest wewnątrz <label>; komunikat stoi pod całą etykietą.
                after: textarea.closest('label') ?? textarea,
            },
        ));

        // Rozwiązanie zgłoszenia kategorii ustawia nowe kategorie spotu,
        // więc obowiązuje ta sama reguła co w formularzu spotu.
        const categoryFieldset = form.querySelector('.report-category-fieldset');
        if (categoryFieldset) rules.unshift(spotCategoriesRule(categoryFieldset, `moderation-${formIndex}-categories`));

        if (rules.length > 0) enableValidation(form, rules);
    });
}

function initModerationPage() {
    if (isLeafletAvailable()) {
        initPendingSpotMaps();
        initReportMaps();
    }
    initPendingGalleries();
    initContributionLightbox();
    initModerationForms();
}

initModerationPage();
