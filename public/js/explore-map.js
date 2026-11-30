(() => {
    const mapElement = document.getElementById('explore-map');
    if (!mapElement || typeof L === 'undefined') return;

    const configElement = document.getElementById('explore-map-data');
    const spots = configElement ? JSON.parse(configElement.textContent) : [];
    const map = L.map(mapElement).setView([52.1, 19.4], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const markers = new Map();
    spots.filter(spot => spot.latitude !== null && spot.longitude !== null).forEach(spot => {
        const popup = document.createElement('a');
        popup.href = `/spot/details/${spot.id}`;
        popup.textContent = spot.title;
        markers.set(String(spot.id), L.marker([spot.latitude, spot.longitude]).bindPopup(popup));
    });
    window.spotScoutExplore = { spots, map, markers };
    if (markers.size) map.fitBounds([...markers.values()].map(marker => marker.getLatLng()), {padding: [24, 24]});
})();
