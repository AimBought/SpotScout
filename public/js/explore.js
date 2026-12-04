/**
 * Strona Explore: łączy mapę spotów, filtry z nagłówka i paginację kart.
 */
import {createExploreMap} from './explore-map.js';
import {initSpotFilters} from './explore-filters.js';
import {createPagination} from './explore-pagination.js';
import {isLeafletAvailable} from './modules/map.js';
import {readPageData} from './modules/page-data.js';

function initExplorePage() {
    const mapElement = document.getElementById('explore-map');
    if (!mapElement || !isLeafletAvailable()) return;

    const spots = readPageData('explore-map-data', []);
    const exploreMap = createExploreMap(mapElement, spots);
    const pagination = createPagination({
        allCards: [...document.querySelectorAll('.spots-grid [data-spot-id]')],
        container: document.getElementById('explore-pagination'),
        status: document.getElementById('explore-pagination-status'),
        controls: document.getElementById('explore-page-controls'),
        pageSizeSelect: document.getElementById('spots-page-size'),
    });
    initSpotFilters(exploreMap, spots, pagination);
}

initExplorePage();
