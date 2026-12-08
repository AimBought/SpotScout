<?php

declare(strict_types=1);

/**
 * Sprawdza tłumaczenia interfejsu: katalogi translations/*.php i ich użycie w kodzie.
 *
 *  - Katalogi: każdy język ma te same klucze i te same parametry {nazwa}, a teksty zależne od liczby
 *    (formy oddzielone „|” bez spacji) mają tyle form, ile wymaga język (Translator::PLURAL_FORMS).
 *  - Użycie: każdy klucz z kodu istnieje w katalogu, każdy klucz z katalogu jest używany (w PHP, JavaScripcie
 *    albo w SQL, np. klucze powiadomień w danych demonstracyjnych), a skrypty przeglądarki używają tylko
 *    kluczy, które dostają (prefiksy Translator::SCRIPT_KEY_PREFIXES).
 *  - Teksty na sztywno: widoki (treść HTML i atrybuty alt, title, placeholder, aria-label, data-label),
 *    kod PHP w src/ i skrypty w public/js nie zawierają tekstów interfejsu. Pomijane są komunikaty
 *    dla programisty: argumenty error_log() i header() oraz treść wyjątków.
 *
 * Uruchomienie (z katalogu projektu albo w kontenerze php):
 *   php bin/check-translations.php
 *
 * Kod wyjścia: 0, gdy tłumaczenia są kompletne, 1, gdy są naruszenia.
 */

use App\I18n\Locale;
use App\I18n\Translator;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
require __DIR__ . '/lib/project-files.php';
require __DIR__ . '/lib/javascript-source.php';

const KEY_PATTERN = '/^[a-z][a-z0-9_]*(?:\.[a-z0-9_]+)+$/';
/** Początek klucza składanego w kodzie, np. 'category.' w Lang::category(). */
const KEY_PREFIX_PATTERN = '/^[a-z][a-z0-9_]*(?:\.[a-z0-9_]+)*\.$/';
/** Separator form liczby mnogiej: „|” bez spacji, w odróżnieniu od „ | ” w tytułach stron. */
const PLURAL_SEPARATOR_PATTERN = '/(?<=\S)\|(?=\S)/';
/** Nazwy własne, takie same w każdym języku: serwis i dostawca map (wymagany przypis „© OpenStreetMap”). */
const UNTRANSLATED_WORDS = ['SpotScout', 'OpenStreetMap'];
/** Atrybuty HTML, których treść czyta użytkownik albo czytnik ekranu. */
const TEXT_ATTRIBUTES = ['alt', 'title', 'placeholder', 'aria-label', 'data-label'];
/** Wywołania, których napisy są dla programisty, a nie dla użytkownika. */
const DEVELOPER_CALLS = ['error_log', 'header'];
/** Znacznik wstawki PHP w widoku po jej usunięciu z HTML. */
const PHP_PLACEHOLDER = "\x01";

/**
 * @return array<string, array<string, string>> Język => katalog
 */
function loadCatalogs(): array
{
    $catalogs = [];
    foreach (Locale::SUPPORTED as $locale) {
        $catalogs[$locale] = require Translator::catalogPath($locale);
    }

    return $catalogs;
}

/** @return list<string> Parametry tekstu, np. ['max', 'title'] */
function placeholders(string $text): array
{
    preg_match_all('/\{([a-z_]+)\}/', $text, $matches);
    $names = array_unique($matches[1]);
    sort($names);

    return $names;
}

/**
 * @param array<string, array<string, string>> $catalogs
 * @return list<string>
 */
function catalogViolations(array $catalogs): array
{
    $violations = [];
    $reference = $catalogs[Locale::DEFAULT];
    foreach ($catalogs as $locale => $catalog) {
        foreach (array_diff_key($reference, $catalog) as $key => $text) {
            $violations[] = sprintf('translations/%s.php: brak klucza %s', $locale, $key);
        }
        foreach (array_diff_key($catalog, $reference) as $key => $text) {
            $violations[] = sprintf('translations/%s.php: klucz %s nie istnieje w języku domyślnym', $locale, $key);
        }
        foreach (array_intersect_key($catalog, $reference) as $key => $text) {
            array_push($violations, ...textViolations($locale, $key, $text, $reference[$key]));
        }
    }

    return $violations;
}

/** @return list<string> Różnice parametrów i liczby form liczby mnogiej względem języka domyślnego */
function textViolations(string $locale, string $key, string $text, string $referenceText): array
{
    $violations = [];
    if (placeholders($text) !== placeholders($referenceText)) {
        $violations[] = sprintf('translations/%s.php: %s ma inne parametry niż w języku domyślnym', $locale, $key);
    }
    $isPlural = preg_match(PLURAL_SEPARATOR_PATTERN, $referenceText) === 1;
    $forms = preg_match_all(PLURAL_SEPARATOR_PATTERN, $text) + 1;
    if ($isPlural && $forms !== Translator::PLURAL_FORMS[$locale]) {
        $violations[] = sprintf(
            'translations/%s.php: %s ma %d form liczby mnogiej (wymagane %d)',
            $locale,
            $key,
            $forms,
            Translator::PLURAL_FORMS[$locale],
        );
    }

    return $violations;
}

/**
 * Napisy z kodu PHP (także wstawek w widokach) z informacją, czy są argumentem wywołania dla programisty.
 *
 * @return list<array{line: int, text: string, developer: bool}>
 */
function phpStrings(string $code): array
{
    $strings = [];
    $calls = [];
    $tokens = PhpToken::tokenize($code);
    foreach ($tokens as $index => $token) {
        if ($token->text === '(') {
            $calls[] = callName($tokens, $index);
        } elseif ($token->text === ')') {
            array_pop($calls);
        } elseif ($token->is(T_CONSTANT_ENCAPSED_STRING)) {
            $strings[] = [
                'line' => $token->line,
                'text' => stripcslashes(substr($token->text, 1, -1)),
                'developer' => array_filter($calls, 'isDeveloperCall') !== [],
            ];
        }
    }

    return $strings;
}

/** Nazwa funkcji lub klasy przed nawiasem otwierającym (pusta dla zwykłego nawiasu). */
function callName(array $tokens, int $index): string
{
    for ($i = $index - 1; $i >= 0 && $tokens[$i]->isIgnorable(); $i--) {
    }

    return $i >= 0 && $tokens[$i]->is([T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]) ? $tokens[$i]->text : '';
}

function isDeveloperCall(string $name): bool
{
    return in_array($name, DEVELOPER_CALLS, true) || preg_match('/(Exception|Error)$/', $name) === 1;
}

/** Czy napis wygląda na tekst interfejsu: polskie litery albo co najmniej dwa słowa, ale nie kod, SQL czy klucz. */
function isUiText(string $text): bool
{
    if (preg_match(KEY_PATTERN, $text) === 1 || preg_match(KEY_PREFIX_PATTERN, $text) === 1) {
        return false;
    }
    // Zapytania media CSS, np. (prefers-color-scheme: dark).
    if (preg_match('/^\([a-z-]+:\s*[a-z-]+\)$/', $text) === 1) {
        return false;
    }
    $text = preg_replace('/&#?\w+;/', ' ', str_replace(UNTRANSLATED_WORDS, ' ', $text));
    if (preg_match('/[=<>{}\[\]\/\\\\#%$]|^\s*[\w-]+:/', $text) === 1) {
        return false;
    }
    // Fragmenty SQL (słowa kluczowe wielkimi literami, nazwy kolumn z podkreśleniem) i polecenia SMTP (EHLO).
    $sqlKeywords = 'SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|JOIN|ORDER|ON|AS|LOCK|RETURNING';
    if (preg_match('/\b(' . $sqlKeywords . ')\b|\b[a-z]+_[a-z_]+\b|^[A-Z]{3,}\s/', $text) === 1) {
        return false;
    }

    // Słowa rozdziela spacja (z interpunkcją albo bez), więc nazwy klas, identyfikatory (thumbs-up) i nazwy
    // plików (.html.php) nie są brane za tekst.
    return preg_match('/[ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]/u', $text) === 1
        || preg_match('/\p{L}{2,}[,.:;!?–]*\s+\p{L}{2,}/u', $text) === 1;
}

/**
 * HTML widoku z wstawkami PHP zastąpionymi znacznikiem PHP_PLACEHOLDER (z zachowaniem końców linii)
 * oraz napisy z tych wstawek.
 *
 * @return array{0: string, 1: list<array{line: int, text: string, developer: bool}>}
 */
function splitView(string $code): array
{
    $html = '';
    foreach (PhpToken::tokenize($code) as $token) {
        $html .= $token->is(T_INLINE_HTML)
            ? $token->text
            : PHP_PLACEHOLDER . str_repeat("\n", substr_count($token->text, "\n"));
    }

    return [$html, phpStrings($code)];
}

/** @return list<string> Teksty wpisane w HTML widoku: treść elementów i atrybuty czytane przez użytkownika */
function viewHtmlViolations(string $path, string $html): array
{
    $violations = [];
    $html = preg_replace_callback('/<(script|style)\b.*?<\/\1>|<!--.*?-->/s', 'blankKeepingLines', $html);
    preg_match_all('/>([^<>]*)</', $html, $texts, PREG_OFFSET_CAPTURE);
    foreach ($texts[1] as [$text, $offset]) {
        if (containsWords($text)) {
            $violations[] = sprintf('%s:%d tekst w HTML: %s', $path, lineAt($html, $offset), trim($text));
        }
    }
    $attributes = implode('|', TEXT_ATTRIBUTES);
    preg_match_all('/\s(' . $attributes . ')="([^"]*)"/', $html, $values, PREG_OFFSET_CAPTURE);
    foreach ($values[2] as $index => [$value, $offset]) {
        if (containsWords($value)) {
            $attribute = $values[1][$index][0];
            $violations[] = sprintf('%s:%d atrybut %s: %s', $path, lineAt($html, $offset), $attribute, $value);
        }
    }

    return $violations;
}

function blankKeepingLines(array $match): string
{
    return preg_replace('/[^\n]/', ' ', $match[0]);
}

/** Czy fragment HTML zawiera litery poza wstawkami PHP, encjami i nazwą serwisu. */
function containsWords(string $text): bool
{
    $text = str_replace([PHP_PLACEHOLDER, ...UNTRANSLATED_WORDS], ' ', $text);
    $text = preg_replace('/&#?\w+;/', ' ', $text);

    return preg_match('/\p{L}/u', $text) === 1;
}

function lineAt(string $text, int $offset): int
{
    return substr_count($text, "\n", 0, $offset) + 1;
}

/**
 * Napisy z kodu: PHP (src, front controller, wstawki w widokach) i JavaScript, oraz naruszenia w HTML widoków.
 *
 * @return array{0: list<array{path: string, line: int, text: string, developer: bool, script: bool}>, 1: list<string>}
 */
function collectCode(string $root): array
{
    $strings = [];
    $htmlViolations = [];
    foreach (projectFiles($root, ['src', 'public/index.php', 'public/views'], ['php']) as $path) {
        $code = file_get_contents($root . '/' . $path);
        if (str_starts_with($path, 'public/views/')) {
            [$html, $found] = splitView($code);
            array_push($htmlViolations, ...viewHtmlViolations($path, $html));
        } else {
            $found = phpStrings($code);
        }
        foreach ($found as $string) {
            $strings[] = $string + ['path' => $path, 'script' => false];
        }
    }
    foreach (projectFiles($root, ['public/js'], ['js']) as $path) {
        foreach (javaScriptStrings(file_get_contents($root . '/' . $path)) as $string) {
            $strings[] = $string + ['path' => $path, 'developer' => false, 'script' => true];
        }
    }

    return [$strings, $htmlViolations];
}

/**
 * Klucze tłumaczeń zapisane w SQL (np. klucze powiadomień w danych demonstracyjnych i migracji).
 *
 * @return list<array{path: string, line: int, text: string, developer: bool, script: bool}>
 */
function sqlKeyStrings(string $root): array
{
    $strings = [];
    foreach (projectFiles($root, ['database'], ['sql']) as $path) {
        $code = file_get_contents($root . '/' . $path);
        preg_match_all("/'([a-z][a-z0-9_]*(?:\.[a-z0-9_]+)+)'/", $code, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[1] as [$text, $offset]) {
            $line = lineAt($code, $offset);
            $strings[] = ['path' => $path, 'line' => $line, 'text' => $text, 'developer' => true, 'script' => false];
        }
    }

    return $strings;
}

/**
 * Klucze użyte w kodzie: napis równy kluczowi albo prefiks zakończony kropką, z którego kod składa klucz
 * (np. 'category.' w Lang::category()).
 *
 * @param array<string, string> $catalog
 * @param list<array{path: string, line: int, text: string, developer: bool, script: bool}> $strings
 * @return list<string>
 */
function keyViolations(array $catalog, array $strings): array
{
    $violations = [];
    $namespaces = array_unique(array_map(static fn (string $key): string => strtok($key, '.'), array_keys($catalog)));
    $used = [];
    foreach ($strings as $string) {
        $text = $string['text'];
        $isPrefix = preg_match(KEY_PREFIX_PATTERN, $text) === 1;
        foreach ($isPrefix ? array_keys($catalog) : [$text] as $key) {
            if (isset($catalog[$key]) && str_starts_with($key, $text)) {
                $used[$key] = true;
            }
        }
        array_push($violations, ...usageViolations($catalog, $namespaces, $string));
    }
    foreach (array_diff_key($catalog, $used) as $key => $text) {
        $violations[] = 'translations: nieużywany klucz ' . $key;
    }

    return $violations;
}

/**
 * Brakujący klucz w katalogu albo klucz niedostępny dla skryptów przeglądarki.
 *
 * @param array<string, string> $catalog
 * @param list<string> $namespaces
 * @param array{path: string, line: int, text: string, developer: bool, script: bool} $string
 * @return list<string>
 */
function usageViolations(array $catalog, array $namespaces, array $string): array
{
    $text = $string['text'];
    $where = $string['path'] . ':' . $string['line'];
    if (preg_match(KEY_PATTERN, $text) !== 1 || !in_array(strtok($text, '.'), $namespaces, true)) {
        return [];
    }
    if (!isset($catalog[$text])) {
        return [$where . ' brak klucza w katalogu: ' . $text];
    }
    if ($string['script'] && !Translator::isScriptKey($text)) {
        return [$where . ' klucz niedostępny w przeglądarce (wymagany prefiks js. lub validation.): ' . $text];
    }

    return [];
}

/**
 * @param list<array{path: string, line: int, text: string, developer: bool, script: bool}> $strings
 * @return list<string>
 */
function hardcodedTextViolations(array $strings): array
{
    $violations = [];
    foreach ($strings as $string) {
        if (!$string['developer'] && isUiText($string['text'])) {
            $violations[] = sprintf('%s:%d tekst w kodzie: %s', $string['path'], $string['line'], $string['text']);
        }
    }

    return $violations;
}

$catalogs = loadCatalogs();
[$strings, $htmlViolations] = collectCode($root);
$violations = [
    ...catalogViolations($catalogs),
    ...keyViolations($catalogs[Locale::DEFAULT], [...$strings, ...sqlKeyStrings($root)]),
    ...$htmlViolations,
    ...hardcodedTextViolations($strings),
];

if ($violations !== []) {
    echo implode(PHP_EOL, $violations), PHP_EOL, PHP_EOL;
    echo 'Naruszenia w tłumaczeniach: ', count($violations), PHP_EOL;
    exit(1);
}

printf(
    'Tłumaczenia są kompletne (języki: %s; klucze: %d; sprawdzone pliki: %d).' . PHP_EOL,
    implode(', ', Locale::SUPPORTED),
    count($catalogs[Locale::DEFAULT]),
    count(array_unique(array_column($strings, 'path'))),
);
