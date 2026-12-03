(() => {
    const mapElement = document.getElementById('spot-map');
    const spotAddForm = document.getElementById('spot-add-form');
    if (!mapElement || !spotAddForm || typeof L === 'undefined') return;

    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const locationError = document.getElementById('spot-location-error');
    const map = L.map(mapElement).setView([52.1, 19.4], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker;
    // Po błędzie walidacji formularz wraca z zapisaną lokalizacją: pokaż ją na mapie.
    const savedLatitude = Number.parseFloat(latitudeInput.value);
    const savedLongitude = Number.parseFloat(longitudeInput.value);
    if (Number.isFinite(savedLatitude) && Number.isFinite(savedLongitude)) {
        marker = L.marker([savedLatitude, savedLongitude]).addTo(map);
        map.setView([savedLatitude, savedLongitude], 14);
    }

    map.on('click', event => {
        latitudeInput.value = event.latlng.lat.toFixed(8);
        longitudeInput.value = event.latlng.lng.toFixed(8);
        locationError.hidden = true;
        mapElement.removeAttribute('aria-invalid');
        if (marker) marker.setLatLng(event.latlng);
        else marker = L.marker(event.latlng).addTo(map);
    });

    spotAddForm.addEventListener('submit', event => {
        if (latitudeInput.value !== '' && longitudeInput.value !== '') return;
        event.preventDefault();
        locationError.hidden = false;
        mapElement.setAttribute('aria-invalid', 'true');
        locationError.focus();
    });
})();
