<?php

declare(strict_types=1);

namespace App\Tests\Unit\I18n;

use App\I18n\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase
{
    #[DataProvider('supportedProvider')]
    public function testSupportedLanguagesAreAccepted(string $locale): void
    {
        self::assertTrue(Locale::isSupported($locale));
        self::assertSame($locale, Locale::fromCookie($locale));
    }

    /** @return iterable<string, array{string}> */
    public static function supportedProvider(): iterable
    {
        yield 'polski' => ['pl'];
        yield 'angielski' => ['en'];
    }

    #[DataProvider('unsupportedProvider')]
    public function testUnknownCookieValueGivesTheDefaultLanguage(mixed $cookie): void
    {
        self::assertFalse(Locale::isSupported($cookie));
        self::assertSame(Locale::DEFAULT, Locale::fromCookie($cookie));
    }

    /** @return iterable<string, array{mixed}> */
    public static function unsupportedProvider(): iterable
    {
        yield 'nieobsługiwany język' => ['de'];
        yield 'wielkie litery' => ['EN'];
        yield 'pusty tekst' => [''];
        yield 'brak ciasteczka' => [null];
        yield 'tablica z ?lang[]=' => [['en']];
        yield 'liczba' => [1];
    }
}
