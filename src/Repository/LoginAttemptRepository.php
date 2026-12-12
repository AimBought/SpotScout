<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LoginFailureCount;

final class LoginAttemptRepository extends Repository implements LoginAttemptRepositoryInterface
{
    /** Dłużej niż doba wiersze nie są potrzebne: okno limitu trwa kilkanaście minut. */
    private const RETENTION = '1 day';

    /** Wiersze starsze niż RETENTION. Usuwa je zadanie cykliczne (bin/cleanup.php), a nie żądanie logowania. */
    private const EXPIRED = 'FROM login_attempts '
        . "WHERE attempted_at < CURRENT_TIMESTAMP - INTERVAL '" . self::RETENTION . "'";

    /** Liczba nieudanych prób z okna limitu i wiek najstarszej z nich. Metody dopisują stały warunek konta lub IP. */
    private const RECENT_FAILURES = 'SELECT COUNT(*) AS failures, '
        . 'EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - MIN(attempted_at)))::int AS oldest_age '
        . 'FROM login_attempts WHERE attempted_at > CURRENT_TIMESTAMP - make_interval(secs => :window)';

    public function countRecentForAccount(string $identifier, string $ipAddress, int $windowSeconds): LoginFailureCount
    {
        return $this->countRecent(
            self::RECENT_FAILURES . ' AND identifier = :identifier AND ip_address = CAST(:ip AS inet)',
            ['identifier' => $identifier, 'ip' => $ipAddress, 'window' => $windowSeconds],
        );
    }

    public function countRecentForIp(string $ipAddress, int $windowSeconds): LoginFailureCount
    {
        return $this->countRecent(
            self::RECENT_FAILURES . ' AND ip_address = CAST(:ip AS inet)',
            ['ip' => $ipAddress, 'window' => $windowSeconds],
        );
    }

    public function recordFailure(string $identifier, string $ipAddress): void
    {
        $insert = $this->database->prepare(
            'INSERT INTO login_attempts (identifier, ip_address) VALUES (:identifier, CAST(:ip AS inet))',
        );
        $insert->execute(['identifier' => $identifier, 'ip' => $ipAddress]);
    }

    public function clearForAccount(string $identifier, string $ipAddress): void
    {
        $statement = $this->database->prepare(
            'DELETE FROM login_attempts WHERE identifier = :identifier AND ip_address = CAST(:ip AS inet)',
        );
        $statement->execute(['identifier' => $identifier, 'ip' => $ipAddress]);
    }

    public function deleteExpired(): int
    {
        return (int) $this->database->exec('DELETE ' . self::EXPIRED);
    }

    public function countExpired(): int
    {
        return (int) $this->database->query('SELECT COUNT(*) ' . self::EXPIRED)->fetchColumn();
    }

    /**
     * Wykonuje zapytanie RECENT_FAILURES z warunkiem konta albo IP i zwraca wynik jako model.
     *
     * @param string $query Stała treść zapytania (bez danych); wartości tylko w $parameters
     * @param array<string, int|string> $parameters
     */
    private function countRecent(string $query, array $parameters): LoginFailureCount
    {
        $statement = $this->database->prepare($query);
        $statement->execute($parameters);
        $row = $statement->fetch();

        return new LoginFailureCount(
            $row === false ? 0 : (int) $row['failures'],
            $row === false || $row['oldest_age'] === null ? null : (int) $row['oldest_age'],
        );
    }
}
