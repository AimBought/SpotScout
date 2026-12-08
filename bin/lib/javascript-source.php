<?php

declare(strict_types=1);

/**
 * Prosty lekser JavaScriptu dla skryptów kontroli jakości w bin/ (check-code-style, check-translations):
 * rozpoznaje komentarze, napisy, szablony `...` i wyrażenia regularne, żeby ich treść nie była brana za kod.
 */

/** Znaki, po których ukośnik w JavaScript zaczyna wyrażenie regularne, a nie dzielenie. */
const REGEX_PRECEDING_CHARACTERS = '(,=:[!&|?{};+-*%<>~^';

/** Wstawka ${...} w szablonie `...` (z jednym poziomem zagnieżdżonych nawiasów klamrowych). */
const TEMPLATE_EXPRESSION_PATTERN = '/\$\{(?:[^{}]|\{[^{}]*\})*\}/';

/**
 * Komentarze, napisy, szablony i wyrażenia regularne w kolejności występowania w kodzie.
 *
 * Pozycje są w bajtach, end wskazuje znak za literałem.
 *
 * @return list<array{start: int, end: int, kind: 'comment'|'string'|'template'|'regex'}>
 */
function javaScriptLiterals(string $code): array
{
    $literals = [];
    // Kod przed bieżącą pozycją, z którego startsRegex() odczytuje ostatni znak. Napis zostawia w nim swoje
    // ograniczniki, żeby kolejny ukośnik po nim był dzieleniem, a nie wyrażeniem regularnym.
    $before = '';
    $length = strlen($code);
    for ($i = 0; $i < $length;) {
        $end = javaScriptLiteralEnd($code, $i, $before);
        if ($end === null) {
            $before .= $code[$i++];
            continue;
        }
        $kind = match (true) {
            $code[$i] === '/' && in_array($code[$i + 1] ?? '', ['/', '*'], true) => 'comment',
            $code[$i] === '/' => 'regex',
            $code[$i] === '`' => 'template',
            default => 'string',
        };
        $literals[] = ['start' => $i, 'end' => $end, 'kind' => $kind];
        $before .= $kind === 'comment' ? ' ' : $code[$i] . ' ' . $code[$end - 1];
        $i = $end;
    }

    return $literals;
}

/**
 * Kod JavaScript z zamaskowanymi komentarzami, napisami i wyrażeniami regularnymi: ich treść zastępują
 * spacje (końce linii zostają), więc nawiasy w tekście nie zaburzają dopasowania nawiasów kodu.
 * Napisy i wyrażenia regularne zachowują ograniczniki.
 */
function maskJavaScript(string $code): string
{
    $masked = $code;
    foreach (javaScriptLiterals($code) as ['start' => $start, 'end' => $end, 'kind' => $kind]) {
        [$from, $to] = $kind === 'comment' ? [$start, $end] : [$start + 1, $end - 1];
        $blank = preg_replace('/[^\n]/', ' ', substr($code, $from, $to - $from));
        $masked = substr_replace($masked, $blank, $from, $to - $from);
    }

    return $masked;
}

/**
 * Napisy i statyczne części szablonów `...` (bez wstawek ${...}) z numerem linii początku, bez komentarzy
 * i wyrażeń regularnych. Treść jest surowa: sekwencje ucieczki nie są rozwijane.
 *
 * @return list<array{line: int, text: string}>
 */
function javaScriptStrings(string $code): array
{
    $strings = [];
    foreach (javaScriptLiterals($code) as ['start' => $start, 'end' => $end, 'kind' => $kind]) {
        if ($kind === 'comment' || $kind === 'regex') {
            continue;
        }
        $content = substr($code, $start + 1, $end - $start - 2);
        $line = substr_count($code, "\n", 0, $start) + 1;
        foreach ($kind === 'template' ? preg_split(TEMPLATE_EXPRESSION_PATTERN, $content) : [$content] as $part) {
            $strings[] = ['line' => $line, 'text' => $part];
        }
    }

    return $strings;
}

/** Pozycja za komentarzem, napisem lub wyrażeniem regularnym od pozycji $i (null, gdy to zwykły kod). */
function javaScriptLiteralEnd(string $code, int $i, string $maskedBefore): ?int
{
    $next = $code[$i + 1] ?? '';

    return match (true) {
        $code[$i] === '/' && $next === '/' => strpos($code, "\n", $i) ?: strlen($code),
        $code[$i] === '/' && $next === '*' => (strpos($code, '*/', $i + 2) ?: strlen($code) - 2) + 2,
        $code[$i] === '"', $code[$i] === "'" => quotedEnd($code, $i, $code[$i]),
        $code[$i] === '`' => templateEnd($code, $i),
        $code[$i] === '/' && startsRegex($maskedBefore) => regexEnd($code, $i),
        default => null,
    };
}

function quotedEnd(string $code, int $start, string $quote): int
{
    for ($i = $start + 1; $i < strlen($code); $i++) {
        if ($code[$i] === '\\') {
            $i++;
        } elseif ($code[$i] === $quote) {
            return $i + 1;
        }
    }

    return strlen($code);
}

/** Koniec szablonu `...`: nawiasy we wstawkach ${...} nie kończą szablonu. */
function templateEnd(string $code, int $start): int
{
    $depth = 0;
    for ($i = $start + 1; $i < strlen($code); $i++) {
        $char = $code[$i];
        if ($char === '\\') {
            $i++;
        } elseif ($char === '{' && ($depth > 0 || ($code[$i - 1] === '$'))) {
            $depth++;
        } elseif ($char === '}' && $depth > 0) {
            $depth--;
        } elseif ($char === '`' && $depth === 0) {
            return $i + 1;
        }
    }

    return strlen($code);
}

function startsRegex(string $maskedBefore): bool
{
    $before = rtrim($maskedBefore);
    if ($before === '' || str_contains(REGEX_PRECEDING_CHARACTERS, substr($before, -1))) {
        return true;
    }

    return preg_match('/\b(?:return|typeof|case|do|else|in|of|new|delete|void|throw)$/', $before) === 1;
}

/** Koniec wyrażenia regularnego /.../flagi: ukośnik w klasie znaków [...] go nie kończy. */
function regexEnd(string $code, int $start): int
{
    $inClass = false;
    for ($i = $start + 1; $i < strlen($code); $i++) {
        $char = $code[$i];
        if ($char === '\\') {
            $i++;
        } elseif ($char === '[' || $char === ']') {
            $inClass = $char === '[';
        } elseif ($char === '/' && !$inClass) {
            return $i + 1 + strspn($code, 'dgimsuvy', $i + 1);
        }
    }

    return strlen($code);
}
