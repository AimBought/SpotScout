<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Dane nowego spotu przekazywane z warstwy aplikacji do repozytorium.
 * Klasa readonly: po utworzeniu żadnego pola nie można zmienić.
 */
final readonly class SpotInputDTO
{
    /** @param array<int, string> $categories Nazwy kategorii z enuma SpotCategory */
    public function __construct(
        public string $title,
        public string $status,
        public float $latitude,
        public float $longitude,
        public array $categories,
        public string $coverImagePath,
        public int $authorId,
        public ?string $description = null,
    ) {
    }
}
