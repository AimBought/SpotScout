(() => {
    const bioDialog = document.getElementById('bio-dialog');
    const avatarDialog = document.getElementById('avatar-dialog');
    const avatarForm = document.getElementById('avatar-form');
    if (!bioDialog && !avatarDialog) return;

    document.getElementById('open-bio-editor')?.addEventListener('click', () => bioDialog?.showModal());
    document.getElementById('cancel-bio-edit')?.addEventListener('click', () => bioDialog?.close());
    bioDialog?.addEventListener('click', event => { if (event.target === bioDialog) bioDialog.close(); });
    const config = document.getElementById('profile-page-config');
    if (config && JSON.parse(config.textContent).hasErrors) bioDialog?.showModal();
    document.querySelectorAll('.profile-spot-delete').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm('Czy na pewno chcesz usunąć ten spot? Tej operacji nie można cofnąć.')) event.preventDefault();
        });
    });

    if (!avatarDialog || !avatarForm) return;
    const avatarFileInput = document.getElementById('avatar-file');
    const avatarCanvas = document.getElementById('avatar-crop-canvas');
    const avatarContext = avatarCanvas.getContext('2d');
    const avatarZoom = document.getElementById('avatar-zoom');
    const saveAvatarButton = document.getElementById('save-avatar');
    let sourceImage = null;
    let crop = { x: 0, y: 0, side: 0 };
    let dragPoint = null;

    function clampCrop() {
        const maxX = Math.max(0, sourceImage.naturalWidth - crop.side);
        const maxY = Math.max(0, sourceImage.naturalHeight - crop.side);
        crop.x = Math.max(0, Math.min(maxX, crop.x));
        crop.y = Math.max(0, Math.min(maxY, crop.y));
    }

    function drawAvatarCrop() {
        if (!sourceImage) return;
        clampCrop();
        avatarContext.clearRect(0, 0, avatarCanvas.width, avatarCanvas.height);
        avatarContext.drawImage(sourceImage, crop.x, crop.y, crop.side, crop.side, 0, 0, avatarCanvas.width, avatarCanvas.height);
    }

    function chooseAvatarImage() {
        avatarFileInput.value = '';
        avatarFileInput.click();
    }

    document.getElementById('open-avatar-editor')?.addEventListener('click', () => {
        avatarDialog.showModal();
        chooseAvatarImage();
    });
    document.getElementById('choose-avatar-file')?.addEventListener('click', chooseAvatarImage);
    document.getElementById('cancel-avatar-edit')?.addEventListener('click', () => avatarDialog.close());
    avatarFileInput.addEventListener('change', () => {
        const file = avatarFileInput.files?.[0];
        if (!file) return;
        sourceImage = null;
        saveAvatarButton.disabled = true;
        avatarZoom.disabled = true;
        const imageUrl = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            if (sourceImage?.src.startsWith('blob:')) URL.revokeObjectURL(sourceImage.src);
            sourceImage = image;
            crop.side = Math.min(image.naturalWidth, image.naturalHeight);
            crop.x = (image.naturalWidth - crop.side) / 2;
            crop.y = (image.naturalHeight - crop.side) / 2;
            avatarZoom.value = '1';
            avatarZoom.disabled = false;
            saveAvatarButton.disabled = false;
            drawAvatarCrop();
        };
        image.onerror = () => URL.revokeObjectURL(imageUrl);
        image.src = imageUrl;
    });
    avatarZoom.addEventListener('input', () => {
        if (!sourceImage) return;
        const centerX = crop.x + crop.side / 2;
        const centerY = crop.y + crop.side / 2;
        crop.side = Math.min(sourceImage.naturalWidth, sourceImage.naturalHeight) / Number(avatarZoom.value);
        crop.x = centerX - crop.side / 2;
        crop.y = centerY - crop.side / 2;
        drawAvatarCrop();
    });
    avatarCanvas.addEventListener('pointerdown', event => {
        if (!sourceImage) return;
        dragPoint = { x: event.clientX, y: event.clientY };
        avatarCanvas.setPointerCapture(event.pointerId);
    });
    avatarCanvas.addEventListener('pointermove', event => {
        if (!sourceImage || !dragPoint) return;
        const rect = avatarCanvas.getBoundingClientRect();
        const scale = crop.side / rect.width;
        crop.x -= (event.clientX - dragPoint.x) * scale;
        crop.y -= (event.clientY - dragPoint.y) * scale;
        dragPoint = { x: event.clientX, y: event.clientY };
        drawAvatarCrop();
    });
    avatarCanvas.addEventListener('pointerup', () => { dragPoint = null; });
    avatarCanvas.addEventListener('pointercancel', () => { dragPoint = null; });
    avatarForm.addEventListener('submit', event => {
        if (!sourceImage) return;
        event.preventDefault();
        saveAvatarButton.disabled = true;
        avatarCanvas.toBlob(blob => {
            if (!blob) {
                saveAvatarButton.disabled = false;
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
            avatarFileInput.files = transfer.files;
            avatarForm.submit();
        }, 'image/jpeg', 0.92);
    });
})();
