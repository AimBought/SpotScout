<?php

declare(strict_types=1);

namespace App\Model;

/** Konto użytkownika (bez hasła). Obiekt jest niemutowalny. */
final class User
{
    public const ROLE_USER = 'user';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_ADMIN = 'admin';

    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $email,
        private readonly ?string $avatarPath = null,
        private readonly string $role = self::ROLE_USER,
        private readonly ?string $bio = null,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getEmail(): string { return $this->email; }
    public function getAvatarPath(): ?string { return $this->avatarPath; }
    public function getRole(): string { return $this->role; }
    public function getBio(): ?string { return $this->bio; }

    /** @param string ...$roles Np. User::ROLE_ADMIN, User::ROLE_MODERATOR */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Moderator albo administrator, czyli konto z dostępem do moderacji treści. */
    public function isStaff(): bool
    {
        return $this->hasRole(self::ROLE_MODERATOR, self::ROLE_ADMIN);
    }
}
