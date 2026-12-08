<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Obsługiwane języki interfejsu i wybór języka zapamiętany w ciasteczku.
 *
 * Bez ciasteczka obowiązuje język domyślny. Aplikacja celowo nie zgaduje języka z nagłówka
 * Accept-Language: ta sama strona wygląda tak samo w każdej przeglądarce, dopóki użytkownik
 * sam nie zmieni języka przełącznikiem w nagłówku.
 */
final class Locale
{
    /** Kody języków (ISO 639-1), także w atrybucie lang i w nazwie pliku katalogu tłumaczeń. */
    public const SUPPORTED = ['pl', 'en'];
    public const DEFAULT = 'pl';

    public const COOKIE_NAME = 'spotscout_lang';
    /** Wybór języka obowiązuje rok od ostatniej zmiany. */
    private const COOKIE_LIFETIME = 365 * 24 * 3600;

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::SUPPORTED, true);
    }

    /** Język z ciasteczka albo domyślny, gdy ciasteczka nie ma lub ma nieznaną wartość. */
    public static function fromCookie(mixed $value): string
    {
        return self::isSupported($value) ? $value : self::DEFAULT;
    }

    /**
     * Zapamiętuje wybór w ciasteczku. Ciasteczko nie jest potrzebne skryptom (HttpOnly) i nie jest
     * wysyłane przy żądaniach z innych witryn poza zwykłymi linkami (SameSite=Lax).
     */
    public static function remember(string $locale, bool $isHttps): void
    {
        setcookie(self::COOKIE_NAME, $locale, [
            'expires' => time() + self::COOKIE_LIFETIME,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
