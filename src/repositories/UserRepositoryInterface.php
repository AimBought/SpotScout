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

    /** Czy istnieje konto o tej nazwie (bez względu na wielkość liter). Nazwy użytkowników są publiczne. */
    public function isNameTaken(string $name): bool;

    /**
     * @throws EmailAlreadyRegisteredException Gdy konto z tym adresem e-mail już istnieje
     * @throws UsernameTakenException Gdy konto o tej nazwie (bez względu na wielkość liter) już istnieje
     */
    public function create(string $name, string $email, string $passwordHash): int;

    public function updateAvatar(int $userId, string $path): void;

    public function updateBio(int $userId, ?string $bio): void;

    /** Zapisuje nowy hash hasła (np. przeliczony po zmianie ustawień domyślnych PHP). */
    public function updatePasswordHash(int $userId, #[\SensitiveParameter] string $passwordHash): void;

    /**
     * Zmienia rolę konta w imieniu administratora. W jednej transakcji blokuje wiersze obu kont
     * i ponownie sprawdza w bazie, czy wykonujący nadal jest administratorem. Administrator nie zmienia
     * własnej roli, więc w bazie zawsze zostaje co najmniej jeden administrator, także przy równoległych zmianach.
     *
     * @return bool false, gdy wykonujący nie jest już administratorem albo konto docelowe nie istnieje (nic nie zmieniono)
     * @throws \InvalidArgumentException Dla roli spoza User::ROLES albo próby zmiany własnej roli
     */
    public function changeRoleAsAdmin(int $adminId, int $userId, string $role): bool;

    /**
     * Nadaje rolę admin pierwszemu kontu (skrypt CLI).
     *
     * @throws \LogicException       Gdy administrator już istnieje
     * @throws \OutOfBoundsException Gdy nie ma konta z tym adresem e-mail
     */
    public function promoteFirstAdminByEmail(string $email): void;
}
