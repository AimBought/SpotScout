/**
 * Odczytuje dane przekazane przez widok PHP w <script type="application/json" id="...">.
 * PHP koduje je przez json_encode(JSON_HEX_*), więc treść jest bezpieczna dla HTML.
 */
export function readPageData(id, fallback = null) {
    const element = document.getElementById(id);

    return element ? JSON.parse(element.textContent) : fallback;
}
