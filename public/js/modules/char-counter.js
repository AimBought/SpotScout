/**
 * Licznik znaków dla pól z atrybutami maxlength i data-char-counter="<id elementu licznika>".
 *
 * Licznik jest powiązany z polem przez aria-describedby, więc czytnik ekranu odczyta go
 * przy wejściu w pole (bez komunikatu przy każdym naciśnięciu klawisza).
 * Liczy tak jak atrybut maxlength w przeglądarce (jednostki UTF-16), bo to maxlength
 * blokuje dalsze pisanie.
 */
import {t} from './i18n.js';

export function initCharCounters(root = document) {
    root.querySelectorAll('[data-char-counter]').forEach(field => {
        const counter = document.getElementById(field.dataset.charCounter);
        const limit = Number(field.getAttribute('maxlength'));
        if (!counter || !limit) return;

        const update = () => {
            counter.textContent = t('js.char_counter', {count: field.value.length, max: limit});
            counter.classList.toggle('is-near-limit', field.value.length >= limit * 0.9);
        };

        field.addEventListener('input', update);
        update();
    });
}
