/**
 * Przewijanie listy zdjęć w kółko: po ostatnim pokazuje się pierwsze i odwrotnie.
 * Samo wyświetlanie zostawia funkcji onShow, więc ten sam mechanizm obsługuje galerię spotu,
 * galerie w panelu moderacji i powiększony podgląd.
 *
 * @template T
 * @param {T[]} items
 * @param {function(T, number): void} onShow wywoływana z bieżącym elementem i jego indeksem
 */
export function createCarousel(items, onShow) {
    let index = 0;

    const show = nextIndex => {
        index = (nextIndex + items.length) % items.length;
        onShow(items[index], index);
    };

    return {
        show,
        next: () => show(index + 1),
        previous: () => show(index - 1),
        get index() {
            return index;
        },
        get current() {
            return items[index];
        },
    };
}
