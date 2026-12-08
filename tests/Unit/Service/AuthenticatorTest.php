<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Model\UserCredentials;
use App\Repository\UserRepositoryInterface;
use App\Service\Authenticator;
use PHPUnit\Framework\TestCase;

final class AuthenticatorTest extends TestCase
{
    private const PASSWORD = 'Haslo12345';

    public function testCorrectPasswordReturnsTheUserId(): void
    {
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findCredentialsByEmailOrName')->with('ola')
            ->willReturn(new UserCredentials(4, password_hash(self::PASSWORD, PASSWORD_DEFAULT)));
        $users->expects($this->never())->method('updatePasswordHash');

        self::assertSame(4, (new Authenticator($users))->authenticate('ola', self::PASSWORD));
    }

    public function testWrongPasswordReturnsNull(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findCredentialsByEmailOrName')
            ->willReturn(new UserCredentials(4, password_hash(self::PASSWORD, PASSWORD_DEFAULT)));

        self::assertNull((new Authenticator($users))->authenticate('ola', 'zle-haslo'));
    }

    public function testUnknownAccountReturnsNull(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findCredentialsByEmailOrName')->willReturn(null);

        self::assertNull((new Authenticator($users))->authenticate('nikt@example.com', self::PASSWORD));
    }

    public function testOutdatedHashIsRecalculatedAfterSuccessfulLogin(): void
    {
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->method('findCredentialsByEmailOrName')
            ->willReturn(new UserCredentials(4, password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4])));
        $users->expects($this->once())->method('updatePasswordHash')->with(
            4,
            $this->callback(static fn (string $hash): bool => password_verify(self::PASSWORD, $hash)
                && !password_needs_rehash($hash, PASSWORD_DEFAULT)),
        );

        self::assertSame(4, (new Authenticator($users))->authenticate('ola', self::PASSWORD));
    }

    public function testHashIsSaltedAndVerifiable(): void
    {
        $authenticator = new Authenticator($this->createStub(UserRepositoryInterface::class));

        $first = $authenticator->hashPassword(self::PASSWORD);
        $second = $authenticator->hashPassword(self::PASSWORD);

        self::assertNotSame($first, $second);
        self::assertTrue(password_verify(self::PASSWORD, $first));
        self::assertStringNotContainsString(self::PASSWORD, $first);
    }
}
