<?php

declare(strict_types=1);

namespace App\Exception;

use App\I18n\Message;

/**
 * Błąd, którego komunikat kontroler pokazuje użytkownikowi (np. nieprawidłowy plik zdjęcia albo limit zdjęć).
 * Komunikat jest kluczem tłumaczenia z parametrami, więc tekst powstaje w języku użytkownika.
 * Inne wyjątki (np. PDOException z bazy) nie dziedziczą po tej klasie, więc ich treść nie trafia do widoku.
 */
final class UserFacingException extends \RuntimeException
{
    public function __construct(
        public readonly Message $userMessage,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($userMessage->key, 0, $previous);
    }
}
