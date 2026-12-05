<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\EmailAlreadyRegisteredException;
use App\Exception\UsernameTakenException;
use App\Model\User;
use App\Model\UserCredentials;

/** Dostęp do kont użytkowników. */
interface UserRepositoryInterface
{
    /** Dane logowania konta o podanym e-mailu albo nazwie (e-mail ma pierwszeństwo). */
    public function findCredentialsByEmailOrName(string $identifier): ?UserCredentials;

    public function findById(int $userId): ?User;

    /** @return array<int, User> */
    public function findAll(): array;

    /**
     * @throws EmailAlreadyRegisteredException Gdy konto z tym adresem e-mail już istnieje
     * @throws UsernameTakenException Gdy konto o tej nazwie (bez względu na wielkość liter) już istnieje
     */
    public function create(string $name, string $email, string $passwordHash): int;

    public function updateAvatar(int $userId, string $path): void;

    public function updateBio(int $userId, ?string $bio): void;

    /** Zapisuje nowy hash hasła (np. przeliczony po zmianie ustawień domyślnych PHP). */
    public function updatePasswordHash(int $userId, #[\SensitiveParameter] string $passwordHash): void;

    /** @throws \InvalidArgumentException Dla roli spoza: user, moderator, admin */
    public function updateRole(int $userId, string $role): void;

    /**
     * Nadaje rolę admin pierwszemu kontu (skrypt CLI).
     *
     * @throws \LogicException       Gdy administrator już istnieje
     * @throws \OutOfBoundsException Gdy nie ma konta z tym adresem e-mail
     */
    public function promoteFirstAdminByEmail(string $email): void;
}
