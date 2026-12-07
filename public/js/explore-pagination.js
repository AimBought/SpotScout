/**
 * Paginacja kart spotów na stronie Explore. Karty są już w DOM, więc zmiana strony
 * tylko ukrywa i pokazuje karty, bez ponownego pobierania danych z serwera.
 */

const DEFAULT_PAGE_SIZE = 10;
/** Liczba przycisków z numerami stron widocznych naraz. */
const VISIBLE_PAGE_BUTTONS = 5;

/**
 * @param {{allCards: HTMLElement[], container: ?HTMLElement, status: ?HTMLElement, controls: ?HTMLElement, pageSizeSelect: ?HTMLSelectElement}} elements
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
        if (status) {
            status.textContent = matchingCards.length === 0
                ? 'Brak spotów do wyświetlenia'
                : `Wyświetlono ${firstIndex + 1}–${lastIndex} z ${matchingCards.length} spotów`;
        }
        renderPageButtons(pageCount);
    }

    function renderPageButtons(pageCount) {
        if (!controls) return;

        controls.replaceChildren();
        controls.append(pageButton('Poprzednia', currentPage - 1, {
            disabled: currentPage === 1,
            ariaLabel: 'Poprzednia strona spotów',
        }));
        const firstPage = Math.max(1, Math.min(currentPage - 2, pageCount - VISIBLE_PAGE_BUTTONS + 1));
        const lastPage = Math.min(pageCount, firstPage + VISIBLE_PAGE_BUTTONS - 1);
        for (let page = firstPage; page <= lastPage; page++) {
            controls.append(pageButton(String(page), page, {current: page === currentPage, ariaLabel: `Strona ${page}`}));
        }
        controls.append(pageButton('Następna', currentPage + 1, {
            disabled: currentPage === pageCount,
            ariaLabel: 'Następna strona spotów',
        }));
    }

    function pageButton(label, page, {disabled = false, current = false, ariaLabel = label} = {}) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'pill-control';
        button.textContent = label;
        button.disabled = disabled;
        button.setAttribute('aria-label', ariaLabel);
        if (current) button.setAttribute('aria-current', 'page');
        button.addEventListener('click', () => {
            currentPage = page;
            render();
        });

        return button;
    }

    pageSizeSelect?.addEventListener('change', () => {
        currentPage = 1;
        render();
    });

    return {
        /** Pokazuje pierwszą stronę nowej listy kart (np. po zmianie filtrów). */
        showFirstPage(cards) {
            matchingCards = cards;
            currentPage = 1;
            render();
        },
        /** Odświeża listę kart, zostając na bieżącej stronie (np. po oddaniu głosu). */
        update(cards) {
            matchingCards = cards;
            render();
        },
    };
}
