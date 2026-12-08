<?php

declare(strict_types=1);

namespace App\Model;

/** Zdjęcie dodane przez użytkownika do galerii spotu, przechodzące przez moderację. */
final readonly class ImageContribution
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public function __construct(
        private int $id,
        private int $spotId,
        private string $spotTitle,
        private string $imagePath,
        private string $status,
        private ?int $contributorUserId,
        private ?string $contributorName,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }
    public function getSpotId(): int
    {
        return $this->spotId;
    }
    public function getSpotTitle(): string
    {
        return $this->spotTitle;
    }
    public function getImagePath(): string
    {
        return $this->imagePath;
    }
    public function getStatus(): string
    {
        return $this->status;
    }
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
    public function getContributorUserId(): ?int
    {
        return $this->contributorUserId;
    }
    public function getContributorName(): ?string
    {
        return $this->contributorName;
    }
}
