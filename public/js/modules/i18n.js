/**
 * Teksty interfejsu dla skryptów w języku strony. PHP przekazuje je w bloku danych 'i18n-messages'
 * (klucze z prefiksem js. i validation. z katalogu translations/), więc skrypty nie zawierają tekstów,
 * a zmiana języka obejmuje także komunikaty i walidację w przeglądarce.
 */
import {readPageData} from './page-data.js';

const messages = readPageData('i18n-messages', {});

/** Tekst dla klucza z podstawionymi parametrami, np. t('validation.title_length', {max: 150}). */
export function t(key, params = {}) {
    const text = messages[key] ?? key;

    return Object.entries(params).reduce(
        (result, [name, value]) => result.replaceAll(`{${name}}`, String(value)),
        text,
    );
}

/**
 * Tekst zależny od liczby: formy oddzielone „|” w kolejności jak w App\I18n\Translator::plural()
 * (polski: 1 głos | 2 głosy | 5 głosów, angielski: 1 upvote | 2 upvotes).
 */
export function tPlural(key, count, params = {}) {
    const forms = t(key, {count, ...params}).split('|');

    return forms[Math.min(pluralFormIndex(count), forms.length - 1)];
}

/** Numer formy liczby mnogiej dla języka strony (atrybut lang), te same reguły co w PHP. */
function pluralFormIndex(count) {
    if (document.documentElement.lang !== 'pl') return count === 1 ? 0 : 1;
    if (count === 1) return 0;
    const lastDigit = Math.abs(count) % 10;
    const lastTwoDigits = Math.abs(count) % 100;

    return lastDigit >= 2 && lastDigit <= 4 && (lastTwoDigits < 12 || lastTwoDigits > 14) ? 1 : 2;
}
