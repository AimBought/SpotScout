<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LoginFailureCount;
use PDO;

final class LoginAttemptRepository implements LoginAttemptRepositoryInterface
{
    /** Dłużej niż doba wiersze nie są potrzebne: okno limitu trwa kilkanaście minut. */
    private const RETENTION = '1 day';

    public function __construct(private PDO $database)
    {
    }

    public function countRecentForAccount(string $identifier, string $ipAddress, int $windowSeconds): LoginFailureCount
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(*) AS failures, EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - MIN(attempted_at)))::int AS oldest_age '
            . 'FROM login_attempts WHERE identifier = :identifier AND ip_address = CAST(:ip AS inet) '
            . 'AND attempted_at > CURRENT_TIMESTAMP - make_interval(secs => :window)'
        );
        $statement->execute(['identifier' => $identifier, 'ip' => $ipAddress, 'window' => $windowSeconds]);

        return $this->mapRow($statement->fetch());
    }

    public function countRecentForIp(string $ipAddress, int $windowSeconds): LoginFailureCount
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(*) AS failures, EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - MIN(attempted_at)))::int AS oldest_age '
            . 'FROM login_attempts WHERE ip_address = CAST(:ip AS inet) '
            . 'AND attempted_at > CURRENT_TIMESTAMP - make_interval(secs => :window)'
        );
        $statement->execute(['ip' => $ipAddress, 'window' => $windowSeconds]);

        return $this->mapRow($statement->fetch());
    }

    public function recordFailure(string $identifier, string $ipAddress): void
    {
        $insert = $this->database->prepare('INSERT INTO login_attempts (identifier, ip_address) VALUES (:identifier, CAST(:ip AS inet))');
        $insert->execute(['identifier' => $identifier, 'ip' => $ipAddress]);
        $this->database->exec("DELETE FROM login_attempts WHERE attempted_at < CURRENT_TIMESTAMP - INTERVAL '" . self::RETENTION . "'");
    }

    public function clearForAccount(string $identifier, string $ipAddress): void
    {
        $statement = $this->database->prepare('DELETE FROM login_attempts WHERE identifier = :identifier AND ip_address = CAST(:ip AS inet)');
        $statement->execute(['identifier' => $identifier, 'ip' => $ipAddress]);
    }

    /** @param array<string, mixed>|false $row */
    private function mapRow(array|false $row): LoginFailureCount
    {
        if ($row === false) {
            return new LoginFailureCount(0, null);
        }

        return new LoginFailureCount(
            (int) $row['failures'],
            $row['oldest_age'] === null ? null : (int) $row['oldest_age'],
        );
    }
}
