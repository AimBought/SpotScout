<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Dozwolone kategorie spotów. Jedyne źródło tej listy dla walidacji w kontrolerach
 * i formularzy w widokach.
 */
enum SpotCategory: string
{
    case Architecture = 'Architecture';
    case Industrial = 'Industrial';
    case Urban = 'Urban';
    case Nature = 'Nature';
    case Drone = 'Drone';
    case Night = 'Night';
    case Abandoned = 'Abandoned';
    case Ruins = 'Ruins';
    case Underground = 'Underground';
    case Water = 'Water';
    case Forest = 'Forest';
    case Mountains = 'Mountains';
    case Interior = 'Interior';
    case Street = 'Street';
    case Rural = 'Rural';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
