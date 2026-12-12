<?php

declare(strict_types=1);

namespace App\Model;

/** Wynik zadania czyszczenia (bin/cleanup.php). W podglądzie (--dry-run) liczby oznaczają dane do usunięcia. */
final readonly class CleanupResult
{
    /**
     * @param list<string> $orphanFiles Ścieżki usuniętych plików bez odwołania w bazie (w podglądzie: do usunięcia)
     * @param list<string> $failedFiles Ścieżki plików, których nie udało się usunąć
     */
    public function __construct(
        public MaintenanceStatus $status,
        public bool $dryRun = false,
        public ?int $runId = null,
        public int $loginAttempts = 0,
        public array $orphanFiles = [],
        public array $failedFiles = [],
        public int $oldRuns = 0,
        public ?string $error = null,
    ) {
    }

    /**
     * Wynik zapisywany w kolumnie maintenance_runs.result.
     *
     * @return array<string, int|string|list<string>>
     */
    public function toArray(): array
    {
        if ($this->status === MaintenanceStatus::Skipped) {
            return ['reason' => 'already_running'];
        }

        $result = [
            'login_attempts_deleted' => $this->loginAttempts,
            'orphan_files_deleted' => count($this->orphanFiles),
            'deleted_files' => $this->orphanFiles,
            'failed_files' => $this->failedFiles,
            'old_runs_deleted' => $this->oldRuns,
        ];
        if ($this->error !== null) {
            $result['error'] = $this->error;
        }

        return $result;
    }
}
