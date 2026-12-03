<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Report;
use App\Model\SpotImage;
use DateTimeImmutable;
use PDO;

final class ReportRepository implements ReportRepositoryInterface
{
    public function __construct(private PDO $database)
    {
    }

    /** @param array<int, string> $proposedPhotoKeys 'cover' albo identyfikatory zdjęć z galerii spotu */
    public function create(int $spotId, int $reporterId, string $type, string $description, ?float $proposedLatitude = null, ?float $proposedLongitude = null, array $proposedPhotoKeys = []): int
    {
        // Zgłoszenie i wskazane zdjęcia zapisują się razem albo wcale.
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'INSERT INTO reports (spot_id, reporter_id, report_type, description, proposed_latitude, proposed_longitude) '
                . 'VALUES (:spot_id, :reporter_id, :type, :description, :proposed_latitude, :proposed_longitude) RETURNING id'
            );
            $statement->execute([
                'spot_id' => $spotId, 'reporter_id' => $reporterId, 'type' => $type, 'description' => $description,
                'proposed_latitude' => $proposedLatitude, 'proposed_longitude' => $proposedLongitude,
            ]);
            $reportId = (int) $statement->fetchColumn();

            // Zdjęcie główne nie jest wierszem spot_images, więc zapisujemy je jako spot_image_id = NULL.
            $photo = $this->database->prepare('INSERT INTO report_photos (report_id, spot_image_id) VALUES (:report_id, :spot_image_id)');
            foreach (array_unique($proposedPhotoKeys) as $photoKey) {
                $photo->execute(['report_id' => $reportId, 'spot_image_id' => $this->photoKeyToImageId($photoKey)]);
            }
            $this->database->commit();

            return $reportId;
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function createEscalatedDelete(int $spotId, int $reporterId, string $description): int
    {
        $statement = $this->database->prepare(
            "INSERT INTO reports (spot_id, reporter_id, report_type, description, status) VALUES (:spot_id, :reporter_id, 'delete', :description, 'escalated') RETURNING id"
        );
        $statement->execute(['spot_id' => $spotId, 'reporter_id' => $reporterId, 'description' => $description]);
        return (int) $statement->fetchColumn();
    }

    /** @return array<int, Report> */
    public function findPending(): array { return $this->findByStatus('pending'); }

    /** @return array<int, Report> */
    public function findEscalated(): array { return $this->findByStatus('escalated'); }

    public function countOpen(): int
    {
        $statement = $this->database->query("SELECT COUNT(*) FROM reports WHERE status IN ('pending', 'escalated')");
        return (int) $statement->fetchColumn();
    }

    public function find(int $id): ?Report
    {
        $rows = $this->findByStatus(null, $id);
        return $rows[0] ?? null;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'escalated', 'resolved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Invalid report status.');
        }
        $statement = $this->database->prepare('UPDATE reports SET status = :status WHERE id = :id');
        $statement->execute(['id' => $id, 'status' => $status]);
        return $statement->rowCount() === 1;
    }

    /** @return array<int, Report> */
    private function findByStatus(?string $status, ?int $id = null): array
    {
        $sql = 'SELECT r.id, r.spot_id, r.reporter_id, r.report_type, r.description, r.status, r.created_at,
                s.title AS spot_title, s.user_id AS owner_id, owner.name AS owner_name, reporter.name AS reporter_name,
                (SELECT COALESCE(json_agg(c.name ORDER BY c.name), \'[]\'::json)::text FROM spot_categories sc JOIN categories c ON c.id = sc.category_id WHERE sc.spot_id = s.id) AS category,
                s.latitude, s.longitude, s.image_path, r.proposed_latitude, r.proposed_longitude,
                (SELECT COALESCE(json_agg(COALESCE(rp.spot_image_id::text, \'cover\') ORDER BY rp.id), \'[]\'::json)::text FROM report_photos rp WHERE rp.report_id = r.id) AS proposed_photo_keys
                FROM reports r JOIN spots s ON s.id = r.spot_id
                LEFT JOIN users owner ON owner.id = s.user_id LEFT JOIN users reporter ON reporter.id = r.reporter_id';
        $conditions = [];
        $params = [];
        if ($status !== null) { $conditions[] = 'r.status = :status'; $params['status'] = $status; }
        if ($id !== null) { $conditions[] = 'r.id = :id'; $params['id'] = $id; }
        if ($conditions !== []) { $sql .= ' WHERE ' . implode(' AND ', $conditions); }
        $sql .= ' ORDER BY r.created_at ASC, r.id ASC';
        $statement = $this->database->prepare($sql);
        $statement->execute($params);
        return array_map(static fn (array $row): Report => new Report(
            (int) $row['id'], (int) $row['spot_id'], (int) $row['reporter_id'], (string) $row['report_type'],
            (string) $row['description'], (string) $row['status'], new DateTimeImmutable((string) $row['created_at']),
            (string) $row['spot_title'], $row['owner_id'] === null ? null : (int) $row['owner_id'],
            $row['owner_name'] === null ? null : (string) $row['owner_name'],
            $row['reporter_name'] === null ? null : (string) $row['reporter_name'],
            array_values(array_filter(json_decode((string) $row['category'], true) ?: [], 'is_string')),
            $row['latitude'] === null ? null : (float) $row['latitude'],
            $row['longitude'] === null ? null : (float) $row['longitude'],
            $row['image_path'] === null ? null : (string) $row['image_path'],
            $row['proposed_latitude'] === null ? null : (float) $row['proposed_latitude'],
            $row['proposed_longitude'] === null ? null : (float) $row['proposed_longitude'],
            array_values(array_filter(json_decode((string) $row['proposed_photo_keys'], true) ?: [], 'is_string')),
        ), $statement->fetchAll());
    }

    /** Klucz zdjęcia z formularza na wartość kolumny report_photos.spot_image_id ('cover' → NULL). */
    private function photoKeyToImageId(string $photoKey): ?int
    {
        if ($photoKey === SpotImage::COVER_KEY) {
            return null;
        }
        $imageId = filter_var($photoKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($imageId === false) {
            throw new \InvalidArgumentException('Nieprawidłowy klucz zdjęcia: ' . $photoKey);
        }

        return $imageId;
    }
}
