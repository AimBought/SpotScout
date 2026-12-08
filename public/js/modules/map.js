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

const LOCATION_PICKER_INSTRUCTIONS = 'Przesuń mapę strzałkami, przybliż klawiszami plus i minus, '
    + 'a następnie naciśnij Enter, aby ustawić lokalizację na środku mapy. '
    + 'Współrzędne można też wpisać w pola pod mapą.';

export function isLeafletAvailable() {
    return typeof window.L !== 'undefined';
}

/** Tworzy mapę z kafelkami OpenStreetMap i ustawia jej widok. */
export function createMap(element, center = POLAND_VIEW.center, zoom = POLAND_VIEW.zoom) {
    // Przy systemowym ograniczeniu ruchu mapa przybliża się i przesuwa bez animacji.
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animate = !reduceMotion;
    const map = L.map(element, {zoomAnimation: animate, fadeAnimation: animate, markerZoomAnimation: animate})
        .setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);
    raiseFocusedMarker(map);

    return map;
}

/**
 * Pinezka z fokusem klawiatury wysuwa się nad sąsiednie pinezki, żeby nic jej nie zasłaniało
 * (WCAG 2.4.11). Leaflet ustawia kolejność pinezek sam, więc zmieniamy ją przez setZIndexOffset().
 */
function raiseFocusedMarker(map) {
    const markerFor = element => {
        let found = null;
        map.eachLayer(layer => {
            if (layer instanceof L.Marker && layer.getElement() === element) found = layer;
        });
        return found;
    };
    const container = map.getContainer();
    container.addEventListener('focusin', event => markerFor(event.target)?.setZIndexOffset(1000));
    container.addEventListener('focusout', event => markerFor(event.target)?.setZIndexOffset(0));
}

/**
 * Wybór punktu z klawiatury: na mapie z fokusem strzałki przesuwają widok, a + i − go przybliżają
 * (obsługa Leafleta). Enter lub spacja wybiera środek widoku, zaznaczony celownikiem (CSS).
 * Instrukcja i komunikat o wyniku są w ukrytych akapitach, które czyta czytnik ekranu.
 *
 * @param {L.Map} map
 * @param {function(L.LatLng): ?string} onPick dostaje środek widoku, zwraca komunikat albo null (nic nie wybrano)
 * @param {string} instructions opis obsługi z klawiatury
 * @returns {{announce: function(string): void}}
 */
export function enableKeyboardPicking(map, onPick, instructions) {
    const container = map.getContainer();
    const help = document.createElement('p');
    help.className = 'sr-only';
    help.id = `${container.id}-keyboard-help`;
    help.textContent = instructions;
    const status = document.createElement('p');
    status.className = 'sr-only';
    status.setAttribute('role', 'status');
    container.after(help, status);
    const descriptionIds = [container.getAttribute('aria-describedby'), help.id].filter(Boolean);
    container.setAttribute('aria-describedby', descriptionIds.join(' '));

    container.addEventListener('keydown', event => {
        // Tylko na samej mapie: Enter na przycisku przybliżenia albo na pinezce działa po swojemu.
        if (event.target !== container || (event.key !== 'Enter' && event.key !== ' ')) return;
        const message = onPick(map.getCenter());
        if (message === null) return;
        event.preventDefault();
        status.textContent = message;
    });

    return {announce: message => { status.textContent = message; }};
}

/** Współrzędne w formacie z formularzy (do 5 miejsc po przecinku, ok. 1 m). */
export function formatPosition(position) {
    return `${position.lat.toFixed(5)}, ${position.lng.toFixed(5)}`;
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
 * Wybór lokalizacji na mapie: kliknięciem, z klawiatury (Enter na środku widoku) albo przez wpisanie
 * współrzędnych w widoczne pola. Wybrane współrzędne trafiają do pól formularza, a pinezka przesuwa
 * się w to miejsce (albo powstaje przy pierwszym wyborze).
 *
 * Po wyborze na mapie pola dostają zdarzenie `change`, więc walidacja formularza od razu
 * aktualizuje komunikat o błędzie lokalizacji.
 *
 * @returns {{moveMarker: function([number, number]): void}}
 */
export function createLocationPicker(map, {latitudeInput, longitudeInput, initialPosition = null}) {
    // Pinezka tylko pokazuje wybór: nie przyjmuje fokusu ani kliknięć, które trafiają do mapy.
    const markerOptions = {alt: 'Wybrana lokalizacja', keyboard: false, interactive: false};
    let marker = initialPosition ? L.marker(initialPosition, markerOptions).addTo(map) : null;

    const moveMarker = position => {
        if (marker) marker.setLatLng(position);
        else marker = L.marker(position, markerOptions).addTo(map);
    };

    const pick = latlng => {
        // Mapę można przewinąć poza zakres −180…180. wrap() sprowadza długość do tego zakresu,
        // żeby serwer nie odrzucił lokalizacji wskazanej na „kolejnej kopii” świata.
        const position = latlng.wrap();
        latitudeInput.value = position.lat.toFixed(8);
        longitudeInput.value = position.lng.toFixed(8);
        moveMarker(latlng);
        latitudeInput.dispatchEvent(new Event('change', {bubbles: true}));
        return `Ustawiono lokalizację: ${formatPosition(position)}`;
    };

    map.getContainer().classList.add('is-picking-location');
    map.on('click', event => pick(event.latlng));
    enableKeyboardPicking(map, pick, LOCATION_PICKER_INSTRUCTIONS);

    // Współrzędne wpisane ręcznie przesuwają pinezkę i widok. Zdarzenie wysłane po wyborze
    // na mapie (isTrusted = false) nie przesuwa widoku ponownie.
    const moveToTypedCoordinates = event => {
        if (!event.isTrusted) return;
        const position = readCoordinates(latitudeInput, longitudeInput);
        if (position === null) return;
        moveMarker(position);
        map.panTo(position);
    };
    latitudeInput.addEventListener('change', moveToTypedCoordinates);
    longitudeInput.addEventListener('change', moveToTypedCoordinates);

    return {moveMarker};
}
