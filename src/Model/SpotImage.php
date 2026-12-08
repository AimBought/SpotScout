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

    /** Ile własnych zdjęć (zdjęcie główne autora i dodane do galerii) może mieć jeden użytkownik przy jednym spocie. */
    public const MAX_OWN_IMAGES_PER_SPOT = 5;

    /** Czy tekst jest kluczem zdjęcia: 'cover' albo dodatni identyfikator zdjęcia z galerii (bez zer na początku). */
    public static function isValidPhotoKey(string $photoKey): bool
    {
        return $photoKey === self::COVER_KEY || self::imageIdFromKey($photoKey) !== null;
    }

    /** Identyfikator zdjęcia z galerii zapisany w kluczu albo null dla zdjęcia głównego i nieprawidłowego klucza. */
    public static function imageIdFromKey(string $photoKey): ?int
    {
        if (preg_match('/^[1-9][0-9]*$/', $photoKey) !== 1) {
            return null;
        }
        $imageId = filter_var($photoKey, FILTER_VALIDATE_INT);

        return $imageId === false ? null : $imageId;
    }

    /** @param int|null $imageId Identyfikator z tabeli spot_images; null oznacza zdjęcie główne */
    public function __construct(
        private string $path,
        private ?string $authorName,
        private ?int $contributorUserId,
        private ?int $imageId = null,
    ) {
    }

    public function getPath(): string
    {
        return $this->path;
    }
    public function getAuthorName(): ?string
    {
        return $this->authorName;
    }
    public function getContributorUserId(): ?int
    {
        return $this->contributorUserId;
    }
    public function getImageId(): ?int
    {
        return $this->imageId;
    }
    public function isCover(): bool
    {
        return $this->imageId === null;
    }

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
