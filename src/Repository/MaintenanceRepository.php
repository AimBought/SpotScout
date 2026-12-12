<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\MaintenanceStatus;
use PDO;

final class MaintenanceRepository extends Repository implements MaintenanceRepositoryInterface
{
    /**
     * Klucz blokady doradczej PostgreSQL wyliczony z nazwy zadania. Blokada należy do połączenia,
     * więc baza zwalnia ją sama, gdy proces zadania zakończy się w dowolny sposób.
     */
    private const LOCK_KEY = "hashtextextended('spotscout.' || :task, 0)";

    /** Zakończone uruchomienia starsze niż :days dni. Trwające (running) zostają. */
    private const OLD_RUNS = "FROM maintenance_runs WHERE status <> 'running' "
        . 'AND started_at < CURRENT_TIMESTAMP - make_interval(days => :days)';

    public function tryLock(string $task): bool
    {
        $statement = $this->database->prepare('SELECT pg_try_advisory_lock(' . self::LOCK_KEY . ')::int');
        $statement->execute(['task' => $task]);

        return (int) $statement->fetchColumn() === 1;
    }

    public function unlock(string $task): void
    {
        $statement = $this->database->prepare('SELECT pg_advisory_unlock(' . self::LOCK_KEY . ')');
        $statement->execute(['task' => $task]);
    }

    public function markInterruptedRuns(string $task): int
    {
        $statement = $this->database->prepare(
            "UPDATE maintenance_runs SET status = 'failed', finished_at = CURRENT_TIMESTAMP, "
            . "result = result || jsonb_build_object('error', 'interrupted') "
            . "WHERE task = :task AND status = 'running'",
        );
        $statement->execute(['task' => $task]);

        return $statement->rowCount();
    }

    public function startRun(string $task): int
    {
        $statement = $this->database->prepare('INSERT INTO maintenance_runs (task) VALUES (:task) RETURNING id');
        $statement->execute(['task' => $task]);

        return (int) $statement->fetchColumn();
    }

    public function finishRun(int $runId, MaintenanceStatus $status, array $result): void
    {
        $statement = $this->database->prepare(
            'UPDATE maintenance_runs SET status = :status, finished_at = CURRENT_TIMESTAMP, '
            . 'result = CAST(:result AS jsonb) WHERE id = :id',
        );
        $statement->execute(['status' => $status->value, 'result' => self::encode($result), 'id' => $runId]);
    }

    public function recordSkippedRun(string $task, array $result): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO maintenance_runs (task, status, finished_at, result) '
            . 'VALUES (:task, :status, CURRENT_TIMESTAMP, CAST(:result AS jsonb))',
        );
        $statement->execute([
            'task' => $task,
            'status' => MaintenanceStatus::Skipped->value,
            'result' => self::encode($result),
        ]);
    }

    public function referencedUploadPaths(): array
    {
        $statement = $this->database->query(
            'SELECT image_path FROM spots WHERE image_path IS NOT NULL '
            . 'UNION SELECT image_path FROM spot_images '
            . 'UNION SELECT avatar_path FROM users WHERE avatar_path IS NOT NULL',
        );

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function deleteRunsOlderThan(int $days): int
    {
        $statement = $this->database->prepare('DELETE ' . self::OLD_RUNS);
        $statement->execute(['days' => $days]);

        return $statement->rowCount();
    }

    public function countRunsOlderThan(int $days): int
    {
        $statement = $this->database->prepare('SELECT COUNT(*) ' . self::OLD_RUNS);
        $statement->execute(['days' => $days]);

        return (int) $statement->fetchColumn();
    }

    /** @param array<string, mixed> $result */
    private static function encode(array $result): string
    {
        return json_encode((object) $result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
