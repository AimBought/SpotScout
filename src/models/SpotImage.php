<?php

declare(strict_types=1);

namespace App\Model;

use JsonSerializable;

/**
 * Opublikowane zdjęcie w galerii spotu: zdjęcie główne (kolumna spots.image_path)
 * albo zatwierdzone zdjęcie z tabeli spot_images.
 */
final readonly class SpotImage implements JsonSerializable
{
    /** Klucz zdjęcia głównego w formularzach i zgłoszeniach. */
    public const COVER_KEY = 'cover';

    /** @param int|null $imageId Identyfikator z tabeli spot_images; null oznacza zdjęcie główne */
    public function __construct(
        private string $path,
        private ?string $authorName,
        private ?int $contributorUserId,
        private ?int $imageId = null,
    ) {
    }

    public function getPath(): string { return $this->path; }
    public function getAuthorName(): ?string { return $this->authorName; }
    public function getContributorUserId(): ?int { return $this->contributorUserId; }
    public function getImageId(): ?int { return $this->imageId; }
    public function isCover(): bool { return $this->imageId === null; }

    /** Klucz używany w formularzach usuwania i zgłoszeniach: 'cover' albo identyfikator zdjęcia. */
    public function getPhotoKey(): string
    {
        return $this->imageId === null ? self::COVER_KEY : (string) $this->imageId;
    }

    /**
     * Jawnie wybrane pola przekazywane do JavaScriptu galerii (json_encode).
     *
     * @return array{path: string, author_name: ?string, image_id: ?int, contributor_user_id: ?int, is_cover: bool}
     */
    public function jsonSerialize(): array
    {
        return [
            'path' => $this->path,
            'author_name' => $this->authorName,
            'image_id' => $this->imageId,
            'contributor_user_id' => $this->contributorUserId,
            'is_cover' => $this->isCover(),
        ];
    }
}
