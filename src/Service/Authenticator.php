<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UserRepositoryInterface;

/**
 * Sprawdzanie danych logowania i tworzenie hashy haseł.
 *
 * - Hasło sprawdza password_verify() na hashu z bazy. Tekst jawny hasła nie jest nigdzie
 *   porównywany ani zapisywany.
 * - Dla nieznanego konta wykonywana jest operacja o tym samym koszcie (password_hash()), więc
 *   czas odpowiedzi nie zdradza, czy konto o podanym e-mailu lub nazwie istnieje.
 * - Hash zapisany ze starszymi ustawieniami (np. niższym kosztem bcrypt po zmianie domyślnych
 *   ustawień PHP) jest po udanym logowaniu przeliczany i zapisywany ponownie.
 */
final class Authenticator
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /**
     * @param string $identifier adres e-mail albo nazwa użytkownika
     * @return int|null identyfikator użytkownika albo null, gdy dane są błędne
     */
    public function authenticate(string $identifier, #[\SensitiveParameter] string $password): ?int
    {
        $credentials = $this->users->findCredentialsByEmailOrName($identifier);
        if ($credentials === null) {
            // Ten sam koszt co password_verify() dla istniejącego konta; wynik jest celowo pomijany.
            $this->hashPassword($password);

            return null;
        }

        if (!$credentials->verifyPassword($password)) {
            return null;
        }

        if ($credentials->needsRehash()) {
            $this->users->updatePasswordHash($credentials->getUserId(), $this->hashPassword($password));
        }

        return $credentials->getUserId();
    }

    /** Hash hasła z bieżącymi ustawieniami domyślnymi (obecnie bcrypt z solą). */
    public function hashPassword(#[\SensitiveParameter] string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
