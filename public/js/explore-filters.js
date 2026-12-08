/**
 * Wyszukiwanie, filtrowanie i sortowanie spotów na stronie Explore bez przeładowania strony.
 *
 * Filtry z nagłówka (fraza, kategorie, minimalna liczba upvote'ów, sortowanie, promień od punktu
 * wybranego na mapie) ukrywają niepasujące karty i pinezki. Adres strony zapamiętuje frazę
 * i kategorie, więc odświeżenie lub udostępnienie linku zachowuje wyniki.
 */
import {t} from './modules/i18n.js';
import {POLAND_VIEW, enableKeyboardPicking, formatPosition} from './modules/map.js';

const FIT_OPTIONS = {padding: [24, 24], maxZoom: 15};
const PANEL_MARGIN = 8;
const NO_POINT_SELECTED = t('js.filter.no_point');
const PICKING_HINT = t('js.filter.picking_hint');
const KEYBOARD_PICKING_HINT = t('js.filter.keyboard_picking_hint');

const normalize = text => String(text).trim().toLocaleLowerCase();
const upvoteCount = card => Number.parseInt(card.dataset.upvotes || '0', 10);

/**
 * @param {{map: L.Map, markers: Map<string, L.Marker>}} exploreMap
 * @param {Array<{id: number, title: string, categories: string[]}>} spots
 * @param {{showFirstPage: function(HTMLElement[]): void, update: function(HTMLElement[]): void}} pagination
 */
export function initSpotFilters(exploreMap, spots, pagination) {
    const form = document.getElementById('spot-search-form');
    const searchInput = document.getElementById('search-spots');
    if (!form || !searchInput) return;

    new SpotFilters(form, searchInput, exploreMap, spots, pagination).start();
}

/** Kategorie karty z atrybutu data-category, a gdy go brak, z danych spotu przekazanych przez stronę. */
function cardCategories(card, spot) {
    const fromCard = (card.dataset.category || '').split(',').map(normalize).filter(Boolean);
    if (fromCard.length > 0) return fromCard;

    return Array.isArray(spot.categories) ? spot.categories.map(normalize) : [];
}

/** Stan filtrów (środek promienia, tryb wybierania punktu na mapie) i elementy, które z nich korzystają. */
class SpotFilters {
    #map;
    #markers;
    #spots;
    #pagination;
    #ui;
    #cards;
    #originalOrder;
    #searchCenter = null;
    #radiusCircle = null;
    #centerMarker = null;
    #isPickingLocation = false;

    constructor(form, searchInput, {map, markers}, spots, pagination) {
        this.#map = map;
        this.#markers = markers;
        this.#spots = spots;
        this.#pagination = pagination;
        this.#ui = {
            form,
            searchInput,
            categoryInputs: [...form.querySelectorAll('.search-filter input[name="categories[]"]')],
            filter: form.querySelector('.search-filter'),
            filterPanel: document.getElementById('filterPanel'),
            siteHeader: document.querySelector('.site-header'),
            minUpvotesInput: document.getElementById('minUpvotesInput'),
            sortSelect: document.getElementById('spotSortSelect'),
            radiusSelect: document.getElementById('radiusSelect'),
            pickLocationButton: document.getElementById('pickLocationBtn'),
            locationPickStatus: document.getElementById('locationPickStatus'),
            clearFiltersButton: document.getElementById('clearFiltersBtn'),
            clearLocationButton: document.getElementById('clearLocationBtn'),
            activeFilterCount: document.getElementById('filterActiveCount'),
            spotsGrid: document.querySelector('.spots-grid'),
            noResultsMessage: document.getElementById('spot-search-empty'),
        };
        const cardElements = document.querySelectorAll('.spots-grid [data-spot-id]');
        this.#cards = new Map([...cardElements].map(card => [card.dataset.spotId, card]));
        this.#originalOrder = new Map([...this.#cards.keys()].map((id, index) => [id, index]));
    }

    start() {
        this.#bindFilterPanel();
        this.#bindFilterInputs();
        this.#bindLocationPicking();
        // upvotes.js wysyła to zdarzenie po zapisaniu głosu: zmiana liczby głosów wpływa na filtr i sortowanie.
        document.addEventListener('spot-upvote-updated', () => this.#applyFilters({afterVote: true}));
        this.#applyFilters();
    }

    #bindFilterPanel() {
        const {filter, siteHeader} = this.#ui;
        const positionPanel = () => this.#positionFilterPanel();
        filter?.addEventListener('toggle', () => {
            siteHeader?.classList.toggle('has-open-search-filter', filter.open);
            positionPanel();
        });
        window.addEventListener('resize', positionPanel);
        window.addEventListener('scroll', positionPanel, {passive: true});
    }

    #bindFilterInputs() {
        const {form, searchInput, categoryInputs, minUpvotesInput, sortSelect, radiusSelect, filter} = this.#ui;
        const apply = () => this.#applyFilters();
        form.addEventListener('submit', event => {
            // Na stronie Explore wyniki filtrują się na miejscu; na innych stronach formularz przechodzi do /explore.
            event.preventDefault();
            apply();
            if (filter) filter.open = false;
        });
        searchInput.addEventListener('input', apply);
        categoryInputs.forEach(input => input.addEventListener('change', apply));
        minUpvotesInput?.addEventListener('input', apply);
        sortSelect?.addEventListener('change', apply);
        radiusSelect?.addEventListener('change', () => {
            this.#radiusCircle?.setRadius(this.#radiusMeters());
            apply();
        });
        this.#ui.clearFiltersButton?.addEventListener('click', () => this.#resetFilters());
    }

    #bindLocationPicking() {
        const {pickLocationButton, clearLocationButton} = this.#ui;
        pickLocationButton?.addEventListener('click', event => this.#startPickingLocation(event));
        enableKeyboardPicking(this.#map, center => {
            if (!this.#isPickingLocation) return null;
            this.#pickCenter(center);
            return t('js.filter.center_picked', {position: formatPosition(center)});
        }, KEYBOARD_PICKING_HINT);
        this.#map.on('click', event => {
            if (this.#isPickingLocation) this.#pickCenter(event.latlng);
        });
        clearLocationButton?.addEventListener('click', () => {
            this.#removeSearchCenter();
            this.#applyFilters();
        });
    }

    #radiusMeters() {
        return Number.parseFloat(this.#ui.radiusSelect?.value ?? '10') * 1000;
    }

    #readCriteria() {
        const {searchInput, categoryInputs, minUpvotesInput} = this.#ui;
        const minUpvotes = minUpvotesInput?.value.trim() ?? '';

        return {
            query: normalize(searchInput.value),
            categories: categoryInputs.filter(input => input.checked).map(input => normalize(input.value)),
            minUpvotes: minUpvotes === '' ? null : Number.parseInt(minUpvotes, 10),
        };
    }

    #hasActiveFilters(criteria) {
        return criteria.query !== '' || criteria.categories.length > 0 || criteria.minUpvotes !== null
            || this.#searchCenter !== null;
    }

    #isWithinRadius(card) {
        if (this.#searchCenter === null) return true;
        const latitude = Number.parseFloat(card.dataset.lat || '');
        const longitude = Number.parseFloat(card.dataset.lng || '');

        return Number.isFinite(latitude) && Number.isFinite(longitude)
            && this.#map.distance(this.#searchCenter, [latitude, longitude]) <= this.#radiusMeters();
    }

    #cardMatches(card, spot, criteria) {
        const categories = cardCategories(card, spot);
        const title = (card.dataset.title || spot.title || '').toLocaleLowerCase();
        // Fraza pasuje do kodu kategorii (Ruins) albo do jej nazwy w języku strony (Ruiny).
        const categoryLabels = (card.dataset.categoryLabels || '').toLocaleLowerCase();
        const matchesQuery = criteria.query === ''
            || title.includes(criteria.query)
            || categories.some(category => category.includes(criteria.query))
            || categoryLabels.includes(criteria.query);
        const matchesCategories = criteria.categories.length === 0
            || criteria.categories.some(category => categories.includes(category));
        const matchesUpvotes = criteria.minUpvotes === null
            || (Number.isFinite(criteria.minUpvotes) && upvoteCount(card) >= criteria.minUpvotes);

        return matchesQuery && matchesCategories && matchesUpvotes && this.#isWithinRadius(card);
    }

    /**
     * Pokazuje pasujące karty i pinezki.
     * @param {{afterVote?: boolean}} options afterVote: zostaje bieżąca strona i widok mapy
     */
    #applyFilters({afterVote = false} = {}) {
        const criteria = this.#readCriteria();
        const matchingCards = [];
        const visiblePositions = [];

        this.#spots.forEach(spot => {
            const card = this.#cards.get(String(spot.id));
            if (!card) return;

            const visible = this.#cardMatches(card, spot, criteria);
            card.dataset.filterMatch = String(visible);
            if (visible) matchingCards.push(card);

            const marker = this.#markers.get(String(spot.id));
            if (!marker) return;
            if (visible) {
                marker.addTo(this.#map);
                visiblePositions.push(marker.getLatLng());
            } else {
                this.#map.removeLayer(marker);
            }
        });

        const {noResultsMessage} = this.#ui;
        if (!afterVote) this.#fitMapToResults(visiblePositions);
        if (noResultsMessage) noResultsMessage.hidden = matchingCards.length > 0 || !this.#hasActiveFilters(criteria);
        this.#updateActiveFilterCount(criteria);
        this.#sortCards(matchingCards);
        if (afterVote) this.#pagination.update(matchingCards);
        else this.#pagination.showFirstPage(matchingCards);
        this.#syncUrl();
    }

    #fitMapToResults(visiblePositions) {
        if (this.#searchCenter !== null && this.#radiusCircle !== null) {
            this.#map.fitBounds(this.#radiusCircle.getBounds(), FIT_OPTIONS);
        } else if (visiblePositions.length > 0) {
            this.#map.fitBounds(visiblePositions, FIT_OPTIONS);
        } else {
            this.#map.setView(POLAND_VIEW.center, POLAND_VIEW.zoom);
        }
    }

    /** Ustawia karty w kolejności sortowania (appendChild przenosi istniejący element) i tak samo porządkuje wyniki. */
    #sortCards(matchingCards) {
        const {spotsGrid, sortSelect} = this.#ui;
        if (!spotsGrid) return;

        const sortMode = sortSelect?.value ?? 'default';
        const sorted = [...this.#cards.entries()].sort(([idA, cardA], [idB, cardB]) => {
            const byOriginalOrder = this.#originalOrder.get(idA) - this.#originalOrder.get(idB);
            if (sortMode === 'default') return byOriginalOrder;
            const byVotesDescending = upvoteCount(cardB) - upvoteCount(cardA);

            return (sortMode === 'upvotes-desc' ? byVotesDescending : -byVotesDescending) || byOriginalOrder;
        });
        sorted.forEach(([, card]) => spotsGrid.appendChild(card));

        const rank = new Map(sorted.map(([, card], index) => [card, index]));
        matchingCards.sort((cardA, cardB) => rank.get(cardA) - rank.get(cardB));
    }

    #updateActiveFilterCount(criteria) {
        const {sortSelect, activeFilterCount, clearLocationButton} = this.#ui;
        const count = criteria.categories.length
            + (criteria.query !== '' ? 1 : 0)
            + (criteria.minUpvotes !== null ? 1 : 0)
            + (sortSelect && sortSelect.value !== 'default' ? 1 : 0)
            + (this.#searchCenter !== null ? 1 : 0);

        if (activeFilterCount) {
            activeFilterCount.textContent = String(count);
            activeFilterCount.hidden = count === 0;
        }
        if (clearLocationButton) clearLocationButton.hidden = this.#searchCenter === null;
    }

    /** Zapisuje frazę i kategorie w adresie bez przeładowania i bez nowego wpisu w historii. */
    #syncUrl() {
        const {searchInput, categoryInputs} = this.#ui;
        const url = new URL(window.location.href);
        const query = searchInput.value.trim();
        if (query !== '') url.searchParams.set('q', query);
        else url.searchParams.delete('q');
        url.searchParams.delete('categories[]');
        categoryInputs
            .filter(input => input.checked)
            .forEach(input => url.searchParams.append('categories[]', input.value));
        window.history.replaceState({}, '', url);
    }

    #startPickingLocation(event) {
        this.#isPickingLocation = true;
        this.#map.getContainer().classList.add('is-picking-location');
        this.#ui.pickLocationButton?.setAttribute('aria-pressed', 'true');
        this.#setPickStatus(PICKING_HINT);
        // Przycisk naciśnięty z klawiatury (detail = 0): panel się zamyka, a fokus przechodzi na mapę,
        // gdzie Enter wybiera środek widoku.
        if (event?.detail === 0) {
            if (this.#ui.filter) this.#ui.filter.open = false;
            this.#map.getContainer().focus();
        }
    }

    #stopPickingLocation() {
        this.#isPickingLocation = false;
        this.#map.getContainer().classList.remove('is-picking-location');
        this.#ui.pickLocationButton?.setAttribute('aria-pressed', 'false');
    }

    #pickCenter(position) {
        this.#setSearchCenter(position);
        this.#stopPickingLocation();
        this.#applyFilters();
    }

    #setSearchCenter(position) {
        this.#removeSearchCenter();
        this.#searchCenter = position;
        this.#radiusCircle = L.circle(position, {radius: this.#radiusMeters()}).addTo(this.#map);
        const markerOptions = {alt: t('js.filter.radius_center'), keyboard: false, interactive: false};
        this.#centerMarker = L.marker(position, markerOptions).addTo(this.#map);
        this.#setPickStatus(t('js.filter.point_selected', {
            latitude: position.lat.toFixed(4),
            longitude: position.lng.toFixed(4),
        }));
    }

    #removeSearchCenter() {
        if (this.#radiusCircle) this.#map.removeLayer(this.#radiusCircle);
        if (this.#centerMarker) this.#map.removeLayer(this.#centerMarker);
        this.#radiusCircle = null;
        this.#centerMarker = null;
        this.#searchCenter = null;
        this.#setPickStatus(NO_POINT_SELECTED);
    }

    #setPickStatus(text) {
        if (this.#ui.locationPickStatus) this.#ui.locationPickStatus.textContent = text;
    }

    #resetFilters() {
        const {searchInput, categoryInputs, minUpvotesInput, sortSelect, radiusSelect} = this.#ui;
        searchInput.value = '';
        categoryInputs.forEach(input => { input.checked = false; });
        if (minUpvotesInput) minUpvotesInput.value = '';
        if (sortSelect) sortSelect.value = 'default';
        if (radiusSelect) radiusSelect.value = '10';
        this.#stopPickingLocation();
        this.#removeSearchCenter();
        this.#applyFilters();
    }

    /** Panel filtrów ma pozycję fixed: ustawiamy go pod przyciskiem, nie wychodząc poza okno. */
    #positionFilterPanel() {
        const {filter, filterPanel} = this.#ui;
        if (!filter?.open || !filterPanel) return;
        const trigger = filter.querySelector('.search-filter-button');
        if (!trigger) return;

        const triggerBounds = trigger.getBoundingClientRect();
        const panelWidth = filterPanel.getBoundingClientRect().width;
        const maxLeft = window.innerWidth - panelWidth - PANEL_MARGIN;
        const left = Math.max(PANEL_MARGIN, Math.min(triggerBounds.right - panelWidth, maxLeft));
        filterPanel.style.left = `${left}px`;
        filterPanel.style.top = `${triggerBounds.bottom + PANEL_MARGIN}px`;
    }
}
