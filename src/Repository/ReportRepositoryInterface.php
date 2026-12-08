<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Report;

/** Zgłoszenia użytkowników dotyczące spotów (kategoria, lokalizacja, zdjęcia, usunięcie). */
interface ReportRepositoryInterface
{
    /**
     * Zapisuje zgłoszenie razem ze wskazanymi zdjęciami (tabela report_photos).
     *
     * @param array<int, string> $proposedPhotoKeys 'cover' albo identyfikatory zdjęć z galerii spotu
     *
     * @throws \InvalidArgumentException Dla klucza zdjęcia, który nie jest 'cover' ani identyfikatorem
     */
    public function create(
        int $spotId,
        int $reporterId,
        string $type,
        string $description,
        ?float $proposedLatitude = null,
        ?float $proposedLongitude = null,
        array $proposedPhotoKeys = [],
    ): int;

    /** Zgłoszenie usunięcia spotu przez moderatora, od razu przekazane administratorowi. */
    public function createEscalatedDelete(int $spotId, int $reporterId, string $description): int;

    public function find(int $id): ?Report;

    /** @return array<int, Report> */
    public function findPending(): array;

    /** @return array<int, Report> */
    public function findEscalated(): array;

    /** @throws \InvalidArgumentException Dla statusu spoza: pending, escalated, resolved, rejected */
    public function updateStatus(int $id, string $status): bool;
}
