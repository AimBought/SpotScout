<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\UserCredentials;
use PHPUnit\Framework\TestCase;

final class UserCredentialsTest extends TestCase
{
    public function testCorrectPasswordIsVerified(): void
    {
        $credentials = new UserCredentials(4, password_hash('Haslo12345', PASSWORD_DEFAULT));

        self::assertTrue($credentials->verifyPassword('Haslo12345'));
        self::assertSame(4, $credentials->getUserId());
    }

    public function testWrongPasswordIsRejected(): void
    {
        $credentials = new UserCredentials(4, password_hash('Haslo12345', PASSWORD_DEFAULT));

        self::assertFalse($credentials->verifyPassword('haslo12345'));
        self::assertFalse($credentials->verifyPassword(''));
    }

    public function testHashWithOlderSettingsNeedsRehash(): void
    {
        $outdated = new UserCredentials(4, password_hash('Haslo12345', PASSWORD_BCRYPT, ['cost' => 4]));
        $current = new UserCredentials(4, password_hash('Haslo12345', PASSWORD_DEFAULT));

        self::assertTrue($outdated->needsRehash());
        self::assertFalse($current->needsRehash());
    }
}
