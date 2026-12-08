<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Sprawdzenie adresu powrotu przed przekierowaniem (ochrona przed otwartym przekierowaniem, open redirect).
 *
 * Wspólne dla powrotu po zalogowaniu (LoginRedirect), po oznaczeniu powiadomień jako przeczytane i po zmianie języka:
 * przyjmowane są wyłącznie ścieżki tej aplikacji, a każde miejsce dodaje własną listę dozwolonych stron.
 */
final class LocalPath
{
    private const MAX_LENGTH = 2000;

    /** Czy wartość jest ścieżką tej aplikacji, np. /spot/details/4?report=submitted. */
    public static function isSafe(mixed $candidate): bool
    {
        if (!is_string($candidate) || $candidate === '' || strlen($candidate) > self::MAX_LENGTH) {
            return false;
        }

        // Jeden ukośnik na początku. „//host” to adres innej strony, „\” przeglądarki traktują jak „/”,
        // a znaki sterujące (np. nowa linia) mogłyby rozbić nagłówek Location.
        if ($candidate[0] !== '/' || str_starts_with($candidate, '//') || str_contains($candidate, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $candidate) === 1) {
            return false;
        }

        $parts = parse_url($candidate);

        return $parts !== false && !isset($parts['scheme']) && !isset($parts['host']);
    }

    /** Sama ścieżka bezpiecznego adresu (bez query stringu i fragmentu), np. /spot/details/4. */
    public static function pathOf(string $safePath): string
    {
        $path = parse_url($safePath, PHP_URL_PATH);

        return is_string($path) ? $path : '';
    }
}
