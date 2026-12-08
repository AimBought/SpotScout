<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\LoginFailureCount;
use App\Repository\LoginAttemptRepositoryInterface;

/**
 * Limit nieudanych prób logowania (ochrona przed zgadywaniem haseł) i dziennik tych prób.
 *
 * - Po $maxFailuresPerAccount nieudanych próbach dla pary identyfikator i adres IP albo po
 *   $maxFailuresPerIp próbach z jednego adresu IP (zgadywanie haseł do wielu kont) logowanie jest
 *   blokowane do końca okna czasowego. Zablokowana próba nie sprawdza hasła i nie przedłuża blokady.
 * - Limit liczony jest po wpisanym identyfikatorze, więc działa tak samo dla nieistniejących kont
 *   i nie zdradza, czy konto istnieje. Para z adresem IP sprawia, że atakujący z innego adresu
 *   nie zablokuje logowania właścicielowi konta.
 * - Udane logowanie usuwa nieudane próby tej pary.
 * - Każda nieudana i zablokowana próba trafia do logu PHP (identyfikator i IP, nigdy hasło).
 */
final class LoginThrottle
{
    public function __construct(
        private readonly LoginAttemptRepositoryInterface $attempts,
        private readonly int $maxFailuresPerAccount,
        private readonly int $maxFailuresPerIp,
        private readonly int $windowSeconds,
    ) {
    }

    /** @return int|null liczba sekund do odblokowania albo null, gdy logowanie jest dozwolone */
    public function secondsUntilAllowed(string $identifier, string $ipAddress): ?int
    {
        $waits = array_filter([
            $this->waitFor(
                $this->attempts->countRecentForAccount(self::normalize($identifier), $ipAddress, $this->windowSeconds),
                $this->maxFailuresPerAccount,
            ),
            $this->waitFor(
                $this->attempts->countRecentForIp($ipAddress, $this->windowSeconds),
                $this->maxFailuresPerIp,
            ),
        ], static fn (?int $wait): bool => $wait !== null);

        if ($waits === []) {
            return null;
        }
        $seconds = max($waits);
        error_log(sprintf(
            '[SpotScout] Logowanie zablokowane (limit prób): identyfikator=%s, IP=%s, odblokowanie za %d s',
            self::forLog($identifier),
            $ipAddress,
            $seconds,
        ));

        return $seconds;
    }

    public function recordFailure(string $identifier, string $ipAddress): void
    {
        $this->attempts->recordFailure(self::normalize($identifier), $ipAddress);
        error_log(sprintf(
            '[SpotScout] Nieudane logowanie: identyfikator=%s, IP=%s',
            self::forLog($identifier),
            $ipAddress,
        ));
    }

    public function recordSuccess(string $identifier, string $ipAddress): void
    {
        $this->attempts->clearForAccount(self::normalize($identifier), $ipAddress);
    }

    /** Sekundy do wygaśnięcia najstarszej próby w oknie albo null, gdy limit nie jest przekroczony. */
    private function waitFor(LoginFailureCount $failures, int $limit): ?int
    {
        if ($failures->count < $limit || $failures->oldestAgeSeconds === null) {
            return null;
        }

        return max(1, $this->windowSeconds - $failures->oldestAgeSeconds);
    }

    /** Ten sam identyfikator bez względu na wielkość liter i spacje na brzegach (jak przy logowaniu). */
    private static function normalize(string $identifier): string
    {
        return mb_substr(mb_strtolower(trim($identifier)), 0, 255);
    }

    /** Identyfikator w cudzysłowie, z zakodowanymi znakami sterującymi: wpis nie podrobi nowej linii logu. */
    private static function forLog(string $identifier): string
    {
        return json_encode(
            self::normalize($identifier),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
        ) ?: '""';
    }
}
