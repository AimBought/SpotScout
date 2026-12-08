<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\LocalPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocalPathTest extends TestCase
{
    #[DataProvider('safePathProvider')]
    public function testPathsOfThisApplicationAreSafe(string $path): void
    {
        self::assertTrue(LocalPath::isSafe($path));
    }

    /** @return iterable<string, array{string}> */
    public static function safePathProvider(): iterable
    {
        yield 'strona główna' => ['/'];
        yield 'zwykła ścieżka' => ['/explore'];
        yield 'z parametrami' => ['/spot/details/4?report=submitted'];
        yield 'z fragmentem' => ['/explore?q=a%20b#mapa'];
    }

    #[DataProvider('unsafePathProvider')]
    public function testForeignOrMalformedAddressesAreRejected(mixed $candidate): void
    {
        self::assertFalse(LocalPath::isSafe($candidate));
    }

    /** @return iterable<string, array{mixed}> */
    public static function unsafePathProvider(): iterable
    {
        yield 'pusty' => [''];
        yield 'bez ukośnika' => ['explore'];
        yield 'inny host (//)' => ['//evil.com'];
        yield 'pełny adres' => ['https://evil.com/profile'];
        yield 'odwrotny ukośnik' => ['/\\evil.com'];
        yield 'nowa linia (rozbicie nagłówka)' => ["/profile\r\nSet-Cookie: x=1"];
        yield 'znak DEL' => ["/profile\x7F"];
        yield 'za długi' => ['/' . str_repeat('a', 2000)];
        yield 'nie tekst' => [['/profile']];
        yield 'null' => [null];
    }

    public function testPathOfDropsQueryAndFragment(): void
    {
        self::assertSame('/spot/details/4', LocalPath::pathOf('/spot/details/4?x=1#galeria'));
    }
}
