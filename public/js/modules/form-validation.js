/**
 * Walidacja formularzy po stronie przeglądarki.
 *
 * Błąd wygląda tak samo jak błąd zwrócony przez serwer (App\View\FormErrors): komunikat
 * <p class="field-error" id="{pole}-error"> pod polem, aria-invalid="true" na polu oraz identyfikator
 * komunikatu na początku aria-describedby, więc czytnik ekranu odczyta błąd przy wejściu w pole.
 * Reguły i komunikaty odpowiadają kontrolerom PHP. Serwer nadal sprawdza wszystkie dane,
 * a walidacja w przeglądarce tylko pokazuje błąd przed wysłaniem formularza.
 *
 * Kiedy pojawia się komunikat:
 * - przy wysłaniu formularza sprawdzane są wszystkie pola, a fokus trafia do pierwszego błędnego;
 * - po opuszczeniu zmienionego pola (zdarzenie change) sprawdzane jest to pole;
 * - podczas pisania (zdarzenie input) błąd znika, gdy tylko wartość stanie się poprawna.
 *
 * Komunikaty pochodzą z katalogu tłumaczeń (te same klucze validation.* co na serwerze).
 */
import {t} from './i18n.js';

const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
const MAX_IMAGES_PER_UPLOAD = 5;
const IMAGE_MIME_TYPES = {jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png'};

/** Liczba znaków jak mb_strlen() w PHP. Właściwość length liczy jednostki UTF-16, więc emoji dałoby 2. */
export function charLength(value) {
    return [...value].length;
}

/**
 * Wartość pola tekstowego tak, jak widzi ją serwer: z końcami linii ujednoliconymi do \n
 * i bez białych znaków na początku i końcu (te same znaki co trim() w PHP).
 */
export function fieldText(field) {
    return field.value.replace(/\r\n?/g, '\n').replace(/^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '');
}

/** Komunikat, gdy przycięty tekst pola ma mniej niż min lub więcej niż max znaków; inaczej null. */
function textLengthError(field, {min = 1, max = Infinity, message}) {
    const length = charLength(fieldText(field));

    return length < min || length > max ? message : null;
}

/**
 * Reguła pola tekstowego z limitem z atrybutu maxlength. Widok ustawia ten atrybut ze stałej
 * kontrolera PHP, więc limit jest zapisany w jednym miejscu, a komunikat dostaje go jako argument.
 * Domyślnie pole jest wymagane (min: 1); pole opcjonalne podaje min: 0.
 *
 * @param {HTMLInputElement|HTMLTextAreaElement} field
 * @param {(max: number) => string} messageFor Treść komunikatu dla limitu
 * @param {{min?: number, name?: string, after?: Element}} options Nazwa reguły (domyślnie id pola)
 *        i miejsce komunikatu
 */
export function maxLengthRule(field, messageFor, {min = 1, ...options} = {}) {
    const max = Number(field.getAttribute('maxlength'));

    return {
        name: field.id,
        field,
        ...options,
        validate: () => textLengthError(field, {min, max, message: messageFor(max)}),
    };
}

/**
 * Sprawdza zdjęcia wybrane w polu typu file, tak jak LocalImageStorage i ImageFileValidator na serwerze:
 * od 1 do 5 plików, każdy do 5 MB, rozszerzenie i typ JPEG lub PNG.
 * Rzeczywistą treść pliku (czy to naprawdę obraz) i jego wymiary sprawdza tylko serwer.
 */
export function imageFilesError(fileList) {
    const files = [...fileList];
    if (files.length === 0) return t('validation.image_required');
    if (files.length > MAX_IMAGES_PER_UPLOAD) return t('validation.image_count', {max: MAX_IMAGES_PER_UPLOAD});

    for (const file of files) {
        if (file.size === 0) return fileError(file, t('validation.image_empty'));
        if (file.size > MAX_IMAGE_SIZE) {
            return fileError(file, t('validation.image_too_large', {max: MAX_IMAGE_SIZE / (1024 * 1024)}));
        }
        if (!isJpegOrPng(file)) return fileError(file, t('validation.image_invalid'));
    }

    return null;
}

/** Komunikat dotyczący jednego z wybranych plików, z jego nazwą, np. „foto.gif: Dozwolone są…”. */
function fileError(file, message) {
    return t('js.file_error', {file: file.name, message});
}

/** Czy rozszerzenie i typ MIME podany przez przeglądarkę wskazują plik JPEG lub PNG. */
export function isJpegOrPng(file) {
    const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
    const expectedType = IMAGE_MIME_TYPES[extension];

    // Pusty file.type oznacza, że system nie rozpoznał typu; wtedy decyduje serwer.
    return expectedType !== undefined && (file.type === '' || file.type === expectedType);
}

/**
 * @typedef {Object} FieldRule
 * @property {string} name Klucz pola. Komunikat ma id `${name}-error`, jak w App\View\FormErrors,
 *           więc komunikat wyrenderowany przez serwer jest używany ponownie zamiast dublowany.
 * @property {Element} field Element opisany komunikatem (aria-describedby).
 * @property {Element[]} [relatedFields] Kolejne pola oznaczane razem z field (np. szerokość i długość).
 * @property {Element[]} [inputs] Elementy, których zdarzenia uruchamiają regułę
 *           (domyślnie field i relatedFields).
 * @property {Element} [after] Element, za którym wstawiany jest nowy komunikat (domyślnie field).
 * @property {Element} [focusTarget] Element, który dostaje fokus po nieudanym wysłaniu (domyślnie field).
 * @property {boolean} [markInvalid=true] false dla elementów, na których aria-invalid jest niedozwolony
 *           (np. <fieldset>, mapa).
 * @property {function(): (string|null)} validate Komunikat błędu albo null, gdy wartość jest poprawna.
 */

/**
 * Włącza walidację formularza według podanych reguł.
 *
 * Atrybut novalidate ustawia dopiero skrypt: bez JavaScriptu działają atrybuty HTML
 * (required, maxlength) i walidacja na serwerze.
 *
 * @param {HTMLFormElement|null} form
 * @param {FieldRule[]} rules
 * @returns {{validate: function(): boolean}} validate() sprawdza cały formularz bez wysyłania
 */
export function enableValidation(form, rules) {
    if (!form) return {validate: () => true};

    form.noValidate = true;
    // Pola zmienione przez użytkownika. Komunikat z serwera (np. „Ta nazwa użytkownika jest już zajęta”)
    // znika dopiero po zmianie pola, bo przeglądarka nie może sama sprawdzić, czy problem zniknął.
    const editedRules = new Set();
    const checkRule = rule => checkFieldRule(rule, editedRules.has(rule));
    /** Sprawdza wszystkie reguły i zwraca te, które nie przeszły. */
    const invalidRules = () => rules.filter(rule => !checkRule(rule));

    form.addEventListener('submit', event => {
        const invalid = invalidRules();
        if (invalid.length === 0) return;

        event.preventDefault();
        (invalid[0].focusTarget ?? invalid[0].field).focus();
    });

    // change sprawdza pole zawsze, input tylko wtedy, gdy pole pokazuje już błąd. Zmiana jednego pola
    // może też naprawić błąd innego (np. hasło i jego powtórzenie, typ zgłoszenia i mapa).
    const handleEdit = onlyShownError => event => {
        const rule = ruleForTarget(rules, event.target);
        if (rule) {
            editedRules.add(rule);
            if (!onlyShownError || errorSource(rule) !== null) checkRule(rule);
        }
        rules.filter(other => other !== rule && errorSource(other) === 'client').forEach(checkRule);
    };
    form.addEventListener('change', handleEdit(false));
    form.addEventListener('input', handleEdit(true));

    return {validate: () => invalidRules().length === 0};
}

function ruleForTarget(rules, target) {
    return rules.find(rule => ruleInputs(rule).some(element => element === target || element.contains(target)));
}

/** Pokazuje albo ukrywa błąd reguły. Błąd z serwera znika dopiero po zmianie pola przez użytkownika. */
function checkFieldRule(rule, wasEdited) {
    const message = rule.validate();
    if (message !== null) {
        showFieldError(rule, message);
        return false;
    }
    if (wasEdited || errorSource(rule) === 'client') clearFieldError(rule);

    return true;
}

/**
 * Pokazuje komunikat błędu pola. Używa elementu o id `${name}-error`, jeśli już istnieje
 * (np. wyrenderował go serwer), a w przeciwnym razie tworzy go za polem.
 */
export function showFieldError(rule, text) {
    const messageId = `${rule.name}-error`;
    let message = document.getElementById(messageId);
    if (!message) {
        message = document.createElement('p');
        message.className = 'field-error';
        message.id = messageId;
        (rule.after ?? rule.field).after(message);
    }
    message.textContent = text;
    message.hidden = false;
    message.dataset.source = 'client';

    for (const element of markedFields(rule)) {
        if (rule.markInvalid !== false) element.setAttribute('aria-invalid', 'true');
        setDescribedBy(element, messageId, true);
    }
}

/** Ukrywa komunikat błędu pola i usuwa powiązane z nim atrybuty ARIA. */
export function clearFieldError(rule) {
    const messageId = `${rule.name}-error`;
    const message = document.getElementById(messageId);
    if (message) {
        message.hidden = true;
        message.textContent = '';
        delete message.dataset.source;
    }

    for (const element of markedFields(rule)) {
        element.removeAttribute('aria-invalid');
        setDescribedBy(element, messageId, false);
    }
}

/** 'client' dla błędu pokazanego przez skrypt, 'server' dla błędu z serwera, null gdy błędu nie ma. */
function errorSource(rule) {
    const message = document.getElementById(`${rule.name}-error`);
    if (!message || message.hidden) return null;

    return message.dataset.source === 'client' ? 'client' : 'server';
}

function markedFields(rule) {
    return [rule.field, ...(rule.relatedFields ?? [])];
}

function ruleInputs(rule) {
    return rule.inputs ?? markedFields(rule);
}

/** Dodaje identyfikator komunikatu na początek aria-describedby albo go usuwa, zachowując inne opisy pola. */
function setDescribedBy(element, messageId, include) {
    const ids = (element.getAttribute('aria-describedby') ?? '')
        .split(/\s+/)
        .filter(id => id !== '' && id !== messageId);
    if (include) ids.unshift(messageId);

    if (ids.length > 0) element.setAttribute('aria-describedby', ids.join(' '));
    else element.removeAttribute('aria-describedby');
}
