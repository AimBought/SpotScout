<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Dane potrzebne wyłącznie do sprawdzenia hasła przy logowaniu.
 *
 * Hash hasła jest celowo oddzielony od modelu User, który trafia do widoków,
 * więc nie da się go przypadkiem wyświetlić ani zapisać w sesji.
 */
final readonly class UserCredentials
{
    public function __construct(
        private int $userId,
        #[\SensitiveParameter] private string $passwordHash,
    ) {
    }

    public function getUserId(): int { return $this->userId; }

    public function verifyPassword(#[\SensitiveParameter] string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }
}
