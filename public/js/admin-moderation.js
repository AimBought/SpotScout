(() => {
    if (typeof L === 'undefined') return;

    document.querySelectorAll('.pending-spot-map').forEach(element => {
        const latitude = Number(element.dataset.latitude);
        const longitude = Number(element.dataset.longitude);
        const map = L.map(element).setView([latitude, longitude], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
        L.marker([latitude, longitude]).addTo(map).bindPopup(element.dataset.title);
    });

    const pendingLightbox = document.getElementById('pending-image-lightbox');
    const pendingLightboxImage = document.getElementById('pending-lightbox-image');
    if (pendingLightbox && pendingLightboxImage) {
        let activePendingImages = [];
        let activePendingIndex = 0;
        function showPendingLightboxImage(index) {
            activePendingIndex = (index + activePendingImages.length) % activePendingImages.length;
            pendingLightboxImage.src = activePendingImages[activePendingIndex].path;
            document.getElementById('pending-lightbox-author').textContent = `Dodano przez ${activePendingImages[activePendingIndex].author_name || 'Użytkownik'}`;
        }
        document.querySelectorAll('.pending-spot-gallery').forEach(gallery => {
            const images = JSON.parse(gallery.dataset.images);
            const image = gallery.querySelector('.pending-spot-gallery-image');
            const counter = gallery.querySelector('.pending-gallery-count');
            let index = 0;
            const showImage = nextIndex => {
                index = (nextIndex + images.length) % images.length;
                image.src = images[index].path;
                counter.textContent = `${index + 1} / ${images.length}`;
                gallery.querySelector('.pending-gallery-author').textContent = `Dodano przez ${images[index].author_name || 'Użytkownik'}`;
            };
            gallery.querySelector('.pending-gallery-previous').addEventListener('click', () => showImage(index - 1));
            gallery.querySelector('.pending-gallery-next').addEventListener('click', () => showImage(index + 1));
            const openLightbox = () => {
                activePendingImages = images;
                showPendingLightboxImage(index);
                pendingLightbox.showModal();
            };
            image.addEventListener('click', openLightbox);
            image.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openLightbox();
                }
            });
        });
        document.getElementById('pending-lightbox-previous')?.addEventListener('click', () => showPendingLightboxImage(activePendingIndex - 1));
        document.getElementById('pending-lightbox-next')?.addEventListener('click', () => showPendingLightboxImage(activePendingIndex + 1));
        document.getElementById('pending-lightbox-close')?.addEventListener('click', () => pendingLightbox.close());
        pendingLightbox.addEventListener('click', event => { if (event.target === pendingLightbox) pendingLightbox.close(); });
    }

    const contributionLightbox = document.getElementById('pending-contribution-lightbox');
    if (contributionLightbox) {
        document.querySelectorAll('.pending-contribution-image-button').forEach(button => button.addEventListener('click', () => {
            document.getElementById('pending-contribution-lightbox-image').src = button.dataset.imageSrc;
            contributionLightbox.showModal();
        }));
        document.getElementById('pending-contribution-lightbox-close')?.addEventListener('click', () => contributionLightbox.close());
        contributionLightbox.addEventListener('click', event => { if (event.target === contributionLightbox) contributionLightbox.close(); });
    }

    const reportsConfig = document.getElementById('report-location-map-data');
    if (!reportsConfig) return;
    for (const report of JSON.parse(reportsConfig.textContent)) {
        const map = L.map(`report-location-map-${report.id}`).setView(report.proposed, 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
        const bounds = [report.proposed];
        L.marker(report.proposed).addTo(map).bindPopup('Proponowana lokalizacja');
        if (report.current[0] !== null && report.current[1] !== null) {
            L.marker(report.current).addTo(map).bindPopup('Obecna lokalizacja');
            bounds.push(report.current);
        }
        map.fitBounds(bounds, {padding: [28, 28], maxZoom: 15});
    }
})();
