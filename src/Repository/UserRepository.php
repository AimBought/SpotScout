<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\EmailAlreadyRegisteredException;
use App\Exception\UsernameTakenException;
use App\Model\User;
use App\Model\UserCredentials;
use PDOException;

final class UserRepository extends Repository implements UserRepositoryInterface
{
    /** SQLSTATE PostgreSQL dla naruszenia ograniczenia UNIQUE. */
    private const UNIQUE_VIOLATION = '23505';

    /** Unikalny indeks nazwy użytkownika (migracja 19); pozostały indeks unikalny w users dotyczy e-maila. */
    private const USERNAME_UNIQUE_INDEX = 'users_name_lower_unique_idx';

    public function findCredentialsByEmailOrName(string $identifier): ?UserCredentials
    {
        $statement = $this->database->prepare(
            'SELECT id, password_hash FROM users '
            . 'WHERE LOWER(email) = LOWER(:email) OR LOWER(name) = LOWER(:name) '
            . 'ORDER BY CASE WHEN LOWER(email) = LOWER(:email_priority) THEN 0 ELSE 1 END '
            . 'LIMIT 1',
        );
        $statement->execute([
            'email' => $identifier,
            'name' => $identifier,
            'email_priority' => $identifier,
        ]);
        $row = $statement->fetch();

        return $row === false ? null : new UserCredentials((int) $row['id'], (string) $row['password_hash']);
    }

    public function findById(int $userId): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, name, email, avatar_path, role, bio FROM users WHERE id = :id',
        );
        $statement->execute(['id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : self::mapRowToUser($row);
    }

    public function promoteFirstAdminByEmail(string $email): void
    {
        $this->transaction(function () use ($email): void {
            $this->database->exec('LOCK TABLE users IN EXCLUSIVE MODE');
            $adminCount = (int) $this->database
                ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
                ->fetchColumn();

            if ($adminCount > 0) {
                throw new \LogicException('An administrator account already exists.');
            }

            $statement = $this->database->prepare(
                "UPDATE users SET role = 'admin' WHERE LOWER(email) = LOWER(:email) RETURNING id",
            );
            $statement->execute(['email' => $email]);

            if ($statement->fetchColumn() === false) {
                throw new \OutOfBoundsException('No account was found for this e-mail address.');
            }
        });
    }

    public function updateAvatar(int $userId, string $path): void
    {
        $statement = $this->database->prepare('UPDATE users SET avatar_path = :avatar_path WHERE id = :id');
        $statement->execute(['id' => $userId, 'avatar_path' => $path]);
    }

    public function updateBio(int $userId, ?string $bio): void
    {
        $statement = $this->database->prepare('UPDATE users SET bio = :bio WHERE id = :id');
        $statement->execute(['id' => $userId, 'bio' => $bio]);
    }

    public function updatePasswordHash(int $userId, #[\SensitiveParameter] string $passwordHash): void
    {
        $statement = $this->database->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $statement->execute(['id' => $userId, 'password_hash' => $passwordHash]);
    }

    public function isNameTaken(string $name): bool
    {
        $statement = $this->database->prepare('SELECT 1 FROM users WHERE LOWER(name) = LOWER(:name)');
        $statement->execute(['name' => $name]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @throws EmailAlreadyRegisteredException Gdy konto z tym adresem e-mail już istnieje
     * @throws UsernameTakenException Gdy konto o tej nazwie już istnieje
     */
    public function create(string $name, string $email, string $passwordHash): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO users (name, email, password_hash, role) '
            . 'VALUES (:name, :email, :password_hash, :role) RETURNING id',
        );
        try {
            $statement->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => User::ROLE_USER,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::UNIQUE_VIOLATION) {
                // Komunikat PostgreSQL zawiera nazwę naruszonego indeksu, po której rozpoznajemy pole.
                $detail = (string) ($exception->errorInfo[2] ?? $exception->getMessage());
                if (str_contains($detail, self::USERNAME_UNIQUE_INDEX)) {
                    throw new UsernameTakenException('Konto o tej nazwie już istnieje.', 0, $exception);
                }
                throw new EmailAlreadyRegisteredException('Konto z tym adresem e-mail już istnieje.', 0, $exception);
            }
            throw $exception;
        }

        return (int) $statement->fetchColumn();
    }

    /** @return array<int, User> */
    public function findAll(): array
    {
        $statement = $this->database->query('SELECT id, name, email, avatar_path, role, bio FROM users ORDER BY id');

        return array_map(static fn (array $row): User => self::mapRowToUser($row), $statement->fetchAll());
    }

    public function changeRoleAsAdmin(int $adminId, int $userId, string $role): bool
    {
        if (!User::isValidRole($role)) {
            throw new \InvalidArgumentException('Invalid user role.');
        }
        if ($adminId === $userId) {
            throw new \InvalidArgumentException('An administrator cannot change their own role.');
        }

        return $this->transaction(function () use ($adminId, $userId, $role): bool {
            // Blokada obu wierszy w stałej kolejności (ORDER BY id), więc dwie równoległe zmiany się nie zakleszczą.
            // Druga transakcja czeka na zakończenie pierwszej i widzi już jej wynik.
            $statement = $this->database->prepare(
                'SELECT id, role FROM users WHERE id IN (:admin_id, :user_id) ORDER BY id FOR UPDATE',
            );
            $statement->execute(['admin_id' => $adminId, 'user_id' => $userId]);
            $roles = array_column($statement->fetchAll(), 'role', 'id');

            if (($roles[$adminId] ?? null) !== User::ROLE_ADMIN || !isset($roles[$userId])) {
                return false;
            }

            $update = $this->database->prepare('UPDATE users SET role = :role WHERE id = :id');
            $update->execute(['id' => $userId, 'role' => $role]);

            return true;
        });
    }

    /** @param array<string, mixed> $row Kolumny id, name, email, avatar_path, role, bio */
    private static function mapRowToUser(array $row): User
    {
        return new User(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['email'],
            $row['avatar_path'] === null ? null : (string) $row['avatar_path'],
            (string) $row['role'],
            $row['bio'] === null ? null : (string) $row['bio'],
        );
    }
}
