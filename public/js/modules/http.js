/**
 * Żądania Fetch API z odpowiedzią JSON, wspólne dla całej aplikacji.
 *
 * requestJson() ustawia nagłówek Accept: application/json (serwer odpowiada wtedy JSON-em także przy
 * błędach), przerywa żądanie po przekroczeniu limitu czasu i zamienia każdą porażkę na HttpError
 * z komunikatem po polsku, gotowym do pokazania użytkownikowi.
 */

const DEFAULT_TIMEOUT_MS = 10000;

const NETWORK_ERROR = 'Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.';
const TIMEOUT_ERROR = 'Serwer nie odpowiada. Spróbuj ponownie za chwilę.';
export const INVALID_RESPONSE_ERROR = 'Serwer zwrócił nieprawidłową odpowiedź.';

/** Nieudane żądanie: status HTTP (0, gdy odpowiedź nie dotarła) i komunikat dla użytkownika. */
export class HttpError extends Error {
    constructor(message, status) {
        super(message);
        this.name = 'HttpError';
        this.status = status;
    }

    /** 401: sesja wygasła albo użytkownik wylogował się w innej karcie. */
    get isUnauthorized() {
        return this.status === 401;
    }
}

/**
 * Wysyła żądanie i zwraca odczytany JSON.
 *
 * @param {string} url
 * @param {{method?: string, body?: FormData|null, timeoutMs?: number, signal?: AbortSignal|null}} options
 *        signal pozwala anulować żądanie (np. gdy użytkownik ponownie otworzy menu). Anulowanie przez
 *        wywołującego kończy się błędem AbortError, a nie HttpError, żeby można je było pominąć.
 * @returns {Promise<object>}
 * @throws {HttpError|DOMException}
 */
export async function requestJson(url, options = {}) {
    const {method = 'GET', body = null, timeoutMs = DEFAULT_TIMEOUT_MS, signal = null} = options;
    const controller = new AbortController();
    let timedOut = false;
    const timer = setTimeout(() => {
        timedOut = true;
        controller.abort();
    }, timeoutMs);
    const abortFromCaller = () => controller.abort();
    signal?.addEventListener('abort', abortFromCaller, {once: true});
    if (signal?.aborted) controller.abort();

    try {
        const response = await fetch(url, {
            method,
            body,
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {Accept: 'application/json'},
            signal: controller.signal,
        });
        const data = await readJson(response);
        if (!response.ok) throw new HttpError(errorMessage(response.status, data), response.status);
        if (data === null) throw new HttpError(INVALID_RESPONSE_ERROR, response.status);

        return data;
    } catch (error) {
        if (error instanceof HttpError) throw error;
        if (timedOut) throw new HttpError(TIMEOUT_ERROR, 0);
        if (signal?.aborted) throw error;
        // fetch() odrzuca obietnicę tylko wtedy, gdy odpowiedź w ogóle nie dotarła (brak sieci, serwer wyłączony).
        throw new HttpError(NETWORK_ERROR, 0);
    } finally {
        clearTimeout(timer);
        signal?.removeEventListener('abort', abortFromCaller);
    }
}

/** Treść odpowiedzi jako obiekt JSON albo null, gdy to nie JSON (np. strona błędu serwera pośredniczącego). */
async function readJson(response) {
    const isJson = (response.headers.get('Content-Type') ?? '').includes('application/json');
    if (!isJson) return null;
    try {
        const data = await response.json();

        return data !== null && typeof data === 'object' ? data : null;
    } catch (error) {
        // Przerwanie w trakcie odczytu treści (limit czasu, anulowanie) obsługuje requestJson().
        if (error instanceof DOMException && error.name === 'AbortError') throw error;

        return null;
    }
}

/** Komunikat dla statusu HTTP. Dla błędów 4xx serwer podaje powód w polu error. */
function errorMessage(status, data) {
    if (status === 401) return 'Sesja wygasła. Zaloguj się ponownie.';
    if (status >= 500) return `Błąd serwera (HTTP ${status}). Spróbuj ponownie za chwilę.`;

    const hasReason = typeof data?.error === 'string' && data.error !== '';

    return hasReason ? data.error : `Żądanie nie powiodło się (HTTP ${status}).`;
}
