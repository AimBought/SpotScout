<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\LoginRedirect;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginRedirectTest extends TestCase
{
    #[DataProvider('returnPathProvider')]
    public function testLoginLinkKeepsTheReturnPathOnlyWhenItMakesSense(mixed $returnPath, string $expectedUrl): void
    {
        self::assertSame($expectedUrl, LoginRedirect::loginUrl($returnPath));
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function returnPathProvider(): iterable
    {
        yield 'strona spotu' => ['/spot/details/4', '/login?next=/spot/details/4'];
        yield 'parametry zakodowane' => ['/explore?q=a b', '/login?next=/explore%3Fq%3Da%20b'];
        yield 'logowanie (pętla)' => ['/login', '/login'];
        yield 'logowanie wielkimi literami' => ['/LOGIN/', '/login'];
        yield 'rejestracja' => ['/register', '/login'];
        yield 'strona dla gości' => ['/', '/login'];
        yield 'obca strona' => ['//evil.com', '/login'];
        yield 'brak adresu' => [null, '/login'];
    }

    public function testOnlySafeNonLoginPagesAreAcceptedAfterLogin(): void
    {
        self::assertTrue(LoginRedirect::isSafe('/profile'));
        self::assertFalse(LoginRedirect::isSafe('/logout'));
        self::assertFalse(LoginRedirect::isSafe('https://evil.com'));
    }
}
