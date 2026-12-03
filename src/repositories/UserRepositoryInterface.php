<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\EmailAlreadyRegisteredException;
use App\Model\User;

/** Dostęp do kont użytkowników. */
interface UserRepositoryInterface
{
    /**
     * Dane logowania: konto o podanym e-mailu albo nazwie (e-mail ma pierwszeństwo).
     *
     * @return array{id: int|string, name: string, email: string, password_hash: string, avatar_path: ?string, role: string}|null
     */
    public function findByEmailOrName(string $identifier): ?array;

    public function findById(int $userId): ?User;

    /** @return array<int, User> */
    public function findAll(): array;

    /** @throws EmailAlreadyRegisteredException Gdy konto z tym adresem e-mail już istnieje */
    public function create(string $name, string $email, string $passwordHash): int;

    public function updateAvatar(int $userId, string $path): void;

    public function updateBio(int $userId, ?string $bio): void;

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
