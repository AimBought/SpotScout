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

    /** Strony, na które powrót nie ma sensu: strona dla gości albo pętla logowania. */
    private const EXCLUDED_PATHS = ['/', '/login', '/logout', '/register'];

    /** Czy wartość jest bezpieczną ścieżką lokalną (LocalPath), na którą można wrócić po zalogowaniu. */
    public static function isSafe(mixed $candidate): bool
    {
        if (!LocalPath::isSafe($candidate)) {
            return false;
        }

        $path = strtolower(rtrim(LocalPath::pathOf($candidate), '/'));

        return !in_array($path === '' ? '/' : $path, self::EXCLUDED_PATHS, true);
    }

    /** Link do logowania z powrotem na podaną stronę albo zwykły /login, gdy strona się do tego nie nadaje. */
    public static function loginUrl(mixed $returnPath): string
    {
        // Ukośniki mogą zostać w query stringu, więc link pozostaje czytelny (?next=/spot/details/4).
        return self::isSafe($returnPath) ? '/login?next=' . strtr(rawurlencode($returnPath), ['%2F' => '/']) : '/login';
    }
}
