<?php

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    /** @param array{bool, bool, bool} $permissions isStaff, isModerator, isAdmin */
    #[DataProvider('roleProvider')]
    public function testRoleDeterminesPermissions(string $role, string $labelKey, array $permissions): void
    {
        $user = new User(1, 'ola', 'ola@example.com', null, $role);

        self::assertSame($labelKey, $user->getRoleLabelKey());
        self::assertSame($permissions, [$user->isStaff(), $user->isModerator(), $user->isAdmin()]);
    }

    /** @return iterable<string, array{string, string, array{bool, bool, bool}}> */
    public static function roleProvider(): iterable
    {
        yield 'użytkownik' => [User::ROLE_USER, 'role.user', [false, false, false]];
        yield 'moderator' => [User::ROLE_MODERATOR, 'role.moderator', [true, true, false]];
        yield 'administrator' => [User::ROLE_ADMIN, 'role.admin', [true, false, true]];
    }

    public function testHasRoleAcceptsAnyOfTheGivenRoles(): void
    {
        $moderator = new User(1, 'mod', 'mod@example.com', null, User::ROLE_MODERATOR);

        self::assertTrue($moderator->hasRole(User::ROLE_ADMIN, User::ROLE_MODERATOR));
        self::assertFalse($moderator->hasRole(User::ROLE_ADMIN));
    }

    #[DataProvider('invalidRoleProvider')]
    public function testUnknownRoleIsRejected(string $role): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new User(1, 'ola', 'ola@example.com', null, $role);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidRoleProvider(): iterable
    {
        yield 'nieznana rola' => ['root'];
        yield 'pusty tekst' => [''];
        yield 'wielkie litery' => ['Admin'];
    }

    public function testDefaultAvatarIsUsedWithoutOwnPicture(): void
    {
        $withAvatar = new User(1, 'ola', 'ola@example.com', '/uploads/avatars/a.jpg');

        self::assertSame(User::DEFAULT_AVATAR, (new User(1, 'ola', 'ola@example.com'))->getAvatarUrl());
        self::assertSame('/uploads/avatars/a.jpg', $withAvatar->getAvatarUrl());
    }

    public function testWhitespaceOnlyBioDoesNotCount(): void
    {
        self::assertFalse((new User(1, 'ola', 'ola@example.com', null, User::ROLE_USER, "  \n "))->hasBio());
        self::assertTrue((new User(1, 'ola', 'ola@example.com', null, User::ROLE_USER, 'Fotografka'))->hasBio());
    }
}
