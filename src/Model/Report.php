<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class Report
{
    /** Typy zgłoszeń (wartość w bazie => klucz tłumaczenia etykiety w formularzu i panelu moderacji). */
    public const TYPES = [
        'category' => 'report.type.category',
        'location' => 'report.type.location',
        'photo' => 'report.type.photo',
        'delete' => 'report.type.delete',
    ];

    /** Typy rozwiązywane zmianą spotu. Zgłoszenie usunięcia rozpatruje administrator (eskalacja, usunięcie spotu). */
    public const RESOLVABLE_TYPES = ['category', 'location', 'photo'];

    public static function isValidType(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    public function __construct(
        private int $id,
        private int $spotId,
        /** null, gdy konto zgłaszającego usunięto (reports.reporter_id ma ON DELETE SET NULL) */
        private ?int $reporterId,
        private string $reportType,
        private string $description,
        private string $status,
        private DateTimeImmutable $createdAt,
        private string $spotTitle,
        private ?int $ownerId,
        private ?string $reporterName,
        /** @var array<int, string> Obecne kategorie zgłoszonego spotu */
        private array $spotCategories,
        private ?float $latitude,
        private ?float $longitude,
        private ?float $proposedLatitude,
        private ?float $proposedLongitude,
        /** @var array<int, string> */
        private array $proposedPhotoKeys,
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
    public function getReporterId(): ?int
    {
        return $this->reporterId;
    }
    public function getReportType(): string
    {
        return $this->reportType;
    }
    /** Klucz tłumaczenia nazwy typu zgłoszenia (np. report.type.location). */
    public function getTypeLabelKey(): string
    {
        return self::TYPES[$this->reportType] ?? 'report.type.unknown';
    }
    public function isResolvable(): bool
    {
        return in_array($this->reportType, self::RESOLVABLE_TYPES, true);
    }
    public function getDescription(): string
    {
        return $this->description;
    }
    public function getStatus(): string
    {
        return $this->status;
    }
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
    public function getSpotTitle(): string
    {
        return $this->spotTitle;
    }
    public function getOwnerId(): ?int
    {
        return $this->ownerId;
    }
    public function getReporterName(): ?string
    {
        return $this->reporterName;
    }
    /** @return array<int, string> */
    public function getSpotCategories(): array
    {
        return $this->spotCategories;
    }
    public function getLatitude(): ?float
    {
        return $this->latitude;
    }
    public function getLongitude(): ?float
    {
        return $this->longitude;
    }
    public function getProposedLatitude(): ?float
    {
        return $this->proposedLatitude;
    }
    public function getProposedLongitude(): ?float
    {
        return $this->proposedLongitude;
    }
    /** @return array<int, string> */
    public function getProposedPhotoKeys(): array
    {
        return $this->proposedPhotoKeys;
    }
}
