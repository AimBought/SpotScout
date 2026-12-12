<?php

declare(strict_types=1);

use App\Database;
use App\ErrorHandler;
use App\Model\CleanupResult;
use App\Model\MaintenanceStatus;
use App\Repository\LoginAttemptRepository;
use App\Repository\MaintenanceRepository;
use App\Service\CleanupService;
use App\Service\ImageFileValidator;
use App\Service\LocalImageStorage;

/**
 * Zadanie cykliczne: czyszczenie wygasłych danych. Usługa scheduler uruchamia je codziennie
 * (harmonogram CLEANUP_SCHEDULE), opis w README w sekcji "Zadanie cykliczne (CRON)".
 *
 * Użycie:
 *   php bin/cleanup.php             # czyszczenie; wynik w tabeli maintenance_runs i w logu
 *   php bin/cleanup.php --dry-run   # podgląd: lista danych do usunięcia, bez żadnych zmian
 *
 * Kod wyjścia: 0 (wykonane albo pominięte, bo poprzednie uruchomienie jeszcze trwa),
 * 1 (błąd albo plik, którego nie udało się usunąć), 2 (nieprawidłowe argumenty).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

// Ostrzeżenia PHP przerywają skrypt jak wyjątki; obsługuje je blok catch (Throwable) niżej.
ErrorHandler::convertErrorsToExceptions();

$arguments = array_slice($argv, 1);
$help = array_intersect($arguments, ['-h', '--help']) !== [];
if ($help || array_diff($arguments, ['--dry-run']) !== []) {
    $output = $help ? STDOUT : STDERR;
    fwrite($output, "Użycie: php bin/cleanup.php [--dry-run]\n");
    fwrite($output, "--dry-run  pokazuje dane do usunięcia, niczego nie usuwa i nie zapisuje historii\n");
    exit($help ? 0 : 2);
}
$dryRun = in_array('--dry-run', $arguments, true);

/** Wiersz logu z czasem UTC, np. "[2026-12-08T03:30:00+00:00] cleanup status=succeeded ...". */
$log = static function (string $message): void {
    fwrite(STDOUT, '[' . gmdate('Y-m-d\TH:i:sP') . '] ' . CleanupService::TASK . ' ' . $message . "\n");
};

/** Podsumowanie w formacie klucz=wartość, wygodnym do przeszukiwania logu. */
$summary = static function (CleanupResult $result): string {
    if ($result->status === MaintenanceStatus::Skipped) {
        return 'status=skipped reason=already_running';
    }
    $fields = [
        'run' => $result->runId ?? 'none',
        'status' => $result->dryRun ? 'dry_run' : $result->status->value,
        'login_attempts' => $result->loginAttempts,
        'orphan_files' => count($result->orphanFiles),
        'failed_files' => count($result->failedFiles),
        'old_runs' => $result->oldRuns,
    ];
    if ($result->error !== null) {
        $fields['error'] = json_encode($result->error, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    return implode(' ', array_map(static fn ($key, $value) => $key . '=' . $value, array_keys($fields), $fields));
};

try {
    $config = require dirname(__DIR__) . '/config.php';
    $database = (new Database(...$config['database']))->connect();
    $cleanup = new CleanupService(
        new MaintenanceRepository($database),
        new LoginAttemptRepository($database),
        new LocalImageStorage(dirname(__DIR__) . '/public', new ImageFileValidator()),
    );
    $result = $cleanup->run(time(), $dryRun);
} catch (Throwable $exception) {
    // Np. brak połączenia z bazą. Szczegóły trafiają do logu błędów, a uruchomienie, które zdążyło
    // zapisać status running, następne uruchomienie oznaczy jako przerwane (failed).
    error_log(ErrorHandler::describe($exception));
    $log('status=failed error=' . json_encode($exception->getMessage(), JSON_UNESCAPED_UNICODE));
    exit(1);
}

foreach ($result->orphanFiles as $path) {
    $log(($dryRun ? 'would_delete ' : 'deleted ') . $path);
}
foreach ($result->failedFiles as $path) {
    $log('delete_failed ' . $path);
}
$log($summary($result));

exit($result->status === MaintenanceStatus::Failed ? 1 : 0);
