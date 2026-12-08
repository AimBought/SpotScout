/**
 * Mapa na stronie Explore: pinezka z odnośnikiem dla każdego spotu ze współrzędnymi.
 */
import {createMap} from './modules/map.js';

/**
 * @param {HTMLElement} element kontener mapy
 * @param {Array<{id: number, title: string, latitude: ?number, longitude: ?number}>} spots
 * @returns {{map: L.Map, markers: Map<string, L.Marker>}} markery według identyfikatora spotu
 */
export function createExploreMap(element, spots) {
    const map = createMap(element);
    const markers = new Map();

    spots.filter(spot => spot.latitude !== null && spot.longitude !== null).forEach(spot => {
        // Treść dymka budowana z elementów DOM, a tytuł wstawiany przez textContent (bez ryzyka XSS).
        const popup = document.createElement('a');
        popup.href = `/spot/details/${spot.id}`;
        popup.textContent = spot.title;
        // Pinezka otwiera ten sam spot co karta pod mapą, więc nie dubluje jej w kolejności Tab
        // (keyboard: false). Pinezki często na siebie nachodzą, a karta jest pełnowymiarowym celem
        // z tym samym odnośnikiem (wyjątek „równoważna kontrolka” w WCAG 2.5.8). alt to nazwa pinezki.
        const marker = L.marker([spot.latitude, spot.longitude], {alt: spot.title, keyboard: false});
        markers.set(String(spot.id), marker.bindPopup(popup));
    });

    if (markers.size > 0) {
        map.fitBounds([...markers.values()].map(marker => marker.getLatLng()), {padding: [24, 24]});
    }

    return {map, markers};
}
