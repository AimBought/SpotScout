<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Report;

/** Zgłoszenia użytkowników dotyczące spotów (kategoria, lokalizacja, zdjęcia, usunięcie). */
interface ReportRepositoryInterface
{
    /** @param array<int, string> $proposedPhotoKeys */
    public function create(int $spotId, int $reporterId, string $type, string $description, ?float $proposedLatitude = null, ?float $proposedLongitude = null, array $proposedPhotoKeys = []): int;

    /** Zgłoszenie usunięcia spotu przez moderatora, od razu przekazane administratorowi. */
    public function createEscalatedDelete(int $spotId, int $reporterId, string $description): int;

    public function find(int $id): ?Report;

    /** @return array<int, Report> */
    public function findPending(): array;

    /** @return array<int, Report> */
    public function findEscalated(): array;

    public function countOpen(): int;

    /** @throws \InvalidArgumentException Dla statusu spoza: pending, escalated, resolved, rejected */
    public function updateStatus(int $id, string $status): bool;
}
