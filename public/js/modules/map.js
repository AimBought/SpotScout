/**
 * Wspólna obsługa map Leaflet z kafelkami OpenStreetMap.
 *
 * Biblioteka Leaflet ładuje się w <head> jako zwykły skrypt i udostępnia globalny obiekt L.
 * Moduł sięga po L dopiero w wywołanych funkcjach, więc można go importować także na stronach
 * bez mapy.
 */

/** Środek i przybliżenie mapy całej Polski. */
export const POLAND_VIEW = {center: [52.1, 19.4], zoom: 6};

/** Środek mapy, gdy spot nie ma jeszcze współrzędnych. */
export const DEFAULT_SPOT_CENTER = [52.2297, 21.0122];

export function isLeafletAvailable() {
    return typeof window.L !== 'undefined';
}

/** Tworzy mapę z kafelkami OpenStreetMap i ustawia jej widok. */
export function createMap(element, center = POLAND_VIEW.center, zoom = POLAND_VIEW.zoom) {
    const map = L.map(element).setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    return map;
}

/**
 * Para współrzędnych z pól formularza albo null, gdy któraś jest pusta, nie jest liczbą
 * lub wychodzi poza zakres (szerokość −90…90, długość −180…180), tak jak sprawdza serwer.
 */
export function readCoordinates(latitudeInput, longitudeInput) {
    if (latitudeInput.value.trim() === '' || longitudeInput.value.trim() === '') return null;

    const latitude = Number(latitudeInput.value);
    const longitude = Number(longitudeInput.value);
    const isValid = Number.isFinite(latitude) && Number.isFinite(longitude)
        && Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180;

    return isValid ? [latitude, longitude] : null;
}

/**
 * Wybór lokalizacji kliknięciem w mapę: współrzędne trafiają do pól formularza,
 * a pinezka przesuwa się w kliknięte miejsce (albo powstaje przy pierwszym kliknięciu).
 *
 * Po zmianie pól wysyłane jest zdarzenie `change`, więc walidacja formularza od razu
 * aktualizuje komunikat o błędzie lokalizacji.
 *
 * @returns {{moveMarker: function([number, number]): void}}
 */
export function createLocationPicker(map, {latitudeInput, longitudeInput, initialPosition = null}) {
    let marker = initialPosition ? L.marker(initialPosition).addTo(map) : null;

    const moveMarker = position => {
        if (marker) marker.setLatLng(position);
        else marker = L.marker(position).addTo(map);
    };

    map.on('click', event => {
        // Mapę można przewinąć poza zakres −180…180. wrap() sprowadza długość do tego zakresu,
        // żeby serwer nie odrzucił lokalizacji wskazanej na „kolejnej kopii” świata.
        const position = event.latlng.wrap();
        latitudeInput.value = position.lat.toFixed(8);
        longitudeInput.value = position.lng.toFixed(8);
        moveMarker(event.latlng);
        latitudeInput.dispatchEvent(new Event('change', {bubbles: true}));
    });

    return {moveMarker};
}
