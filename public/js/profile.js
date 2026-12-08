/**
 * Strona profilu: edycja opisu, kadrowanie awatara na canvas i potwierdzenie usunięcia spotu.
 */
import {initCharCounters} from './modules/char-counter.js';
import {bindDialog, confirmBeforeSubmit} from './modules/dialog.js';
import {
    clearFieldError,
    enableValidation,
    isJpegOrPng,
    maxLengthRule,
    showFieldError,
} from './modules/form-validation.js';
import {readPageData} from './modules/page-data.js';

const AVATAR_TYPE_ERROR = 'Dozwolone są wyłącznie prawidłowe pliki JPEG i PNG.';
const DELETE_SPOT_CONFIRMATION = 'Czy na pewno chcesz usunąć ten spot? Tej operacji nie można cofnąć.';
const KEYBOARD_DIRECTIONS = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]};

function initBioDialog() {
    const dialog = document.getElementById('bio-dialog');
    if (!dialog) return;

    bindDialog(dialog, {
        openButton: document.getElementById('open-bio-editor'),
        closeButtons: [document.getElementById('cancel-bio-edit')],
        closeOnBackdrop: true,
    });
    // Po błędzie z serwera okno otwiera się ponownie, żeby było widać, czego dotyczy komunikat.
    if (readPageData('profile-page-config', {}).hasErrors) dialog.showModal();

    const bio = document.getElementById('profile-bio');
    initCharCounters(dialog);
    enableValidation(bio.form, [maxLengthRule(bio, max => `Opis może mieć maksymalnie ${max} znaków.`, {
        min: 0,
        after: document.getElementById(bio.dataset.charCounter) ?? bio,
    })]);
}

function initAvatarEditor() {
    const dialog = document.getElementById('avatar-dialog');
    const form = document.getElementById('avatar-form');
    if (!dialog || !form) return;

    new AvatarEditor(form).bind(dialog);
}

/**
 * Awatar: wybrany plik jest rysowany na canvas, gdzie można go przesuwać i powiększać.
 * Na serwer trafia kwadratowy wycinek zapisany jako JPEG, a nie oryginalny plik.
 */
class AvatarEditor {
    #form;
    #fileInput;
    #chooseButton;
    #canvas;
    #context;
    #zoomInput;
    #saveButton;
    #fileErrorRule;
    #sourceImage = null;
    #crop = {x: 0, y: 0, side: 0};
    #dragPoint = null;
    #dragStart = null;

    constructor(form) {
        this.#form = form;
        this.#fileInput = document.getElementById('avatar-file');
        this.#chooseButton = document.getElementById('choose-avatar-file');
        this.#canvas = document.getElementById('avatar-crop-canvas');
        this.#context = this.#canvas.getContext('2d');
        this.#zoomInput = document.getElementById('avatar-zoom');
        this.#saveButton = document.getElementById('save-avatar');
        // Komunikat o pliku stoi pod przyciskiem wyboru; ukryte pole typu file nie może go opisywać.
        this.#fileErrorRule = {name: 'avatar-file', field: this.#chooseButton, markInvalid: false};
    }

    /** @param {HTMLDialogElement} dialog */
    bind(dialog) {
        const chooseFile = () => this.#chooseFile();
        bindDialog(dialog, {
            openButton: document.getElementById('open-avatar-editor'),
            closeButtons: [document.getElementById('cancel-avatar-edit')],
            onOpen: chooseFile,
        });
        this.#chooseButton.addEventListener('click', chooseFile);
        this.#fileInput.addEventListener('change', () => {
            const file = this.#fileInput.files?.[0];
            if (file) this.#loadFile(file);
        });
        this.#zoomInput.addEventListener('input', () => this.#zoom());
        this.#canvas.addEventListener('pointerdown', event => this.#startDrag(event));
        this.#canvas.addEventListener('pointermove', event => this.#drag(event));
        this.#canvas.addEventListener('pointerup', event => this.#endDrag(event));
        this.#canvas.addEventListener('pointercancel', event => this.#endDrag(event));
        this.#canvas.addEventListener('keydown', event => this.#moveWithKeyboard(event));
        this.#form.addEventListener('submit', event => this.#submitCroppedAvatar(event));
    }

    #clampCrop() {
        const crop = this.#crop;
        const maxX = Math.max(0, this.#sourceImage.naturalWidth - crop.side);
        const maxY = Math.max(0, this.#sourceImage.naturalHeight - crop.side);
        crop.x = Math.max(0, Math.min(maxX, crop.x));
        crop.y = Math.max(0, Math.min(maxY, crop.y));
    }

    #drawCrop() {
        if (!this.#sourceImage) return;
        this.#clampCrop();
        const {x, y, side} = this.#crop;
        const {width, height} = this.#canvas;
        this.#context.clearRect(0, 0, width, height);
        this.#context.drawImage(this.#sourceImage, x, y, side, side, 0, 0, width, height);
    }

    #chooseFile() {
        this.#fileInput.value = '';
        this.#fileInput.click();
    }

    #setEditingEnabled(enabled) {
        this.#zoomInput.disabled = !enabled;
        this.#saveButton.disabled = !enabled;
        // Podgląd przyjmuje fokus dopiero z wczytanym zdjęciem: wtedy strzałki przesuwają kadr.
        if (enabled) this.#canvas.tabIndex = 0;
        else this.#canvas.removeAttribute('tabindex');
    }

    #rejectFile(imageUrl = null) {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        showFieldError(this.#fileErrorRule, AVATAR_TYPE_ERROR);
        this.#chooseButton.focus();
    }

    #loadFile(file) {
        this.#sourceImage = null;
        this.#setEditingEnabled(false);
        this.#context.clearRect(0, 0, this.#canvas.width, this.#canvas.height);
        if (!isJpegOrPng(file)) {
            this.#rejectFile();
            return;
        }

        const imageUrl = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(imageUrl);
            clearFieldError(this.#fileErrorRule);
            this.#showImage(image);
        };
        // Plik z rozszerzeniem .jpg lub .png, którego przeglądarka nie potrafi odczytać jako obrazu.
        image.onerror = () => this.#rejectFile(imageUrl);
        image.src = imageUrl;
    }

    /** Nowe zdjęcie startuje od największego kwadratu ze środka obrazu, bez powiększenia. */
    #showImage(image) {
        const crop = this.#crop;
        this.#sourceImage = image;
        crop.side = Math.min(image.naturalWidth, image.naturalHeight);
        crop.x = (image.naturalWidth - crop.side) / 2;
        crop.y = (image.naturalHeight - crop.side) / 2;
        this.#zoomInput.value = '1';
        this.#setEditingEnabled(true);
        this.#drawCrop();
    }

    #zoom() {
        if (!this.#sourceImage) return;
        const crop = this.#crop;
        const centerX = crop.x + crop.side / 2;
        const centerY = crop.y + crop.side / 2;
        const fullSide = Math.min(this.#sourceImage.naturalWidth, this.#sourceImage.naturalHeight);
        crop.side = fullSide / Number(this.#zoomInput.value);
        crop.x = centerX - crop.side / 2;
        crop.y = centerY - crop.side / 2;
        this.#drawCrop();
    }

    // Przeciąganie wskaźnikiem (mysz, dotyk, rysik) przesuwa kadr; przesunięcie przeliczane jest na piksele obrazu.
    #startDrag(event) {
        if (!this.#sourceImage) return;
        this.#dragPoint = {x: event.clientX, y: event.clientY};
        this.#dragStart = this.#dragPoint;
        this.#canvas.setPointerCapture(event.pointerId);
    }

    #drag(event) {
        if (!this.#sourceImage || !this.#dragPoint) return;
        const crop = this.#crop;
        const scale = crop.side / this.#canvas.getBoundingClientRect().width;
        crop.x -= (event.clientX - this.#dragPoint.x) * scale;
        crop.y -= (event.clientY - this.#dragPoint.y) * scale;
        this.#dragPoint = {x: event.clientX, y: event.clientY};
        this.#drawCrop();
    }

    /**
     * Kliknięcie bez przeciągania ustawia środek kadru w klikniętym miejscu: zastępuje przeciąganie
     * dla osób, które nie mogą przesuwać wskaźnika z wciśniętym przyciskiem (WCAG 2.5.7).
     */
    #endDrag(event) {
        const start = this.#dragStart;
        this.#dragPoint = null;
        this.#dragStart = null;
        if (!this.#sourceImage || !start || event.type !== 'pointerup') return;
        if (Math.hypot(event.clientX - start.x, event.clientY - start.y) > 4) return;
        const bounds = this.#canvas.getBoundingClientRect();
        this.#crop.x += ((event.clientX - bounds.left) / bounds.width - 0.5) * this.#crop.side;
        this.#crop.y += ((event.clientY - bounds.top) / bounds.height - 0.5) * this.#crop.side;
        this.#drawCrop();
    }

    /** Strzałki przesuwają kadr o 5% jego boku, z Shift o 20% (obsługa bez myszy, WCAG 2.1.1). */
    #moveWithKeyboard(event) {
        const direction = KEYBOARD_DIRECTIONS[event.key];
        if (!this.#sourceImage || !direction) return;
        event.preventDefault();
        const step = this.#crop.side * (event.shiftKey ? 0.2 : 0.05);
        this.#crop.x += direction[0] * step;
        this.#crop.y += direction[1] * step;
        this.#drawCrop();
    }

    /** Zamienia wybrany plik na wycinek z canvas (JPEG) i dopiero wtedy wysyła formularz. */
    #submitCroppedAvatar(event) {
        if (!this.#sourceImage) return;
        event.preventDefault();
        this.#saveButton.disabled = true;
        this.#canvas.toBlob(blob => {
            if (!blob) {
                this.#saveButton.disabled = false;
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'avatar.jpg', {type: 'image/jpeg'}));
            this.#fileInput.files = transfer.files;
            this.#form.submit();
        }, 'image/jpeg', 0.92);
    }
}

/** Licznik w nagłówku „Saved spots” po zapisaniu lub usunięciu zakładki przez Fetch API (bookmarks.js). */
function initSavedSpotsCounter() {
    const counter = document.querySelector('[data-saved-count]');
    const section = counter?.closest('.profile-saved-spots');
    if (!counter || !section) return;

    document.addEventListener('spot-bookmark-updated', event => {
        if (!section.contains(event.detail.form)) return;
        counter.textContent = String(section.querySelectorAll('.spot-bookmark-button.is-bookmarked').length);
    });
}

function initProfilePage() {
    initBioDialog();
    initAvatarEditor();
    initSavedSpotsCounter();
    confirmBeforeSubmit(document.querySelectorAll('.profile-spot-delete'), DELETE_SPOT_CONFIRMATION);
}

initProfilePage();
