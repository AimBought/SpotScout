<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Model\MaintenanceStatus;
use App\Model\StoredFile;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Repository\MaintenanceRepositoryInterface;
use App\Service\CleanupService;
use App\Service\ImageStorageInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Zadanie czyszczenia na atrapach repozytoriów i magazynu zdjęć: co jest usuwane, a co zostaje,
 * zapis wyniku, podgląd bez zmian, pominięcie przy trwającym uruchomieniu i odporność na błędy.
 */
final class CleanupServiceTest extends TestCase
{
    private const NOW = 1_800_000_000;
    private const DAY = CleanupService::ORPHAN_GRACE_SECONDS;
    private const ORPHAN_SPOT = '/uploads/spots/spot_orphan.jpg';
    private const ORPHAN_AVATAR = '/uploads/avatars/avatar_orphan.png';
    private const REFERENCED = '/uploads/spots/spot_referenced.jpg';
    private const YOUNG = '/uploads/spots/spot_young.jpg';

    public function testOldFilesWithoutReferenceAreDeletedAndTheResultIsRecorded(): void
    {
        $images = $this->createMock(ImageStorageInterface::class);
        $images->method('storedFiles')->willReturn([
            new StoredFile(self::ORPHAN_AVATAR, self::NOW - self::DAY),
            new StoredFile(self::REFERENCED, self::NOW - 30 * self::DAY),
            new StoredFile(self::ORPHAN_SPOT, self::NOW - 3 * self::DAY),
            new StoredFile(self::YOUNG, self::NOW - self::DAY + 1),
        ]);
        $images->expects($this->exactly(2))->method('delete')
            ->with($this->callback(
                static fn (?string $path): bool => in_array($path, [self::ORPHAN_AVATAR, self::ORPHAN_SPOT], true),
            ))
            ->willReturn(true);
        $maintenance = $this->lockedMaintenance(runId: 7);
        $maintenance->method('referencedUploadPaths')->willReturn([self::REFERENCED, '/images/demo/tatry.jpg']);
        $maintenance->expects($this->once())->method('deleteRunsOlderThan')->with(90)->willReturn(2);
        $maintenance->expects($this->once())->method('finishRun')->with(7, MaintenanceStatus::Succeeded, [
            'login_attempts_deleted' => 3,
            'orphan_files_deleted' => 2,
            'deleted_files' => [self::ORPHAN_AVATAR, self::ORPHAN_SPOT],
            'failed_files' => [],
            'old_runs_deleted' => 2,
        ]);
        $loginAttempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $loginAttempts->expects($this->once())->method('deleteExpired')->willReturn(3);

        $result = (new CleanupService($maintenance, $loginAttempts, $images))->run(self::NOW);

        self::assertSame(MaintenanceStatus::Succeeded, $result->status);
        self::assertSame(7, $result->runId);
        self::assertSame([self::ORPHAN_AVATAR, self::ORPHAN_SPOT], $result->orphanFiles);
    }

    public function testInterruptedRunsAreClosedUnderTheLockAndTheLockIsReleasedLast(): void
    {
        $calls = [];
        $maintenance = $this->createMock(MaintenanceRepositoryInterface::class);
        $steps = [
            'tryLock' => true,
            'markInterruptedRuns' => 1,
            'startRun' => 5,
            'finishRun' => null,
            'unlock' => null,
        ];
        foreach ($steps as $method => $value) {
            $maintenance->expects($this->once())->method($method)
                ->willReturnCallback(static function () use (&$calls, $method, $value): mixed {
                    $calls[] = $method;

                    return $value;
                });
        }

        $this->service($maintenance)->run(self::NOW);

        self::assertSame(array_keys($steps), $calls);
    }

    public function testDryRunListsWhatWouldBeDeletedWithoutChangingAnything(): void
    {
        $images = $this->createMock(ImageStorageInterface::class);
        $images->method('storedFiles')->willReturn([
            new StoredFile(self::ORPHAN_SPOT, self::NOW - 2 * self::DAY),
            new StoredFile(self::YOUNG, self::NOW),
        ]);
        $images->expects($this->never())->method('delete');
        $maintenance = $this->createMock(MaintenanceRepositoryInterface::class);
        $maintenance->method('countRunsOlderThan')->willReturn(1);
        foreach (['tryLock', 'startRun', 'finishRun', 'recordSkippedRun', 'deleteRunsOlderThan'] as $method) {
            $maintenance->expects($this->never())->method($method);
        }
        $loginAttempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $loginAttempts->method('countExpired')->willReturn(4);
        $loginAttempts->expects($this->never())->method('deleteExpired');

        $result = (new CleanupService($maintenance, $loginAttempts, $images))->run(self::NOW, dryRun: true);

        self::assertTrue($result->dryRun);
        self::assertNull($result->runId);
        self::assertSame([self::ORPHAN_SPOT], $result->orphanFiles);
        self::assertSame(4, $result->loginAttempts);
        self::assertSame(1, $result->oldRuns);
    }

    public function testRunIsSkippedWhileAnotherRunHoldsTheLock(): void
    {
        $maintenance = $this->createMock(MaintenanceRepositoryInterface::class);
        $maintenance->method('tryLock')->willReturn(false);
        $maintenance->expects($this->once())->method('recordSkippedRun')
            ->with('cleanup', ['reason' => 'already_running']);
        $maintenance->expects($this->never())->method('startRun');
        $maintenance->expects($this->never())->method('unlock');
        $loginAttempts = $this->createMock(LoginAttemptRepositoryInterface::class);
        $loginAttempts->expects($this->never())->method('deleteExpired');
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->never())->method('delete');

        $result = (new CleanupService($maintenance, $loginAttempts, $images))->run(self::NOW);

        self::assertSame(MaintenanceStatus::Skipped, $result->status);
    }

    public function testFileThatCannotBeDeletedIsReportedAndTheRunContinues(): void
    {
        $images = $this->createMock(ImageStorageInterface::class);
        $images->method('storedFiles')->willReturn([
            new StoredFile(self::ORPHAN_SPOT, self::NOW - 2 * self::DAY),
            new StoredFile(self::ORPHAN_AVATAR, self::NOW - 2 * self::DAY),
        ]);
        $images->expects($this->exactly(2))->method('delete')
            ->willReturnCallback(static fn (?string $path): bool => $path !== self::ORPHAN_SPOT);
        $maintenance = $this->lockedMaintenance(runId: 3);
        $maintenance->expects($this->once())->method('deleteRunsOlderThan')->willReturn(0);
        $maintenance->expects($this->once())->method('finishRun')->with(
            3,
            MaintenanceStatus::Failed,
            $this->callback(static fn (array $result): bool => $result['failed_files'] === [self::ORPHAN_SPOT]
                && $result['deleted_files'] === [self::ORPHAN_AVATAR]),
        );

        $result = $this->service($maintenance, $images)->run(self::NOW);

        self::assertSame(MaintenanceStatus::Failed, $result->status);
        self::assertSame([self::ORPHAN_AVATAR], $result->orphanFiles);
        self::assertSame([self::ORPHAN_SPOT], $result->failedFiles);
    }

    public function testDatabaseErrorIsRecordedAsFailedAndTheLockIsReleased(): void
    {
        $loginAttempts = $this->createStub(LoginAttemptRepositoryInterface::class);
        $loginAttempts->method('deleteExpired')->willThrowException(new \PDOException('server closed the connection'));
        $images = $this->createMock(ImageStorageInterface::class);
        $images->expects($this->never())->method('delete');
        $maintenance = $this->lockedMaintenance(runId: 9);
        $maintenance->expects($this->once())->method('finishRun')->with(
            9,
            MaintenanceStatus::Failed,
            $this->callback(static fn (array $result): bool => str_contains($result['error'], 'server closed')),
        );

        $result = (new CleanupService($maintenance, $loginAttempts, $images))->run(self::NOW);

        self::assertSame(MaintenanceStatus::Failed, $result->status);
        self::assertStringStartsWith('PDOException: ', (string) $result->error);
    }

    public function testLockIsReleasedEvenWhenTheResultCannotBeSaved(): void
    {
        $maintenance = $this->lockedMaintenance();
        $maintenance->method('finishRun')->willThrowException(new \PDOException('connection lost'));

        $this->expectException(\PDOException::class);

        $this->service($maintenance)->run(self::NOW);
    }

    /** Atrapa repozytorium, w której blokada jest wolna. Sprawdza start uruchomienia i zwolnienie blokady. */
    private function lockedMaintenance(int $runId = 1): MaintenanceRepositoryInterface&MockObject
    {
        $maintenance = $this->createMock(MaintenanceRepositoryInterface::class);
        $maintenance->expects($this->once())->method('tryLock')->with('cleanup')->willReturn(true);
        $maintenance->expects($this->once())->method('startRun')->with('cleanup')->willReturn($runId);
        $maintenance->expects($this->once())->method('unlock')->with('cleanup');

        return $maintenance;
    }

    private function service(
        MaintenanceRepositoryInterface $maintenance,
        ?ImageStorageInterface $images = null,
    ): CleanupService {
        return new CleanupService(
            $maintenance,
            $this->createStub(LoginAttemptRepositoryInterface::class),
            $images ?? $this->createStub(ImageStorageInterface::class),
        );
    }
}
