<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Lokacja zdjęciowa (spot) odczytana z bazy.
 *
 * Obiekt jest niemutowalny: stan ustawia konstruktor, a zmiana danych w formularzu
 * edycji tworzy nową kopię przez withMetadata().
 */
final class Spot
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    /** Ilustracja spotu bez zdjęcia (kafelek, nagłówek strony spotu, wyróżniony spot, podgląd w oknie). */
    public const DEFAULT_IMAGE = '/images/featured-spot.svg';

    /** @param array<int, string> $categories */
    public function __construct(
        private readonly int $id,
        private readonly string $title,
        private readonly ?string $description,
        private readonly string $status,
        private readonly ?string $rejectionReason,
        private readonly DateTimeImmutable $createdAt,
        private readonly ?float $latitude,
        private readonly ?float $longitude,
        private readonly array $categories,
        private readonly ?string $imagePath,
        private readonly ?string $previewImagePath,
        private readonly ?int $userId,
        private readonly ?string $authorName,
        private readonly ?string $authorAvatarPath,
        private readonly int $upvoteCount,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }
    public function getTitle(): string
    {
        return $this->title;
    }
    public function getDescription(): ?string
    {
        return $this->description;
    }
    public function getStatus(): string
    {
        return $this->status;
    }
    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
    public function getLatitude(): ?float
    {
        return $this->latitude;
    }
    public function getLongitude(): ?float
    {
        return $this->longitude;
    }
    /** @return array<int, string> */
    public function getCategories(): array
    {
        return $this->categories;
    }
    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }
    /** Zdjęcie do miniatury: główne albo, gdy go brak, pierwsze z galerii. */
    public function getPreviewImagePath(): ?string
    {
        return $this->previewImagePath ?? $this->imagePath;
    }
    public function getUserId(): ?int
    {
        return $this->userId;
    }
    public function getAuthorName(): ?string
    {
        return $this->authorName;
    }
    /** Zdjęcie kafelka albo ilustracja zastępcza, gdy spot nie ma zdjęć. */
    public function getPreviewImageUrl(): string
    {
        return $this->getPreviewImagePath() ?? self::DEFAULT_IMAGE;
    }
    public function getAuthorAvatarUrl(): string
    {
        return $this->authorAvatarPath ?? User::DEFAULT_AVATAR;
    }
    public function getUpvoteCount(): int
    {
        return max(0, $this->upvoteCount);
    }

    /** Kategorie w jednym napisie do etykiety, np. "Nature · Night", albo null, gdy spot nie ma kategorii. */
    public function getCategory(): ?string
    {
        return $this->categories === [] ? null : implode(' · ', $this->categories);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->userId === $userId;
    }

    /**
     * Kopia spotu ze zmienionymi danymi z formularza edycji (np. do ponownego wyświetlenia
     * formularza z błędami walidacji). Nie zapisuje niczego w bazie.
     *
     * @param array<int, string> $categories
     */
    public function withMetadata(
        string $title,
        ?string $description,
        array $categories,
        ?float $latitude,
        ?float $longitude,
    ): self {
        return new self(
            $this->id,
            $title,
            $description,
            $this->status,
            $this->rejectionReason,
            $this->createdAt,
            $latitude,
            $longitude,
            array_values($categories),
            $this->imagePath,
            $this->previewImagePath,
            $this->userId,
            $this->authorName,
            $this->authorAvatarPath,
            $this->upvoteCount,
        );
    }
}
