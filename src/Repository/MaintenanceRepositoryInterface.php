<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MaintenanceStatus;

/** Zadania cykliczne: blokada uruchomienia, historia w tabeli maintenance_runs i ścieżki plików z bazy. */
interface MaintenanceRepositoryInterface
{
    /** Zakłada blokadę zadania na czas połączenia. False, gdy trzyma ją inne uruchomienie. */
    public function tryLock(string $task): bool;

    public function unlock(string $task): void;

    /** Zamyka jako failed wiersze running, które zostały po przerwanym uruchomieniu. Wymaga blokady zadania. */
    public function markInterruptedRuns(string $task): int;

    /** Zapisuje start uruchomienia ze statusem running i zwraca jego identyfikator. */
    public function startRun(string $task): int;

    /** @param array<string, mixed> $result Wynik zapisywany jako obiekt JSON */
    public function finishRun(int $runId, MaintenanceStatus $status, array $result): void;

    /** @param array<string, mixed> $result */
    public function recordSkippedRun(string $task, array $result): void;

    /**
     * Ścieżki plików, do których odwołuje się baza: zdjęcia spotów, zdjęcia galerii i awatary.
     *
     * @return list<string>
     */
    public function referencedUploadPaths(): array;

    /** Usuwa zakończone uruchomienia starsze niż $days dni i zwraca ich liczbę. */
    public function deleteRunsOlderThan(int $days): int;

    /** Liczba zakończonych uruchomień starszych niż $days dni (podgląd bez usuwania). */
    public function countRunsOlderThan(int $days): int;
}
