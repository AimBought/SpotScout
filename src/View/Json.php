<?php

declare(strict_types=1);

namespace App\View;

/**
 * JSON, który można bezpiecznie wstawić do HTML: w bloku <script type="application/json">,
 * w atrybucie data-* albo w odpowiedzi API.
 *
 * Znaki <, >, &, ' i " są zapisane jako sekwencje < itd., więc tekst użytkownika
 * (np. tytuł spotu "</script>") nie zamknie znacznika ani atrybutu. W atrybucie wartość
 * i tak przechodzi przez htmlspecialchars, jak każda zmienna w widoku.
 */
final class Json
{
    public const HTML_SAFE_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;

    public static function encode(mixed $data): string
    {
        return json_encode($data, self::HTML_SAFE_FLAGS);
    }
}
