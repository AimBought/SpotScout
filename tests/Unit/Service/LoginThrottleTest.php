<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Model\LoginFailureCount;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Service\LoginThrottle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginThrottleTest extends TestCase
{
    private const WINDOW = 900;
    private const IP = '203.0.113.7';

    #[DataProvider('allowedProvider')]
    public function testLoginIsAllowedBelowBothLimits(int $accountFailures, int $ipFailures): void
    {
        $throttle = $this->throttle(
            new LoginFailureCount($accountFailures, 120),
            new LoginFailureCount($ipFailures, 120),
        );

        self::assertNull($throttle->secondsUntilAllowed('ola', self::IP));
    }

    /** @return iterable<string, array{int, int}> */
    public static function allowedProvider(): iterable
    {
        yield 'brak prób' => [0, 0];
        yield 'jedna próba przed limitem konta' => [4, 4];
        yield 'jedna próba przed limitem IP' => [0, 19];
    }

    public function testAccountLimitBlocksUntilTheOldestFailureExpires(): void
    {
        $throttle = $this->throttle(new LoginFailureCount(5, 300), new LoginFailureCount(5, 300));
        $this->expectErrorLog();

        self::assertSame(600, $throttle->secondsUntilAllowed('ola', self::IP));
    }

    public function testIpLimitBlocksEvenForAnotherAccount(): void
    {
        $throttle = $this->throttle(new LoginFailureCount(0, null), new LoginFailureCount(20, 840));
        $this->expectErrorLog();

        self::assertSame(60, $throttle->secondsUntilAllowed('marek', self::IP));
    }

    public function testLongerOfBothBlocksWinsAndIsAtLeastOneSecond(): void
    {
        $this->expectErrorLog();

        self::assertSame(700, $this->throttle(new LoginFailureCount(5, 200), new LoginFailureCount(20, 500))
            ->secondsUntilAllowed('ola', self::IP));
        self::assertSame(1, $this->throttle(new LoginFailureCount(5, 900), new LoginFailureCount(0, null))
            ->secondsUntilAllowed('ola', self::IP));
    }

    public function testIdentifierIsNormalizedLikeAtLogin(): void
    {
        $attempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $attempts->expects($this->once())->method('countRecentForAccount')
            ->with('ola@example.com', self::IP, self::WINDOW)->willReturn(new LoginFailureCount(0, null));
        $attempts->method('countRecentForIp')->willReturn(new LoginFailureCount(0, null));
        $attempts->expects($this->once())->method('recordFailure')->with('ola@example.com', self::IP);
        $attempts->expects($this->once())->method('clearForAccount')->with('ola@example.com', self::IP);
        $throttle = new LoginThrottle($attempts, 5, 20, self::WINDOW);
        $this->expectErrorLog();

        self::assertNull($throttle->secondsUntilAllowed('  Ola@Example.COM ', self::IP));
        $throttle->recordFailure('  Ola@Example.COM ', self::IP);
        $throttle->recordSuccess('OLA@example.com', self::IP);
    }

    private function throttle(LoginFailureCount $account, LoginFailureCount $ip): LoginThrottle
    {
        $attempts = $this->createStub(LoginAttemptRepositoryInterface::class);
        $attempts->method('countRecentForAccount')->willReturn($account);
        $attempts->method('countRecentForIp')->willReturn($ip);

        return new LoginThrottle($attempts, 5, 20, self::WINDOW);
    }
}
