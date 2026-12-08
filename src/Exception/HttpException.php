<?php

declare(strict_types=1);

namespace App\Exception;

use App\I18n\Message;

/**
 * Błąd HTTP (np. 400, 403, 404, 405) zgłaszany przez router albo kontroler.
 *
 * Front Controller przechwytuje go i zamienia na stronę błędu albo odpowiedź JSON. Komunikat jest
 * kluczem tłumaczenia (Message), więc strona błędu powstaje w języku użytkownika.
 * Klasa celowo dziedziczy po \Exception, a nie po \RuntimeException, żeby bloki
 * `catch (RuntimeException)` w kontrolerach (np. przy uploadzie) jej nie przechwytywały.
 */
final class HttpException extends \Exception
{
    /** @param array<string, string> $headers Dodatkowe nagłówki odpowiedzi, np. Allow dla 405 */
    public function __construct(
        private readonly int $statusCode,
        private readonly ?Message $userMessage = null,
        private readonly array $headers = [],
    ) {
        parent::__construct($userMessage->key ?? '');
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** Komunikat dla użytkownika albo null, gdy strona błędu ma pokazać domyślny tekst dla kodu HTTP. */
    public function getUserMessage(): ?Message
    {
        return $this->userMessage;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
