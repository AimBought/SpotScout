<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Report;
use App\Model\SpotImage;
use DateTimeImmutable;

final class ReportRepository extends Repository implements ReportRepositoryInterface
{
    private const STATUSES = ['pending', 'escalated', 'resolved', 'rejected'];

    private const INSERT_REPORT = 'INSERT INTO reports '
        . '(spot_id, reporter_id, report_type, description, proposed_latitude, proposed_longitude) '
        . 'VALUES (:spot_id, :reporter_id, :type, :description, :proposed_latitude, :proposed_longitude) RETURNING id';

    /**
     * Zgłoszenie z danymi spotu z widoku spot_overview (tytuł, autor, kategorie, lokalizacja)
     * i kluczami wskazanych zdjęć ('cover' dla zdjęcia głównego).
     */
    private const REPORT_SELECT = 'SELECT r.id, r.spot_id, r.reporter_id, r.report_type, r.description, '
        . 'r.status, r.created_at, '
        . 's.title AS spot_title, s.user_id AS owner_id, reporter.name AS reporter_name, s.categories, '
        . 's.latitude, s.longitude, r.proposed_latitude, r.proposed_longitude, '
        . '(SELECT COALESCE(json_agg(COALESCE(rp.spot_image_id::text, \'cover\') ORDER BY rp.id), \'[]\'::json)::text '
        . 'FROM report_photos rp WHERE rp.report_id = r.id) AS proposed_photo_keys '
        . 'FROM reports r JOIN spot_overview s ON s.id = r.spot_id '
        . 'LEFT JOIN users reporter ON reporter.id = r.reporter_id';

    /** @param array<int, string> $proposedPhotoKeys 'cover' albo identyfikatory zdjęć z galerii spotu */
    public function create(
        int $spotId,
        int $reporterId,
        string $type,
        string $description,
        ?float $proposedLatitude = null,
        ?float $proposedLongitude = null,
        array $proposedPhotoKeys = [],
    ): int {
        $values = [
            'spot_id' => $spotId,
            'reporter_id' => $reporterId,
            'type' => $type,
            'description' => $description,
            'proposed_latitude' => $proposedLatitude,
            'proposed_longitude' => $proposedLongitude,
        ];

        // Zgłoszenie i wskazane zdjęcia zapisują się razem albo wcale.
        return $this->transaction(function () use ($values, $proposedPhotoKeys): int {
            $statement = $this->database->prepare(self::INSERT_REPORT);
            $statement->execute($values);
            $reportId = (int) $statement->fetchColumn();
            $this->insertReportPhotos($reportId, $proposedPhotoKeys);

            return $reportId;
        });
    }

    public function createEscalatedDelete(int $spotId, int $reporterId, string $description): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO reports (spot_id, reporter_id, report_type, description, status) '
            . "VALUES (:spot_id, :reporter_id, 'delete', :description, 'escalated') RETURNING id",
        );
        $statement->execute(['spot_id' => $spotId, 'reporter_id' => $reporterId, 'description' => $description]);

        return (int) $statement->fetchColumn();
    }

    /** @return array<int, Report> */
    public function findPending(): array
    {
        return $this->findByStatus('pending');
    }

    /** @return array<int, Report> */
    public function findEscalated(): array
    {
        return $this->findByStatus('escalated');
    }

    public function find(int $id): ?Report
    {
        return $this->findReports(self::REPORT_SELECT . ' WHERE r.id = :id', ['id' => $id])[0] ?? null;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('Nieprawidłowy status zgłoszenia: ' . $status);
        }
        $statement = $this->database->prepare('UPDATE reports SET status = :status WHERE id = :id');
        $statement->execute(['id' => $id, 'status' => $status]);

        return $statement->rowCount() === 1;
    }

    /** @return array<int, Report> Zgłoszenia w danym stanie, od najstarszych */
    private function findByStatus(string $status): array
    {
        return $this->findReports(
            self::REPORT_SELECT . ' WHERE r.status = :status ORDER BY r.created_at ASC, r.id ASC',
            ['status' => $status],
        );
    }

    /**
     * @param array<string, int|string> $parameters
     * @return array<int, Report>
     */
    private function findReports(string $query, array $parameters): array
    {
        $statement = $this->database->prepare($query);
        $statement->execute($parameters);

        return array_map(fn (array $row): Report => $this->mapRowToReport($row), $statement->fetchAll());
    }

    /** @param array<string, mixed> $row Wiersz zapytania REPORT_SELECT. */
    private function mapRowToReport(array $row): Report
    {
        return new Report(
            id: (int) $row['id'],
            spotId: (int) $row['spot_id'],
            reporterId: $row['reporter_id'] === null ? null : (int) $row['reporter_id'],
            reportType: (string) $row['report_type'],
            description: (string) $row['description'],
            status: (string) $row['status'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            spotTitle: (string) $row['spot_title'],
            ownerId: $row['owner_id'] === null ? null : (int) $row['owner_id'],
            reporterName: $row['reporter_name'] === null ? null : (string) $row['reporter_name'],
            spotCategories: self::decodeStringList($row['categories']),
            latitude: $row['latitude'] === null ? null : (float) $row['latitude'],
            longitude: $row['longitude'] === null ? null : (float) $row['longitude'],
            proposedLatitude: $row['proposed_latitude'] === null ? null : (float) $row['proposed_latitude'],
            proposedLongitude: $row['proposed_longitude'] === null ? null : (float) $row['proposed_longitude'],
            proposedPhotoKeys: self::decodeStringList($row['proposed_photo_keys']),
        );
    }

    /**
     * Zapisuje zdjęcia wskazane w zgłoszeniu. Zdjęcie główne nie jest wierszem spot_images,
     * więc zapisujemy je jako spot_image_id = NULL.
     *
     * @param array<int, string> $photoKeys
     */
    private function insertReportPhotos(int $reportId, array $photoKeys): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO report_photos (report_id, spot_image_id) VALUES (:report_id, :spot_image_id)',
        );
        foreach (array_unique($photoKeys) as $photoKey) {
            $statement->execute(['report_id' => $reportId, 'spot_image_id' => $this->photoKeyToImageId($photoKey)]);
        }
    }

    /** Klucz zdjęcia z formularza na wartość kolumny report_photos.spot_image_id ('cover' → NULL). */
    private function photoKeyToImageId(string $photoKey): ?int
    {
        if ($photoKey === SpotImage::COVER_KEY) {
            return null;
        }
        $imageId = SpotImage::imageIdFromKey($photoKey);
        if ($imageId === null) {
            throw new \InvalidArgumentException('Nieprawidłowy klucz zdjęcia: ' . $photoKey);
        }

        return $imageId;
    }
}
