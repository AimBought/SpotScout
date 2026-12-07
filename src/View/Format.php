<?php

declare(strict_types=1);

namespace App\View;

/** Formatowanie wartości do wyświetlenia w widokach. */
final class Format
{
    /**
     * Współrzędne jako tekst, np. "50.061430, 19.936580", albo null, gdy brakuje którejś z nich.
     * Kropka dziesiętna i stała liczba miejsc, tak jak w polach formularza i na mapie.
     */
    public static function coordinates(?float $latitude, ?float $longitude, int $decimals = 6): ?string
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        return number_format($latitude, $decimals, '.', '') . ', ' . number_format($longitude, $decimals, '.', '');
    }
}
