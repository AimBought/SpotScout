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

    /** Komunikat, gdy wybór kategorii nie spełnia isValidSelection() (formularz spotu i rozpatrzenie zgłoszenia). */
    public const SELECTION_ERROR = 'Wybierz co najmniej jedną prawidłową kategorię.';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Czy wybrano co najmniej jedną kategorię i wszystkie są z tej listy.
     *
     * @param array<int, string> $names
     */
    public static function isValidSelection(array $names): bool
    {
        return $names !== [] && array_diff($names, self::values()) === [];
    }

    /** Zwraca kategorię dla jej zapisu w adresie URL, np. 'nature' → Nature, albo null dla nieznanej. */
    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $category) {
            if ($category->slug() === $slug) {
                return $category;
            }
        }

        return null;
    }

    /** Zapis kategorii w adresie URL, np. /explore/category/nature. */
    public function slug(): string
    {
        return strtolower($this->value);
    }
}
