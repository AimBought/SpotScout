/**
 * Odczytuje dane przekazane przez widok PHP w <script type="application/json" id="...">.
 * Bloki wstawia partials/document-end.html.php, a PHP koduje dane przez App\View\Json
 * (json_encode z flagami JSON_HEX_*), więc treść jest bezpieczna dla HTML.
 */
export function readPageData(id, fallback = null) {
    const element = document.getElementById(id);

    return element ? JSON.parse(element.textContent) : fallback;
}
