<?php

declare(strict_types=1);

namespace App\Model;

/** Konto użytkownika (bez hasła). Obiekt jest niemutowalny. */
final class User
{
    public const ROLE_USER = 'user';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_ADMIN = 'admin';

    /** Awatar konta, które nie wgrało własnego zdjęcia. */
    public const DEFAULT_AVATAR = '/images/default-avatar.svg';

    /**
     * Jedyna lista ról w backendzie: kod zapisany w kolumnie users.role (baza pilnuje go ograniczeniem CHECK)
     * i klucz tłumaczenia nazwy pokazywanej w interfejsie. Kolejność odpowiada rosnącym uprawnieniom.
     */
    public const ROLES = [
        self::ROLE_USER => 'role.user',
        self::ROLE_MODERATOR => 'role.moderator',
        self::ROLE_ADMIN => 'role.admin',
    ];

    /** @throws \InvalidArgumentException Dla roli spoza User::ROLES */
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $email,
        private readonly ?string $avatarPath = null,
        private readonly string $role = self::ROLE_USER,
        private readonly ?string $bio = null,
    ) {
        if (!self::isValidRole($role)) {
            throw new \InvalidArgumentException('Unknown user role: ' . $role);
        }
    }

    public static function isValidRole(string $role): bool
    {
        return array_key_exists($role, self::ROLES);
    }

    public function getId(): int
    {
        return $this->id;
    }
    public function getName(): string
    {
        return $this->name;
    }
    public function getEmail(): string
    {
        return $this->email;
    }
    public function getRole(): string
    {
        return $this->role;
    }
    public function getBio(): ?string
    {
        return $this->bio;
    }
    public function getAvatarUrl(): string
    {
        return $this->avatarPath ?? self::DEFAULT_AVATAR;
    }
    /** Czy użytkownik dodał opis (sam biały znak się nie liczy). */
    public function hasBio(): bool
    {
        return $this->bio !== null && trim($this->bio) !== '';
    }

    /** Nazwa roli w interfejsie, np. „Administrator”. */
    /** Klucz tłumaczenia nazwy roli, np. role.moderator. */
    public function getRoleLabelKey(): string
    {
        return self::ROLES[$this->role];
    }

    /** @param string ...$roles Np. User::ROLE_ADMIN, User::ROLE_MODERATOR */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isModerator(): bool
    {
        return $this->role === self::ROLE_MODERATOR;
    }

    /** Moderator albo administrator, czyli konto z dostępem do moderacji treści. */
    public function isStaff(): bool
    {
        return $this->hasRole(self::ROLE_MODERATOR, self::ROLE_ADMIN);
    }
}
