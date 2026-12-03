<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Błąd HTTP (np. 400, 403, 404, 405) zgłaszany przez router albo kontroler.
 *
 * Front Controller przechwytuje go i zamienia na stronę błędu albo odpowiedź JSON.
 * Klasa celowo dziedziczy po \Exception, a nie po \RuntimeException, żeby bloki
 * `catch (RuntimeException)` w kontrolerach (np. przy uploadzie) jej nie przechwytywały.
 */
final class HttpException extends \Exception
{
    /** @param array<string, string> $headers Dodatkowe nagłówki odpowiedzi, np. Allow dla 405 */
    public function __construct(
        private readonly int $statusCode,
        string $message = '',
        private readonly array $headers = [],
    ) {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
