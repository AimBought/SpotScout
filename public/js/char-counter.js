'use strict';

// Licznik znaków dla pól z atrybutem data-char-counter="<id elementu licznika>" i maxlength.
// Licznik jest powiązany z polem przez aria-describedby, więc czytnik ekranu odczyta go
// przy wejściu w pole (bez komunikatu przy każdym naciśnięciu klawisza).
(() => {
    document.querySelectorAll('[data-char-counter]').forEach(field => {
        const counter = document.getElementById(field.dataset.charCounter);
        const limit = Number(field.getAttribute('maxlength'));
        if (!counter || !limit) return;

        const update = () => {
            counter.textContent = `${field.value.length} / ${limit} znaków`;
            counter.classList.toggle('is-near-limit', field.value.length >= limit * 0.9);
        };

        field.addEventListener('input', update);
        update();
    });
})();
