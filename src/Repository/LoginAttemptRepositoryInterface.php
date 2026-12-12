<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LoginFailureCount;

/** Nieudane próby logowania (tabela login_attempts) dla limitu prób. */
interface LoginAttemptRepositoryInterface
{
    /** Liczba nieudanych prób z ostatnich $windowSeconds sekund dla pary identyfikator i IP. */
    public function countRecentForAccount(string $identifier, string $ipAddress, int $windowSeconds): LoginFailureCount;

    /** Liczba nieudanych prób z ostatnich $windowSeconds sekund z danego adresu IP (wszystkie identyfikatory). */
    public function countRecentForIp(string $ipAddress, int $windowSeconds): LoginFailureCount;

    /** Zapisuje nieudaną próbę. Wiersze starsze niż doba usuwa zadanie cykliczne (deleteExpired). */
    public function recordFailure(string $identifier, string $ipAddress): void;

    /** Usuwa nieudane próby pary identyfikator i IP (po udanym logowaniu). */
    public function clearForAccount(string $identifier, string $ipAddress): void;

    /** Usuwa próby starsze niż doba (zadanie cykliczne) i zwraca ich liczbę. */
    public function deleteExpired(): int;

    /** Liczba prób starszych niż doba (podgląd bez usuwania). */
    public function countExpired(): int;
}
