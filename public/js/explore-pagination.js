/**
 * Paginacja kart spotów na stronie Explore. Karty są już w DOM, więc zmiana strony
 * tylko ukrywa i pokazuje karty, bez ponownego pobierania danych z serwera.
 */
import {t} from './modules/i18n.js';

const DEFAULT_PAGE_SIZE = 10;
/** Liczba przycisków z numerami stron widocznych naraz. */
const VISIBLE_PAGE_BUTTONS = 5;

/**
 * @param {object} elements
 * @param {HTMLElement[]} elements.allCards
 * @param {?HTMLElement} elements.container
 * @param {?HTMLElement} elements.status
 * @param {?HTMLElement} elements.controls
 * @param {?HTMLSelectElement} elements.pageSizeSelect
 */
export function createPagination({allCards, container, status, controls, pageSizeSelect}) {
    let currentPage = 1;
    let matchingCards = [];

    const pageSize = () => Number.parseInt(pageSizeSelect?.value ?? '', 10) || DEFAULT_PAGE_SIZE;

    function render() {
        const pageCount = Math.max(1, Math.ceil(matchingCards.length / pageSize()));
        currentPage = Math.min(currentPage, pageCount);
        const firstIndex = (currentPage - 1) * pageSize();
        const lastIndex = Math.min(firstIndex + pageSize(), matchingCards.length);

        allCards.forEach(card => { card.hidden = true; });
        matchingCards.slice(firstIndex, lastIndex).forEach(card => { card.hidden = false; });

        if (container) container.hidden = matchingCards.length <= DEFAULT_PAGE_SIZE;
        if (status) status.textContent = statusText(firstIndex, lastIndex, matchingCards.length);
        if (controls) controls.replaceChildren(...pageButtons(currentPage, pageCount, goToPage));
    }

    function goToPage(page) {
        currentPage = page;
        render();
    }

    pageSizeSelect?.addEventListener('change', () => goToPage(1));

    return {
        /** Pokazuje pierwszą stronę nowej listy kart (np. po zmianie filtrów). */
        showFirstPage(cards) {
            matchingCards = cards;
            goToPage(1);
        },
        /** Odświeża listę kart, zostając na bieżącej stronie (np. po oddaniu głosu). */
        update(cards) {
            matchingCards = cards;
            render();
        },
    };
}

function statusText(firstIndex, lastIndex, total) {
    return total === 0
        ? t('js.pagination.empty')
        : t('js.pagination.status', {first: firstIndex + 1, last: lastIndex, total});
}

/** Przyciski „Poprzednia”, numery stron wokół bieżącej (najwyżej VISIBLE_PAGE_BUTTONS) i „Następna”. */
function pageButtons(currentPage, pageCount, onSelect) {
    const firstPage = Math.max(1, Math.min(currentPage - 2, pageCount - VISIBLE_PAGE_BUTTONS + 1));
    const lastPage = Math.min(pageCount, firstPage + VISIBLE_PAGE_BUTTONS - 1);
    const buttons = [pageButton(t('js.pagination.previous'), currentPage - 1, onSelect, {
        disabled: currentPage === 1,
        ariaLabel: t('js.pagination.previous_label'),
    })];
    for (let page = firstPage; page <= lastPage; page++) {
        const options = {current: page === currentPage, ariaLabel: t('js.pagination.page', {page})};
        buttons.push(pageButton(String(page), page, onSelect, options));
    }
    buttons.push(pageButton(t('js.pagination.next'), currentPage + 1, onSelect, {
        disabled: currentPage === pageCount,
        ariaLabel: t('js.pagination.next_label'),
    }));

    return buttons;
}

function pageButton(label, page, onSelect, {disabled = false, current = false, ariaLabel = label} = {}) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pill-control';
    button.textContent = label;
    button.disabled = disabled;
    button.setAttribute('aria-label', ariaLabel);
    if (current) button.setAttribute('aria-current', 'page');
    button.addEventListener('click', () => onSelect(page));

    return button;
}
