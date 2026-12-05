<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Adres powrotu po zalogowaniu (parametr `next`, np. /login?next=/profile).
 *
 * Przyjmowane są wyłącznie ścieżki tej aplikacji. Dzięki temu link /login?next=… nie może
 * przekierować zalogowanego użytkownika na obcą stronę (otwarte przekierowanie, open redirect).
 */
final class LoginRedirect
{
    /** Strona po zalogowaniu, gdy nie ma (poprawnego) adresu powrotu. */
    public const DEFAULT_TARGET = '/explore';

    private const MAX_LENGTH = 2000;

    /** Strony, na które powrót nie ma sensu: strona dla gości albo pętla logowania. */
    private const EXCLUDED_PATHS = ['/', '/login', '/logout', '/register'];

    /** Czy wartość jest bezpieczną ścieżką lokalną, na którą można wrócić po zalogowaniu. */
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
        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return false;
        }

        $path = strtolower(rtrim($parts['path'] ?? '', '/'));

        return !in_array($path === '' ? '/' : $path, self::EXCLUDED_PATHS, true);
    }

    /** Link do logowania z powrotem na podaną stronę albo zwykły /login, gdy strona się do tego nie nadaje. */
    public static function loginUrl(mixed $returnPath): string
    {
        // Ukośniki mogą zostać w query stringu, więc link pozostaje czytelny (?next=/spot/details/4).
        return self::isSafe($returnPath) ? '/login?next=' . strtr(rawurlencode($returnPath), ['%2F' => '/']) : '/login';
    }
}
