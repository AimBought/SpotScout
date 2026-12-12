<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Model\User;
use App\Repository\UserRepositoryInterface;
use App\Service\AvatarService;
use App\Service\ImageStorageInterface;
use PHPUnit\Framework\TestCase;

/** Zmiana awatara: kolejność zapisu i usuwania plików, także gdy plik albo baza zawiedzie. */
final class AvatarServiceTest extends TestCase
{
    private const FILE = ['name' => 'nowy.png'];
    private const OLD_PATH = '/uploads/avatars/stary.jpg';
    private const NEW_PATH = '/uploads/avatars/nowy.png';

    public function testOldFileIsDeletedAfterTheNewPathIsSaved(): void
    {
        $steps = [];
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects(self::once())->method('storeAvatar')->with(self::FILE)->willReturn(self::NEW_PATH);
        $images->expects(self::once())->method('delete')->with(self::OLD_PATH)
            ->willReturnCallback(static function () use (&$steps): bool {
                $steps[] = 'usunięty stary plik';

                return true;
            });
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects(self::once())->method('updateAvatar')->with(3, self::NEW_PATH)
            ->willReturnCallback(static function () use (&$steps): void {
                $steps[] = 'zapisana ścieżka';
            });

        (new AvatarService($users, $images))->replace(self::user(), self::FILE);

        self::assertSame(['zapisana ścieżka', 'usunięty stary plik'], $steps);
    }

    public function testInvalidFileLeavesTheOldAvatar(): void
    {
        $error = new UserFacingException(new Message('validation.image_invalid'));
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects(self::once())->method('storeAvatar')->willThrowException($error);
        $images->expects(self::never())->method('delete');
        $users = $this->createMock(UserRepositoryInterface::class);
        $users->expects(self::never())->method('updateAvatar');

        $this->expectExceptionObject($error);
        (new AvatarService($users, $images))->replace(self::user(), self::FILE);
    }

    public function testDatabaseErrorLeavesTheOldFile(): void
    {
        $error = new \PDOException('Brak połączenia z bazą');
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects(self::once())->method('storeAvatar')->willReturn(self::NEW_PATH);
        $images->expects(self::never())->method('delete');
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('updateAvatar')->willThrowException($error);

        $this->expectExceptionObject($error);
        (new AvatarService($users, $images))->replace(self::user(), self::FILE);
    }

    private static function user(): User
    {
        return new User(3, 'ola', 'ola@example.com', self::OLD_PATH);
    }
}
