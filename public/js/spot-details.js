(() => {
    const configElement = document.getElementById('spot-details-config');
    if (!configElement) return;
    const config = JSON.parse(configElement.textContent);
    const reportDialog = document.getElementById('report-dialog');
    const deleteSpotDialog = document.getElementById('delete-spot-dialog');
    document.getElementById('open-delete-spot')?.addEventListener('click', () => deleteSpotDialog?.showModal());
    document.getElementById('close-delete-spot')?.addEventListener('click', () => deleteSpotDialog?.close());

    let reportLocationMap = null;
    let reportLocationMarker = null;
    const reportTypeSelect = document.getElementById('report-type');
    const reportLocationPicker = document.getElementById('report-location-picker');
    const reportPhotoPicker = document.getElementById('report-photo-picker');
    function initReportLocationMap() {
        if (reportLocationMap) {
            reportLocationMap.invalidateSize();
            return;
        }
        const initialCenter = config.latitude !== null && config.longitude !== null
            ? [config.latitude, config.longitude]
            : [52.2297, 21.0122];
        reportLocationMap = L.map('report-location-map').setView(initialCenter, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(reportLocationMap);
        if (config.latitude !== null && config.longitude !== null) L.marker(initialCenter).addTo(reportLocationMap).bindPopup('Obecna lokalizacja');
        reportLocationMap.on('click', event => {
            const { lat, lng } = event.latlng;
            document.getElementById('report-proposed-latitude').value = lat.toFixed(8);
            document.getElementById('report-proposed-longitude').value = lng.toFixed(8);
            if (reportLocationMarker) reportLocationMarker.setLatLng(event.latlng);
            else reportLocationMarker = L.marker(event.latlng).addTo(reportLocationMap);
        });
    }

    document.getElementById('open-report-dialog')?.addEventListener('click', () => reportDialog?.showModal());
    document.getElementById('close-report-dialog')?.addEventListener('click', () => reportDialog?.close());
    reportTypeSelect?.addEventListener('change', () => {
        const isLocationReport = reportTypeSelect.value === 'location';
        reportLocationPicker.hidden = !isLocationReport;
        reportPhotoPicker.hidden = reportTypeSelect.value !== 'photo';
        document.getElementById('report-proposed-latitude').required = isLocationReport;
        document.getElementById('report-proposed-longitude').required = isLocationReport;
        if (isLocationReport) requestAnimationFrame(initReportLocationMap);
    });
    document.querySelector('.spot-report-form')?.addEventListener('submit', event => {
        if (reportTypeSelect.value === 'location'
            && (!document.getElementById('report-proposed-latitude').value || !document.getElementById('report-proposed-longitude').value)) {
            event.preventDefault();
            alert('Zaznacz proponowaną lokalizację na mapie.');
            return;
        }
        if (reportTypeSelect.value === 'photo' && reportPhotoPicker.querySelectorAll('input[name="photo_keys[]"]:checked').length === 0) {
            event.preventDefault();
            alert('Zaznacz przynajmniej jedno zdjęcie.');
        }
    });

    if (config.latitude !== null && config.longitude !== null) {
        const locationMap = L.map('spot-location-map').setView([config.latitude, config.longitude], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(locationMap);
        L.marker([config.latitude, config.longitude]).addTo(locationMap).bindPopup(config.title);
    }

    const galleryImages = config.images;
    if (galleryImages.length === 0) return;
    let galleryIndex = 0;
    const galleryImage = document.getElementById('gallery-image');
    const lightbox = document.getElementById('spot-lightbox');
    function showGalleryImage(index) {
        galleryIndex = (index + galleryImages.length) % galleryImages.length;
        const image = galleryImages[galleryIndex];
        galleryImage.src = image.path;
        document.getElementById('gallery-current').textContent = String(galleryIndex + 1);
        const contributor = document.getElementById('gallery-contributor');
        contributor.replaceChildren(document.createTextNode('Dodano przez '));
        if (image.contributor_user_id !== null) {
            const contributorLink = document.createElement('a');
            contributorLink.href = `/users/${Number(image.contributor_user_id)}`;
            contributorLink.textContent = image.author_name || 'Użytkownik';
            contributor.appendChild(contributorLink);
        } else contributor.appendChild(document.createTextNode(image.author_name || 'Użytkownik'));
        document.getElementById('gallery-image-status').textContent = image.status === 'pending' ? 'Oczekuje na weryfikację' : (image.status === 'rejected' ? 'Zdjęcie odrzucone' : '');
    }
    function updateGalleryDeleteButton() {
        const deleteForm = document.getElementById('delete-gallery-photo-form');
        if (!deleteForm) return;
        const image = galleryImages[galleryIndex];
        const photoAuthorId = image.contributor_user_id === null ? null : Number(image.contributor_user_id);
        deleteForm.hidden = !(config.spotOwner || config.moderator || photoAuthorId === config.userId);
        document.getElementById('gallery-photo-key').value = image.is_cover ? 'cover' : String(image.image_id);
        const reasonInput = deleteForm.querySelector('.gallery-delete-reason');
        if (reasonInput) reasonInput.required = config.moderator && !config.spotOwner;
    }

    const galleryDeleteDialog = document.getElementById('gallery-delete-dialog');
    document.getElementById('open-gallery-delete')?.addEventListener('click', event => {
        if (event.currentTarget.type === 'button' && galleryDeleteDialog) galleryDeleteDialog.showModal();
    });
    document.getElementById('cancel-gallery-delete')?.addEventListener('click', () => galleryDeleteDialog?.close());
    showGalleryImage(0);
    updateGalleryDeleteButton();
    galleryImage?.addEventListener('click', () => {
        document.getElementById('spot-lightbox-image').src = galleryImages[galleryIndex].path;
        lightbox.showModal();
    });
    document.getElementById('spot-lightbox-close')?.addEventListener('click', () => lightbox?.close());
    lightbox?.addEventListener('click', event => { if (event.target === lightbox) lightbox.close(); });
    if (galleryImages.length > 1) {
        document.getElementById('gallery-previous')?.addEventListener('click', () => { showGalleryImage(galleryIndex - 1); updateGalleryDeleteButton(); });
        document.getElementById('gallery-next')?.addEventListener('click', () => { showGalleryImage(galleryIndex + 1); updateGalleryDeleteButton(); });
    }
})();
