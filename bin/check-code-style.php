<?php

declare(strict_types=1);

/**
 * Sprawdza zasady czytelności kodu, których nie obejmuje PHP-CS-Fixer (PSR-12):
 *  - długość linii w znakach: PHP, JavaScript i CSS do 120, szablony widoków do 200,
 *  - długość funkcji: ciało metody lub funkcji PHP do 30 linii, funkcji JavaScript do 40 linii
 *    (linie między nawiasami klamrowymi, razem z pustymi liniami i komentarzami),
 *  - białe znaki: bez tabulatorów i spacji na końcu linii, plik kończy się znakiem nowej linii.
 *
 * Szablony mają wyższy limit, bo znacznik z kilkoma atrybutami i wstawką PHP czyta się lepiej
 * w jednej linii niż rozbity w połowie. JavaScript ma wyższy limit funkcji niż PHP, bo funkcje
 * inicjujące stronę zawierają krótkie procedury obsługi zdarzeń, liczone razem z funkcją.
 *
 * Uruchomienie (z katalogu projektu albo w kontenerze php):
 *   php bin/check-code-style.php
 *
 * Kod wyjścia: 0, gdy kod spełnia zasady, 1, gdy są naruszenia.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/lib/project-files.php';
require __DIR__ . '/lib/javascript-source.php';

/** Grupy plików: ścieżki, rozszerzenie, limit długości linii i limit linii ciała funkcji (null bez limitu). */
const FILE_GROUPS = [
    'PHP' => [
        'paths' => ['src', 'tests', 'bin', 'translations', 'public/index.php', 'config.php', '.php-cs-fixer.dist.php'],
        'extension' => 'php',
        'maxLineLength' => 120,
        'maxFunctionLines' => 30,
    ],
    'widoki' => ['paths' => ['public/views'], 'extension' => 'php', 'maxLineLength' => 200, 'maxFunctionLines' => null],
    'JavaScript' => ['paths' => ['public/js'], 'extension' => 'js', 'maxLineLength' => 120, 'maxFunctionLines' => 40],
    'CSS' => ['paths' => ['public/css'], 'extension' => 'css', 'maxLineLength' => 120, 'maxFunctionLines' => null],
];

/** @return list<string> Naruszenia w liniach pliku: długość, tabulatory, spacje na końcu, znak nowej linii */
function lineViolations(string $path, string $code, int $maxLength): array
{
    $violations = [];
    // Tylko znaki końca linii: bez flagi /u \R dzieliłby też na bajcie 0x85 (część znaku „ą” w UTF-8).
    foreach (preg_split('/\r\n|\r|\n/', $code) ?: [] as $index => $line) {
        $where = $path . ':' . ($index + 1);
        $length = mb_strlen($line, 'UTF-8');
        if ($length > $maxLength) {
            $violations[] = sprintf('%s linia ma %d znaków (limit %d)', $where, $length, $maxLength);
        }
        if (str_contains($line, "\t")) {
            $violations[] = $where . ' tabulator zamiast spacji';
        }
        if (preg_match('/[ \t]+$/', $line) === 1) {
            $violations[] = $where . ' spacje na końcu linii';
        }
    }
    if ($code !== '' && !str_ends_with($code, "\n")) {
        $violations[] = $path . ' brak znaku nowej linii na końcu pliku';
    }

    return $violations;
}

/** @return list<array{line: int, bodyLines: int}> Nazwane funkcje i metody PHP (domknięcia liczą się do metody) */
function phpFunctions(string $code): array
{
    $tokens = PhpToken::tokenize($code);
    $functions = [];
    foreach ($tokens as $index => $token) {
        $name = $token->is(T_FUNCTION) ? nextSignificantToken($tokens, $index) : null;
        if ($name === null || !$name->is(T_STRING)) {
            continue;
        }
        $body = phpBodyLines($tokens, $index);
        if ($body !== null) {
            $functions[] = ['line' => $token->line, 'bodyLines' => $body[1] - $body[0] - 1];
        }
    }

    return $functions;
}

/** @param list<PhpToken> $tokens */
function nextSignificantToken(array $tokens, int $index): ?PhpToken
{
    for ($i = $index + 1; isset($tokens[$i]); $i++) {
        if (!$tokens[$i]->isIgnorable()) {
            return $tokens[$i];
        }
    }

    return null;
}

/**
 * @param list<PhpToken> $tokens
 *
 * @return array{0: int, 1: int}|null Linie nawiasu otwierającego i zamykającego ciało (null dla metody abstrakcyjnej)
 */
function phpBodyLines(array $tokens, int $functionIndex): ?array
{
    $openLine = null;
    $depth = 0;
    for ($i = $functionIndex + 1; isset($tokens[$i]); $i++) {
        $token = $tokens[$i];
        if ($openLine === null && $token->is(';')) {
            return null;
        }
        // "{$x}" i "${x}" w napisach też kończą się nawiasem }, więc liczą się jak otwarcie bloku.
        if ($token->is(['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
            $openLine ??= $token->line;
            $depth++;
        } elseif ($token->is('}') && --$depth === 0) {
            return [$openLine, $token->line];
        }
    }

    return null;
}

/** @return list<array{line: int, bodyLines: int}> Funkcje JavaScript (zagnieżdżone liczą się też do zewnętrznej) */
function javaScriptFunctions(string $code): array
{
    $masked = maskJavaScript($code);
    $functions = [];
    $openBraces = [];
    $line = 1;
    for ($i = 0; $i < strlen($masked); $i++) {
        $char = $masked[$i];
        if ($char === "\n") {
            $line++;
        } elseif ($char === '{') {
            $openBraces[] = [isFunctionBody(substr($masked, 0, $i)), $line];
        } elseif ($char === '}' && $openBraces !== []) {
            [$isFunction, $openLine] = array_pop($openBraces);
            if ($isFunction) {
                $functions[] = ['line' => $openLine, 'bodyLines' => $line - $openLine - 1];
            }
        }
    }

    return $functions;
}

/** Czy nawias { po tym kodzie otwiera ciało funkcji: () => {, function f() {, metoda() {, ale nie if () {. */
function isFunctionBody(string $before): bool
{
    $before = rtrim($before);
    if (str_ends_with($before, '=>')) {
        return true;
    }
    $open = str_ends_with($before, ')') ? matchingParenthesis($before) : null;
    if ($open === null) {
        return false;
    }
    $head = rtrim(substr($before, 0, $open));
    if (preg_match('/\b(?:if|for|while|switch|catch|with)(?:\s+await)?$/', $head) === 1) {
        return false;
    }

    return preg_match('/(?:function\s*\*|[\w$#]+)$/', $head) === 1;
}

function matchingParenthesis(string $text): ?int
{
    $depth = 0;
    for ($i = strlen($text) - 1; $i >= 0; $i--) {
        $depth += match ($text[$i]) {
            ')' => 1,
            '(' => -1,
            default => 0,
        };
        if ($depth === 0) {
            return $i;
        }
    }

    return null;
}

/**
 * @param array{extension: string, maxFunctionLines: ?int} $group
 *
 * @return list<string>
 */
function functionViolations(string $path, string $code, array $group): array
{
    $limit = $group['maxFunctionLines'];
    if ($limit === null) {
        return [];
    }
    $functions = $group['extension'] === 'php' ? phpFunctions($code) : javaScriptFunctions($code);
    $lines = preg_split('/\r\n|\r|\n/', $code) ?: [];
    $violations = [];
    foreach ($functions as $function) {
        if ($function['bodyLines'] > $limit) {
            $signature = mb_substr(trim($lines[$function['line'] - 1]), 0, 70);
            $violations[] = sprintf(
                '%s:%d funkcja ma %d linii ciała (limit %d): %s',
                $path,
                $function['line'],
                $function['bodyLines'],
                $limit,
                $signature,
            );
        }
    }

    return $violations;
}

$root = dirname(__DIR__);
$violations = [];
$fileCount = 0;
foreach (FILE_GROUPS as $group) {
    foreach (projectFiles($root, $group['paths'], [$group['extension']]) as $path) {
        $code = (string) file_get_contents($root . '/' . $path);
        $fileCount++;
        array_push($violations, ...lineViolations($path, $code, $group['maxLineLength']));
        array_push($violations, ...functionViolations($path, $code, $group));
    }
}

foreach ($violations as $violation) {
    echo $violation, "\n";
}
if ($violations === []) {
    printf("Kod spełnia zasady czytelności (sprawdzone pliki: %d).\n", $fileCount);
    exit(0);
}

printf("Naruszenia zasad czytelności: %d (sprawdzone pliki: %d).\n", count($violations), $fileCount);
exit(1);
