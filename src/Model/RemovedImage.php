<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Wynik usunięcia zdjęcia z bazy (DELETE/UPDATE … RETURNING): ścieżka pliku do skasowania
 * z dysku i autor, który może dostać powiadomienie.
 */
final readonly class RemovedImage
{
    public function __construct(
        private int $spotId,
        private string $imagePath,
        private ?int $authorId,
    ) {
    }

    public function getSpotId(): int
    {
        return $this->spotId;
    }
    public function getImagePath(): string
    {
        return $this->imagePath;
    }
    public function getAuthorId(): ?int
    {
        return $this->authorId;
    }
}
