<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\SpotInputDTO;
use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Model\RemovedImage;
use App\Model\Spot;
use App\Model\User;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\SpotRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\SpotService;
use App\Tests\Support\ModelFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Reguły biznesowe spotów. Repozytoria, powiadomienia i pliki zastępują atrapy interfejsów,
 * więc test nie łączy się z bazą i nie zapisuje plików.
 */
final class SpotServiceTest extends TestCase
{
    private const AUTHOR_ID = 5;

    public function testAdminSpotIsPublishedImmediatelyWithoutNotifyingModerators(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->expects($this->once())->method('save')->with($this->callback(
            static fn (SpotInputDTO $input): bool => $input->status === Spot::STATUS_APPROVED
                && $input->coverImagePath === 'a.jpg' && $input->authorId === 1,
        ))->willReturn(7);
        $spots->expects($this->once())->method('saveAdditionalImages')->with(7, ['b.jpg'], 1);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->never())->method('notifyModeratorsAboutPendingSpot');

        $admin = ModelFactory::user(1, User::ROLE_ADMIN);
        $service = $this->service($spots, $notifications);
        $published = $service->create($admin, 'Hala', null, ['Industrial'], 50, 19, ['a.jpg', 'b.jpg']);

        self::assertTrue($published);
    }

    public function testUserSpotWaitsForModerationAndNotifiesModerators(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->expects($this->once())->method('save')
            ->with($this->callback(static fn (SpotInputDTO $input): bool => $input->status === Spot::STATUS_PENDING))
            ->willReturn(7);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->once())->method('notifyModeratorsAboutPendingSpot')->with(7, 'Hala', 3);

        $service = $this->service($spots, $notifications);
        $published = $service->create(ModelFactory::user(3), 'Hala', 'Opis', ['Urban'], 50, 19, ['a.jpg']);

        self::assertFalse($published);
    }

    public function testSpotWithoutImagesIsRejectedBeforeSaving(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->expects($this->never())->method('save');
        $this->expectException(\InvalidArgumentException::class);

        $this->service($spots)->create(ModelFactory::user(3), 'Hala', null, ['Urban'], 50, 19, []);
    }

    public function testUserPhotosWaitForModerationAndEachNotifiesModerators(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->expects($this->once())->method('addImageContribution')
            ->with(7, 3, ['a.jpg', 'b.jpg'], Spot::STATUS_PENDING)->willReturn([11, 12]);
        $notifiedImages = [];
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->exactly(2))->method('notifyModeratorsAboutPendingImage')
            ->willReturnCallback(static function (int $imageId) use (&$notifiedImages): void {
                $notifiedImages[] = $imageId;
            });

        $service = $this->service($spots, $notifications);
        $published = $service->contributeImages(ModelFactory::spot(), ModelFactory::user(3), ['a.jpg', 'b.jpg']);

        self::assertFalse($published);
        self::assertSame([11, 12], $notifiedImages);
    }

    public function testAdminPhotosArePublishedWithoutNotification(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->expects($this->once())->method('addImageContribution')
            ->with(7, 1, ['a.jpg'], Spot::STATUS_APPROVED)->willReturn([11]);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->never())->method('notifyModeratorsAboutPendingImage');

        $admin = ModelFactory::user(1, User::ROLE_ADMIN);

        $service = $this->service($spots, $notifications);

        self::assertTrue($service->contributeImages(ModelFactory::spot(), $admin, ['a.jpg']));
    }

    public function testPhotoLimitDeletesTheStoredFilesAndPassesTheErrorOn(): void
    {
        $limit = new UserFacingException(new Message('js.spot.own_image_limit', ['max' => 10]));
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('addImageContribution')->willThrowException($limit);
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->once())->method('deleteAll')->with(['a.jpg', 'b.jpg']);
        $this->expectExceptionObject($limit);

        $service = $this->service($spots, null, null, $images);
        $service->contributeImages(ModelFactory::spot(), ModelFactory::user(3), ['a.jpg', 'b.jpg']);
    }

    public function testModerationEditOfAnotherUsersSpotNotifiesTheOwnerWithTheReason(): void
    {
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('updateMetadata')->willReturn(true);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->once())->method('create')->with(
            self::AUTHOR_ID,
            new Message('notification.spot_updated_by_moderation', ['title' => 'Nowa nazwa', 'reason' => 'Literówka']),
        );

        $moderator = ModelFactory::user(2, User::ROLE_MODERATOR);
        $saved = $this->service($spots, $notifications)
            ->updateMetadata(ModelFactory::spot(), $moderator, 'Nowa nazwa', null, ['Urban'], 50, 19, 'Literówka');

        self::assertTrue($saved);
    }

    #[DataProvider('editWithoutNotificationProvider')]
    public function testEditWithoutNotification(bool $repositoryResult, User $editor): void
    {
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('updateMetadata')->willReturn($repositoryResult);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->never())->method('create');

        $saved = $this->service($spots, $notifications)
            ->updateMetadata(ModelFactory::spot(), $editor, 'Nowa nazwa', null, ['Urban'], 50, 19, '');

        self::assertSame($repositoryResult, $saved);
    }

    /** @return iterable<string, array{bool, User}> */
    public static function editWithoutNotificationProvider(): iterable
    {
        yield 'autor edytuje własny spot' => [true, ModelFactory::user(self::AUTHOR_ID)];
        yield 'spot usunięty w międzyczasie' => [false, ModelFactory::user(2, User::ROLE_MODERATOR)];
    }

    #[DataProvider('photoDeletionProvider')]
    public function testPhotoAuthorIsNotifiedDependingOnWhoDeletedIt(
        User $actor,
        string $reason,
        string $expectedKey,
    ): void {
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('deletePublishedPhoto')->willReturn(new RemovedImage(7, '/uploads/spots/b.jpg', 6));
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->once())->method('delete')->with('/uploads/spots/b.jpg');
        $params = $reason === '' ? ['title' => 'Stara hala'] : ['title' => 'Stara hala', 'reason' => $reason];
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->once())->method('create')->with(6, new Message($expectedKey, $params));

        $service = $this->service($spots, $notifications, null, $images);

        self::assertTrue($service->deletePhoto(ModelFactory::spot(), '12', $actor, $reason));
    }

    /** @return iterable<string, array{User, string, string}> */
    public static function photoDeletionProvider(): iterable
    {
        $moderator = ModelFactory::user(2, User::ROLE_MODERATOR);
        yield 'moderacja z powodem' => [$moderator, 'Znak wodny', 'notification.photo_deleted_with_reason'];
        yield 'moderator na swoim spocie' => [$moderator, '', 'notification.photo_deleted_by_moderation'];
        yield 'właściciel spotu' => [ModelFactory::user(self::AUTHOR_ID), '', 'notification.photo_deleted'];
    }

    public function testDeletingOwnPhotoDoesNotNotify(): void
    {
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('deletePublishedPhoto')->willReturn(new RemovedImage(7, '/uploads/spots/b.jpg', 6));
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->never())->method('create');

        $service = $this->service($spots, $notifications);

        self::assertTrue($service->deletePhoto(ModelFactory::spot(), '12', ModelFactory::user(6)));
    }

    public function testPhotoDeletedInTheMeantimeReturnsFalseAndKeepsFiles(): void
    {
        $spots = $this->createStub(SpotRepositoryInterface::class);
        $spots->method('deletePublishedPhoto')->willReturn(null);
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->never())->method('delete');

        $service = $this->service($spots, null, null, $images);

        self::assertFalse($service->deletePhoto(ModelFactory::spot(), '12', ModelFactory::user(6)));
    }

    public function testAdminDeletingAnotherUsersSpotNotifiesTheAuthorAndRemovesFiles(): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->method('findImagePaths')->willReturn(['/uploads/spots/a.jpg', '/uploads/spots/b.jpg']);
        $spots->expects($this->once())->method('delete')->with(7);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->once())->method('create')->with(
            self::AUTHOR_ID,
            new Message('notification.spot_deleted_by_admin', ['title' => 'Stara hala', 'reason' => 'Regulamin']),
        );
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->once())->method('deleteAll')->with(['/uploads/spots/a.jpg', '/uploads/spots/b.jpg']);

        $admin = ModelFactory::user(1, User::ROLE_ADMIN);
        $service = $this->service($spots, $notifications, null, $images);

        self::assertTrue($service->delete(ModelFactory::spot(), $admin, 'Regulamin'));
    }

    #[DataProvider('ownerDeletionProvider')]
    public function testOwnerDeletesOwnSpotWithoutNotification(bool $deleted): void
    {
        $spots = $this->createMock(SpotRepositoryInterface::class);
        $spots->method('findImagePaths')->willReturn(['/uploads/spots/a.jpg']);
        $spots->expects($this->once())->method('deleteOwnedByUser')->with(7, self::AUTHOR_ID)->willReturn($deleted);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->never())->method('create');
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($deleted ? $this->once() : $this->never())->method('deleteAll');

        $owner = ModelFactory::user(self::AUTHOR_ID);
        $service = $this->service($spots, $notifications, null, $images);

        self::assertSame($deleted, $service->delete(ModelFactory::spot(), $owner));
    }

    /** @return iterable<string, array{bool}> */
    public static function ownerDeletionProvider(): iterable
    {
        yield 'spot usunięty, pliki skasowane' => [true];
        yield 'spot usunięty wcześniej, pliki zostają' => [false];
    }

    public function testModeratorDeletionRequestIsEscalatedToAdmins(): void
    {
        $reports = $this->createMock(ReportRepositoryInterface::class);
        $reports->expects($this->once())->method('createEscalatedDelete')->with(7, 2, 'Spam');
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $params = ['title' => 'Stara hala', 'reason' => 'Spam'];
        $expected = new Message('notification.spot_flagged_for_deletion', $params);
        $notifications->expects($this->once())->method('notifyAdmins')->with($expected);

        $moderator = ModelFactory::user(2, User::ROLE_MODERATOR);
        $this->service(null, $notifications, $reports)->requestDeletion(ModelFactory::spot(), $moderator, 'Spam');
    }

    public function testReportNotifiesModeratorsExceptTheReporter(): void
    {
        $reports = $this->createMock(ReportRepositoryInterface::class);
        $reports->expects($this->once())->method('create')
            ->with(7, 3, 'location', 'Zła pinezka', 49.2, 20.07, [])->willReturn(9);
        $notifications = $this->createMock(NotificationRepositoryInterface::class);
        $notifications->expects($this->once())->method('notifyModeratorsAboutReport')->with(9, 'Stara hala', 3);

        $this->service(null, $notifications, $reports)
            ->report(ModelFactory::spot(), ModelFactory::user(3), 'location', 'Zła pinezka', 49.2, 20.07, []);
    }

    private function service(
        ?SpotRepositoryInterface $spots = null,
        ?NotificationRepositoryInterface $notifications = null,
        ?ReportRepositoryInterface $reports = null,
        ?ImageStorageInterface $images = null,
    ): SpotService {
        return new SpotService(
            $spots ?? $this->createStub(SpotRepositoryInterface::class),
            $notifications ?? $this->createStub(NotificationRepositoryInterface::class),
            $reports ?? $this->createStub(ReportRepositoryInterface::class),
            $images ?? $this->createStub(ImageStorageInterface::class),
        );
    }
}
