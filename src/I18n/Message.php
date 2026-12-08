<?php

declare(strict_types=1);

namespace App\I18n;

/**
 * Komunikat do przetłumaczenia: klucz z katalogu i parametry. Kod, który nie zna języka odbiorcy
 * (np. błąd HTTP, wygaśnięcie sesji, powiadomienie zapisywane w bazie), przekazuje dalej Message,
 * a tekst powstaje dopiero przy wyświetleniu, w języku osoby, która go czyta.
 */
final class Message
{
    /** @param array<string, string|int> $params */
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
    ) {
    }
}
