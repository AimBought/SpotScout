<?php

declare(strict_types=1);

namespace App;

use App\Exception\HttpException;

/** Sprawdza dane wejściowe żądania, zanim trafią do routera i kontrolerów. */
final class RequestGuard
{
    /**
     * Każdy tekst z adresu i formularza musi być poprawnym UTF-8. Bez tego baza odrzuciłaby
     * zapis (błąd 500), a funkcje mb_* liczyłyby znaki niepoprawnie.
     *
     * @param array<array-key, mixed> ...$inputs Np. $_GET i $_POST
     *
     * @throws HttpException 400, gdy któraś nazwa pola albo wartość nie jest poprawnym UTF-8
     */
    public static function assertValidUtf8(array ...$inputs): void
    {
        foreach ($inputs as $input) {
            if (!self::isValidUtf8($input)) {
                throw new HttpException(400, 'Żądanie zawiera znaki w nieprawidłowym kodowaniu. Wymagane jest UTF-8.');
            }
        }
    }

    /** @param array<array-key, mixed> $values */
    private static function isValidUtf8(array $values): bool
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && !mb_check_encoding($key, 'UTF-8')) {
                return false;
            }
            $isValid = is_array($value)
                ? self::isValidUtf8($value)
                : !is_string($value) || mb_check_encoding($value, 'UTF-8');
            if (!$isValid) {
                return false;
            }
        }

        return true;
    }
}
