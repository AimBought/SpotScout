(() => {
    document.querySelectorAll('.edit-photo-delete-form').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm('Usunąć to zdjęcie?')) event.preventDefault();
        });
    });
    const mapElement = document.getElementById('edit-spot-map');
    if (!mapElement || typeof L === 'undefined') return;

    const latitudeInput = document.getElementById('spot-latitude');
    const longitudeInput = document.getElementById('spot-longitude');
    const initialLatitude = Number(latitudeInput.value) || 52.2297;
    const initialLongitude = Number(longitudeInput.value) || 21.0122;
    const map = L.map(mapElement).setView([initialLatitude, initialLongitude], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    const marker = L.marker([initialLatitude, initialLongitude]).addTo(map);
    map.on('click', event => {
        latitudeInput.value = event.latlng.lat.toFixed(8);
        longitudeInput.value = event.latlng.lng.toFixed(8);
        marker.setLatLng(event.latlng);
    });
})();
