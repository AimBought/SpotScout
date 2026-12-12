<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\CleanupResult;
use App\Model\MaintenanceStatus;
use App\Repository\LoginAttemptRepositoryInterface;
use App\Repository\MaintenanceRepositoryInterface;
use Throwable;

/**
 * Codzienne czyszczenie danych, których aplikacja już nie potrzebuje (bin/cleanup.php, usługa scheduler):
 *
 * - pliki zdjęć bez odwołania w bazie, starsze niż doba (np. po przerwanym zapisie spotu),
 * - nieudane próby logowania starsze niż doba (limit prób sprawdza tylko ostatnie minuty),
 * - historia uruchomień zadań starsza niż 90 dni.
 *
 * Ponowne uruchomienie jest bezpieczne: usuwa tylko to, co nadal spełnia warunki. Blokada w bazie
 * nie pozwala na dwa uruchomienia naraz, a błąd jednego pliku nie przerywa czyszczenia pozostałych.
 */
final class CleanupService
{
    public const TASK = 'cleanup';
    /**
     * Plik bez odwołania w bazie jest usuwany dopiero po dobie. Zdjęcie trafia na dysk przed zapisem
     * rekordu, więc ten zapas chroni pliki z żądań, które właśnie trwają.
     */
    public const ORPHAN_GRACE_SECONDS = 86400;
    public const RUN_RETENTION_DAYS = 90;

    public function __construct(
        private readonly MaintenanceRepositoryInterface $maintenance,
        private readonly LoginAttemptRepositoryInterface $loginAttempts,
        private readonly ImageStorageInterface $images,
    ) {
    }

    /**
     * @param int  $now    Bieżący czas (znacznik Unix), od którego liczony jest wiek plików
     * @param bool $dryRun Podgląd: liczy dane do usunięcia, niczego nie zmienia i nie zapisuje historii
     */
    public function run(int $now, bool $dryRun = false): CleanupResult
    {
        if ($dryRun) {
            return new CleanupResult(
                MaintenanceStatus::Succeeded,
                dryRun: true,
                loginAttempts: $this->loginAttempts->countExpired(),
                orphanFiles: $this->orphanFiles($now),
                oldRuns: $this->maintenance->countRunsOlderThan(self::RUN_RETENTION_DAYS),
            );
        }

        if (!$this->maintenance->tryLock(self::TASK)) {
            $skipped = new CleanupResult(MaintenanceStatus::Skipped);
            $this->maintenance->recordSkippedRun(self::TASK, $skipped->toArray());

            return $skipped;
        }

        try {
            $this->maintenance->markInterruptedRuns(self::TASK);
            $result = $this->cleanUp($now, $this->maintenance->startRun(self::TASK));
            $this->maintenance->finishRun((int) $result->runId, $result->status, $result->toArray());

            return $result;
        } finally {
            $this->maintenance->unlock(self::TASK);
        }
    }

    /**
     * Wykonuje kolejne kroki czyszczenia. Błąd (np. utrata połączenia z bazą) kończy kroki, ale wynik
     * zawiera to, co zostało zrobione wcześniej, i komunikat błędu.
     */
    private function cleanUp(int $now, int $runId): CleanupResult
    {
        $loginAttempts = $oldRuns = 0;
        $deleted = $failed = [];
        $error = null;
        try {
            $loginAttempts = $this->loginAttempts->deleteExpired();
            foreach ($this->orphanFiles($now) as $path) {
                if ($this->images->delete($path)) {
                    $deleted[] = $path;
                } else {
                    $failed[] = $path;
                }
            }
            $oldRuns = $this->maintenance->deleteRunsOlderThan(self::RUN_RETENTION_DAYS);
        } catch (Throwable $exception) {
            $error = $exception::class . ': ' . $exception->getMessage();
        }

        $status = $error === null && $failed === [] ? MaintenanceStatus::Succeeded : MaintenanceStatus::Failed;

        return new CleanupResult($status, false, $runId, $loginAttempts, $deleted, $failed, $oldRuns, $error);
    }

    /**
     * Pliki aplikacji starsze niż ORPHAN_GRACE_SECONDS, do których nie odwołuje się baza.
     *
     * @return list<string>
     */
    private function orphanFiles(int $now): array
    {
        // Najpierw lista plików, potem odwołania z bazy: plik zapisany w międzyczasie jest młodszy niż doba.
        $files = $this->images->storedFiles();
        $referenced = array_fill_keys($this->maintenance->referencedUploadPaths(), true);

        $orphans = [];
        foreach ($files as $file) {
            if ($now - $file->modifiedAt >= self::ORPHAN_GRACE_SECONDS && !isset($referenced[$file->publicPath])) {
                $orphans[] = $file->publicPath;
            }
        }

        return $orphans;
    }
}
