/**
 * Wyszukiwanie, filtrowanie i sortowanie spotów na stronie Explore bez przeładowania strony.
 *
 * Filtry z nagłówka (fraza, kategorie, minimalna liczba upvote'ów, sortowanie, promień od punktu
 * wybranego na mapie) ukrywają niepasujące karty i pinezki. Adres strony zapamiętuje frazę
 * i kategorie, więc odświeżenie lub udostępnienie linku zachowuje wyniki.
 */
import {POLAND_VIEW, enableKeyboardPicking, formatPosition} from './modules/map.js';

const FIT_OPTIONS = {padding: [24, 24], maxZoom: 15};
const NO_POINT_SELECTED = 'Punkt nie został wybrany';

/**
 * @param {{map: L.Map, markers: Map<string, L.Marker>}} exploreMap
 * @param {Array<{id: number, title: string, categories: string[]}>} spots
 * @param {{showFirstPage: function(HTMLElement[]): void, update: function(HTMLElement[]): void}} pagination
 */
export function initSpotFilters({map, markers}, spots, pagination) {
    const form = document.getElementById('spot-search-form');
    const searchInput = document.getElementById('search-spots');
    if (!form || !searchInput) return;

    const categoryInputs = [...form.querySelectorAll('.search-filter input[name="categories[]"]')];
    const filter = form.querySelector('.search-filter');
    const filterPanel = document.getElementById('filterPanel');
    const siteHeader = document.querySelector('.site-header');
    const minUpvotesInput = document.getElementById('minUpvotesInput');
    const sortSelect = document.getElementById('spotSortSelect');
    const radiusSelect = document.getElementById('radiusSelect');
    const pickLocationButton = document.getElementById('pickLocationBtn');
    const locationPickStatus = document.getElementById('locationPickStatus');
    const clearFiltersButton = document.getElementById('clearFiltersBtn');
    const clearLocationButton = document.getElementById('clearLocationBtn');
    const activeFilterCount = document.getElementById('filterActiveCount');
    const spotsGrid = document.querySelector('.spots-grid');
    const noResultsMessage = document.getElementById('spot-search-empty');

    const cards = new Map([...document.querySelectorAll('.spots-grid [data-spot-id]')].map(card => [card.dataset.spotId, card]));
    const originalOrder = new Map([...cards.keys()].map((id, index) => [id, index]));

    let searchCenter = null;
    let radiusCircle = null;
    let centerMarker = null;
    let isPickingLocation = false;

    const radiusMeters = () => Number.parseFloat(radiusSelect?.value ?? '10') * 1000;
    const upvoteCount = card => Number.parseInt(card.dataset.upvotes || '0', 10);

    function readCriteria() {
        const minUpvotes = minUpvotesInput?.value.trim() ?? '';

        return {
            query: searchInput.value.trim().toLocaleLowerCase(),
            categories: categoryInputs.filter(input => input.checked).map(input => input.value.trim().toLocaleLowerCase()),
            minUpvotes: minUpvotes === '' ? null : Number.parseInt(minUpvotes, 10),
        };
    }

    function hasActiveFilters(criteria) {
        return criteria.query !== '' || criteria.categories.length > 0 || criteria.minUpvotes !== null || searchCenter !== null;
    }

    function cardCategories(card, spot) {
        const fromCard = (card.dataset.category || '').split(',').map(category => category.trim().toLocaleLowerCase()).filter(Boolean);
        if (fromCard.length > 0) return fromCard;

        return Array.isArray(spot.categories) ? spot.categories.map(category => String(category).trim().toLocaleLowerCase()) : [];
    }

    function isWithinRadius(card) {
        if (searchCenter === null) return true;
        const latitude = Number.parseFloat(card.dataset.lat || '');
        const longitude = Number.parseFloat(card.dataset.lng || '');

        return Number.isFinite(latitude) && Number.isFinite(longitude) && map.distance(searchCenter, [latitude, longitude]) <= radiusMeters();
    }

    function cardMatches(card, spot, criteria) {
        const categories = cardCategories(card, spot);
        const title = (card.dataset.title || spot.title || '').toLocaleLowerCase();
        const matchesQuery = criteria.query === ''
            || title.includes(criteria.query)
            || categories.some(category => category.includes(criteria.query));
        const matchesCategories = criteria.categories.length === 0
            || criteria.categories.some(category => categories.includes(category));
        const matchesUpvotes = criteria.minUpvotes === null
            || (Number.isFinite(criteria.minUpvotes) && upvoteCount(card) >= criteria.minUpvotes);

        return matchesQuery && matchesCategories && matchesUpvotes && isWithinRadius(card);
    }

    /**
     * Pokazuje pasujące karty i pinezki.
     * @param {{afterVote?: boolean}} options afterVote: zostaje bieżąca strona i widok mapy
     */
    function applyFilters({afterVote = false} = {}) {
        const criteria = readCriteria();
        const matchingCards = [];
        const visiblePositions = [];

        spots.forEach(spot => {
            const card = cards.get(String(spot.id));
            if (!card) return;

            const visible = cardMatches(card, spot, criteria);
            card.dataset.filterMatch = String(visible);
            if (visible) matchingCards.push(card);

            const marker = markers.get(String(spot.id));
            if (!marker) return;
            if (visible) {
                marker.addTo(map);
                visiblePositions.push(marker.getLatLng());
            } else {
                map.removeLayer(marker);
            }
        });

        if (!afterVote) fitMapToResults(visiblePositions);
        if (noResultsMessage) noResultsMessage.hidden = matchingCards.length > 0 || !hasActiveFilters(criteria);
        updateActiveFilterCount(criteria);
        sortCards(matchingCards);
        if (afterVote) pagination.update(matchingCards);
        else pagination.showFirstPage(matchingCards);
        syncUrl();
    }

    function fitMapToResults(visiblePositions) {
        if (searchCenter !== null && radiusCircle !== null) map.fitBounds(radiusCircle.getBounds(), FIT_OPTIONS);
        else if (visiblePositions.length > 0) map.fitBounds(visiblePositions, FIT_OPTIONS);
        else map.setView(POLAND_VIEW.center, POLAND_VIEW.zoom);
    }

    /** Ustawia karty w kolejności sortowania (appendChild przenosi istniejący element) i tak samo porządkuje wyniki. */
    function sortCards(matchingCards) {
        if (!spotsGrid) return;

        const sortMode = sortSelect?.value ?? 'default';
        const sorted = [...cards.entries()].sort(([idA, cardA], [idB, cardB]) => {
            const byOriginalOrder = originalOrder.get(idA) - originalOrder.get(idB);
            if (sortMode === 'default') return byOriginalOrder;
            const byVotes = sortMode === 'upvotes-desc' ? upvoteCount(cardB) - upvoteCount(cardA) : upvoteCount(cardA) - upvoteCount(cardB);

            return byVotes || byOriginalOrder;
        });
        sorted.forEach(([, card]) => spotsGrid.appendChild(card));

        const rank = new Map(sorted.map(([, card], index) => [card, index]));
        matchingCards.sort((cardA, cardB) => rank.get(cardA) - rank.get(cardB));
    }

    function updateActiveFilterCount(criteria) {
        const count = criteria.categories.length
            + (criteria.query !== '' ? 1 : 0)
            + (criteria.minUpvotes !== null ? 1 : 0)
            + (sortSelect && sortSelect.value !== 'default' ? 1 : 0)
            + (searchCenter !== null ? 1 : 0);

        if (activeFilterCount) {
            activeFilterCount.textContent = String(count);
            activeFilterCount.hidden = count === 0;
        }
        if (clearLocationButton) clearLocationButton.hidden = searchCenter === null;
    }

    /** Zapisuje frazę i kategorie w adresie bez przeładowania i bez nowego wpisu w historii. */
    function syncUrl() {
        const url = new URL(window.location.href);
        const query = searchInput.value.trim();
        if (query !== '') url.searchParams.set('q', query);
        else url.searchParams.delete('q');
        url.searchParams.delete('categories[]');
        categoryInputs.filter(input => input.checked).forEach(input => url.searchParams.append('categories[]', input.value));
        window.history.replaceState({}, '', url);
    }

    function startPickingLocation(event) {
        isPickingLocation = true;
        map.getContainer().classList.add('is-picking-location');
        pickLocationButton?.setAttribute('aria-pressed', 'true');
        if (locationPickStatus) locationPickStatus.textContent = 'Kliknij mapę albo przesuń ją strzałkami i naciśnij Enter, aby wybrać środek promienia';
        // Przycisk naciśnięty z klawiatury (detail = 0): panel się zamyka, a fokus przechodzi na mapę,
        // gdzie Enter wybiera środek widoku.
        if (event?.detail === 0) {
            if (filter) filter.open = false;
            map.getContainer().focus();
        }
    }

    function stopPickingLocation() {
        isPickingLocation = false;
        map.getContainer().classList.remove('is-picking-location');
        pickLocationButton?.setAttribute('aria-pressed', 'false');
    }

    function setSearchCenter(position) {
        removeSearchCenter();
        searchCenter = position;
        radiusCircle = L.circle(position, {radius: radiusMeters()}).addTo(map);
        centerMarker = L.marker(position, {alt: 'Środek promienia', keyboard: false, interactive: false}).addTo(map);
        if (locationPickStatus) locationPickStatus.textContent = `Wybrano punkt (${position.lat.toFixed(4)}, ${position.lng.toFixed(4)})`;
    }

    function removeSearchCenter() {
        if (radiusCircle) map.removeLayer(radiusCircle);
        if (centerMarker) map.removeLayer(centerMarker);
        radiusCircle = null;
        centerMarker = null;
        searchCenter = null;
        if (locationPickStatus) locationPickStatus.textContent = NO_POINT_SELECTED;
    }

    function resetFilters() {
        searchInput.value = '';
        categoryInputs.forEach(input => { input.checked = false; });
        if (minUpvotesInput) minUpvotesInput.value = '';
        if (sortSelect) sortSelect.value = 'default';
        if (radiusSelect) radiusSelect.value = '10';
        stopPickingLocation();
        removeSearchCenter();
        applyFilters();
    }

    /** Panel filtrów ma pozycję fixed: ustawiamy go pod przyciskiem, nie wychodząc poza okno. */
    function positionFilterPanel() {
        if (!filter?.open || !filterPanel) return;
        const trigger = filter.querySelector('.search-filter-button');
        if (!trigger) return;

        const triggerBounds = trigger.getBoundingClientRect();
        const panelWidth = filterPanel.getBoundingClientRect().width;
        const margin = 8;
        const left = Math.max(margin, Math.min(triggerBounds.right - panelWidth, window.innerWidth - panelWidth - margin));
        filterPanel.style.left = `${left}px`;
        filterPanel.style.top = `${triggerBounds.bottom + margin}px`;
    }

    filter?.addEventListener('toggle', () => {
        siteHeader?.classList.toggle('has-open-search-filter', filter.open);
        positionFilterPanel();
    });
    window.addEventListener('resize', positionFilterPanel);
    window.addEventListener('scroll', positionFilterPanel, {passive: true});

    form.addEventListener('submit', event => {
        // Na stronie Explore wyniki filtrują się na miejscu; na innych stronach formularz przechodzi do /explore.
        event.preventDefault();
        applyFilters();
        if (filter) filter.open = false;
    });
    searchInput.addEventListener('input', () => applyFilters());
    categoryInputs.forEach(input => input.addEventListener('change', () => applyFilters()));
    minUpvotesInput?.addEventListener('input', () => applyFilters());
    sortSelect?.addEventListener('change', () => applyFilters());
    radiusSelect?.addEventListener('change', () => {
        radiusCircle?.setRadius(radiusMeters());
        applyFilters();
    });

    pickLocationButton?.addEventListener('click', startPickingLocation);
    enableKeyboardPicking(map, center => {
        if (!isPickingLocation) return null;
        setSearchCenter(center);
        stopPickingLocation();
        applyFilters();
        return `Wybrano środek promienia: ${formatPosition(center)}. Lista spotów została przefiltrowana.`;
    }, 'Po naciśnięciu w filtrach przycisku „Wybierz punkt na mapie”: przesuń mapę strzałkami i naciśnij Enter, aby wybrać środek promienia.');
    map.on('click', event => {
        if (!isPickingLocation) return;
        setSearchCenter(event.latlng);
        stopPickingLocation();
        applyFilters();
    });
    clearLocationButton?.addEventListener('click', () => {
        removeSearchCenter();
        applyFilters();
    });
    clearFiltersButton?.addEventListener('click', resetFilters);

    // upvotes.js wysyła to zdarzenie po zapisaniu głosu: zmiana liczby głosów wpływa na filtr i sortowanie.
    document.addEventListener('spot-upvote-updated', () => applyFilters({afterVote: true}));

    applyFilters();
}
