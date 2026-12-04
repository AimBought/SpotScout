/**
 * Strona profilu: edycja opisu, kadrowanie awatara na canvas i potwierdzenie usunięcia spotu.
 */
import {initCharCounters} from './modules/char-counter.js';
import {bindDialog, confirmBeforeSubmit} from './modules/dialog.js';
import {clearFieldError, enableValidation, isJpegOrPng, showFieldError, textLengthError} from './modules/form-validation.js';
import {readPageData} from './modules/page-data.js';

const AVATAR_TYPE_ERROR = 'Dozwolone są wyłącznie prawidłowe pliki JPEG i PNG.';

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
    enableValidation(bio.form, [{
        name: 'profile-bio',
        field: bio,
        after: document.getElementById(bio.dataset.charCounter) ?? bio,
        validate: () => textLengthError(bio, {min: 0, max: 500, message: 'Opis może mieć maksymalnie 500 znaków.'}),
    }]);
}

/**
 * Awatar: wybrany plik jest rysowany na canvas, gdzie można go przesuwać i powiększać.
 * Na serwer trafia kwadratowy wycinek zapisany jako JPEG, a nie oryginalny plik.
 */
function initAvatarEditor() {
    const dialog = document.getElementById('avatar-dialog');
    const form = document.getElementById('avatar-form');
    if (!dialog || !form) return;

    const fileInput = document.getElementById('avatar-file');
    const chooseButton = document.getElementById('choose-avatar-file');
    const canvas = document.getElementById('avatar-crop-canvas');
    const context = canvas.getContext('2d');
    const zoomInput = document.getElementById('avatar-zoom');
    const saveButton = document.getElementById('save-avatar');
    // Komunikat o pliku stoi pod przyciskiem wyboru; ukryte pole typu file nie może go opisywać.
    const fileErrorRule = {name: 'avatar-file', field: chooseButton, markInvalid: false};

    let sourceImage = null;
    const crop = {x: 0, y: 0, side: 0};
    let dragPoint = null;

    function clampCrop() {
        const maxX = Math.max(0, sourceImage.naturalWidth - crop.side);
        const maxY = Math.max(0, sourceImage.naturalHeight - crop.side);
        crop.x = Math.max(0, Math.min(maxX, crop.x));
        crop.y = Math.max(0, Math.min(maxY, crop.y));
    }

    function drawCrop() {
        if (!sourceImage) return;
        clampCrop();
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.drawImage(sourceImage, crop.x, crop.y, crop.side, crop.side, 0, 0, canvas.width, canvas.height);
    }

    function chooseFile() {
        fileInput.value = '';
        fileInput.click();
    }

    function setEditingEnabled(enabled) {
        zoomInput.disabled = !enabled;
        saveButton.disabled = !enabled;
    }

    function rejectFile(imageUrl = null) {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        showFieldError(fileErrorRule, AVATAR_TYPE_ERROR);
        chooseButton.focus();
    }

    function loadFile(file) {
        sourceImage = null;
        setEditingEnabled(false);
        context.clearRect(0, 0, canvas.width, canvas.height);
        if (!isJpegOrPng(file)) {
            rejectFile();
            return;
        }

        const imageUrl = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(imageUrl);
            clearFieldError(fileErrorRule);
            sourceImage = image;
            crop.side = Math.min(image.naturalWidth, image.naturalHeight);
            crop.x = (image.naturalWidth - crop.side) / 2;
            crop.y = (image.naturalHeight - crop.side) / 2;
            zoomInput.value = '1';
            setEditingEnabled(true);
            drawCrop();
        };
        // Plik z rozszerzeniem .jpg lub .png, którego przeglądarka nie potrafi odczytać jako obrazu.
        image.onerror = () => rejectFile(imageUrl);
        image.src = imageUrl;
    }

    function zoom() {
        if (!sourceImage) return;
        const centerX = crop.x + crop.side / 2;
        const centerY = crop.y + crop.side / 2;
        crop.side = Math.min(sourceImage.naturalWidth, sourceImage.naturalHeight) / Number(zoomInput.value);
        crop.x = centerX - crop.side / 2;
        crop.y = centerY - crop.side / 2;
        drawCrop();
    }

    // Przeciąganie wskaźnikiem (mysz, dotyk, rysik) przesuwa kadr; przesunięcie przeliczane jest na piksele obrazu.
    function startDrag(event) {
        if (!sourceImage) return;
        dragPoint = {x: event.clientX, y: event.clientY};
        canvas.setPointerCapture(event.pointerId);
    }

    function drag(event) {
        if (!sourceImage || !dragPoint) return;
        const scale = crop.side / canvas.getBoundingClientRect().width;
        crop.x -= (event.clientX - dragPoint.x) * scale;
        crop.y -= (event.clientY - dragPoint.y) * scale;
        dragPoint = {x: event.clientX, y: event.clientY};
        drawCrop();
    }

    function endDrag() {
        dragPoint = null;
    }

    /** Zamienia wybrany plik na wycinek z canvas (JPEG) i dopiero wtedy wysyła formularz. */
    function submitCroppedAvatar(event) {
        if (!sourceImage) return;
        event.preventDefault();
        saveButton.disabled = true;
        canvas.toBlob(blob => {
            if (!blob) {
                saveButton.disabled = false;
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'avatar.jpg', {type: 'image/jpeg'}));
            fileInput.files = transfer.files;
            form.submit();
        }, 'image/jpeg', 0.92);
    }

    bindDialog(dialog, {
        openButton: document.getElementById('open-avatar-editor'),
        closeButtons: [document.getElementById('cancel-avatar-edit')],
        onOpen: chooseFile,
    });
    chooseButton.addEventListener('click', chooseFile);
    fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (file) loadFile(file);
    });
    zoomInput.addEventListener('input', zoom);
    canvas.addEventListener('pointerdown', startDrag);
    canvas.addEventListener('pointermove', drag);
    canvas.addEventListener('pointerup', endDrag);
    canvas.addEventListener('pointercancel', endDrag);
    form.addEventListener('submit', submitCroppedAvatar);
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
    confirmBeforeSubmit(document.querySelectorAll('.profile-spot-delete'), 'Czy na pewno chcesz usunąć ten spot? Tej operacji nie można cofnąć.');
}

initProfilePage();
