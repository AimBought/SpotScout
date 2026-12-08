<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\SpotInputDTO;
use App\Model\ImageContribution;
use App\Model\ImageContributionGroup;
use App\Model\RemovedImage;
use App\Model\Spot;
use App\Model\SpotImage;
use DateTimeImmutable;
use DomainException;
use PDO;

final class SpotRepository extends Repository implements SpotRepositoryInterface
{
    /**
     * Zdjęcie z galerii razem z tytułem spotu i nazwą autora zdjęcia, mapowane na ImageContribution
     * (mapRowToImageContribution). %s to źródło wierszy zdjęć: tabela spot_images albo wynik
     * UPDATE … RETURNING. Zapytania dopisują warunek WHERE i kolejność.
     */
    private const IMAGE_CONTRIBUTION_SELECT = 'SELECT si.id, si.spot_id, s.title AS spot_title, si.image_path, '
        . 'si.status, si.contributor_user_id, u.name AS contributor_name '
        . 'FROM %s si JOIN spots s ON s.id = si.spot_id LEFT JOIN users u ON u.id = si.contributor_user_id';

    // Metody zwracające modele Spot czytają z widoku spot_overview (migracja 23). Widok zbiera
    // w jednym miejscu autora, kategorie, liczbę głosów i zdjęcie kafelka, a metody dodają tylko
    // warunki widoczności (status, autor) i kolejność.

    /** @return array<int, Spot> */
    public function findAll(): array
    {
        return $this->findSpots("SELECT s.* FROM spot_overview s WHERE s.status = 'approved' ORDER BY s.id");
    }

    public function find(int $id): ?Spot
    {
        return $this->findSpots('SELECT s.* FROM spot_overview s WHERE s.id = :id', ['id' => $id])[0] ?? null;
    }

    public function findFeaturedSpot(): ?Spot
    {
        return $this->findSpots(
            "SELECT s.* FROM spot_overview s WHERE s.status = 'approved' "
            . 'ORDER BY s.upvote_count DESC, s.created_at DESC, s.id DESC LIMIT 1',
        )[0] ?? null;
    }

    /** @return array<int, Spot> */
    public function findByUserId(int $userId): array
    {
        return $this->findSpots(
            'SELECT s.* FROM spot_overview s WHERE s.user_id = :user_id ORDER BY s.created_at DESC',
            ['user_id' => $userId],
        );
    }

    /** @return array<int, Spot> */
    public function findApprovedByUserId(int $userId): array
    {
        return $this->findSpots(
            "SELECT s.* FROM spot_overview s WHERE s.user_id = :user_id AND s.status = 'approved' "
            . 'ORDER BY s.created_at DESC, s.id DESC',
            ['user_id' => $userId],
        );
    }

    /** @return array<int, Spot> */
    public function findBookmarkedByUserId(int $userId): array
    {
        return $this->findSpots(
            'SELECT s.* FROM spot_bookmarks b JOIN spot_overview s ON s.id = b.spot_id '
            . "WHERE b.user_id = :user_id AND s.status = 'approved' ORDER BY b.created_at DESC",
            ['user_id' => $userId],
        );
    }

    /** @return array<int, int> */
    public function findBookmarkedIdsByUserId(int $userId): array
    {
        $statement = $this->database->prepare('SELECT spot_id FROM spot_bookmarks WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function isBookmarkedByUser(int $userId, int $spotId): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1 FROM spot_bookmarks WHERE user_id = :user_id AND spot_id = :spot_id',
        );
        $statement->execute(['user_id' => $userId, 'spot_id' => $spotId]);

        return $statement->fetchColumn() !== false;
    }

    /** @return array<int, int> */
    public function findUpvotedIdsByUserId(int $userId): array
    {
        $statement = $this->database->prepare('SELECT spot_id FROM spot_upvotes WHERE user_id = :user_id');
        $statement->execute(['user_id' => $userId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function hasUpvoted(int $userId, int $spotId): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1 FROM spot_upvotes WHERE user_id = :user_id AND spot_id = :spot_id',
        );
        $statement->execute(['user_id' => $userId, 'spot_id' => $spotId]);

        return $statement->fetchColumn() !== false;
    }

    public function countUpvotes(int $spotId): int
    {
        $statement = $this->database->prepare('SELECT COUNT(*) FROM spot_upvotes WHERE spot_id = :spot_id');
        $statement->execute(['spot_id' => $spotId]);

        return (int) $statement->fetchColumn();
    }

    /**
     * Działa w transakcji z blokadą wiersza spotu: równoczesne kliknięcia wykonują się po kolei,
     * a głos trafia tylko do zatwierdzonego spotu.
     */
    public function toggleUpvote(int $userId, int $spotId): bool
    {
        return $this->transaction(function () use ($userId, $spotId): bool {
            if (!$this->lockApprovedSpot($spotId)) {
                throw new DomainException('Nie można głosować na spot oczekujący na weryfikację.');
            }

            $delete = $this->database->prepare(
                'DELETE FROM spot_upvotes WHERE user_id = :user_id AND spot_id = :spot_id',
            );
            $delete->execute(['user_id' => $userId, 'spot_id' => $spotId]);
            if ($delete->rowCount() > 0) {
                return false;
            }

            $insert = $this->database->prepare(
                'INSERT INTO spot_upvotes (user_id, spot_id) VALUES (:user_id, :spot_id) '
                . 'ON CONFLICT (user_id, spot_id) DO NOTHING',
            );
            $insert->execute(['user_id' => $userId, 'spot_id' => $spotId]);

            return true;
        });
    }

    /** Usuwa zapis, a gdy go nie było, dodaje. ON CONFLICT zapobiega błędowi przy dwóch równoczesnych żądaniach. */
    public function toggleBookmark(int $userId, int $spotId): bool
    {
        $delete = $this->database->prepare(
            'DELETE FROM spot_bookmarks WHERE user_id = :user_id AND spot_id = :spot_id',
        );
        $delete->execute(['user_id' => $userId, 'spot_id' => $spotId]);
        if ($delete->rowCount() > 0) {
            return false;
        }

        $insert = $this->database->prepare(
            'INSERT INTO spot_bookmarks (user_id, spot_id) VALUES (:user_id, :spot_id) '
            . 'ON CONFLICT (user_id, spot_id) DO NOTHING',
        );
        $insert->execute(['user_id' => $userId, 'spot_id' => $spotId]);

        return true;
    }

    public function save(SpotInputDTO $input): int
    {
        return $this->transaction(function () use ($input): int {
            $statement = $this->database->prepare(
                'INSERT INTO spots (title, description, status, latitude, longitude, image_path, user_id) '
                . 'VALUES (:title, :description, :status, :latitude, :longitude, :image_path, :user_id) RETURNING id',
            );
            $statement->execute([
                'title' => $input->title,
                'description' => $input->description,
                'status' => $input->status,
                'latitude' => $input->latitude,
                'longitude' => $input->longitude,
                'image_path' => $input->coverImagePath,
                'user_id' => $input->authorId,
            ]);
            $spotId = (int) $statement->fetchColumn();
            $this->replaceSpotCategories($spotId, $input->categories);

            return $spotId;
        });
    }

    /** @return array<int, Spot> */
    public function findPendingSpots(?int $excludeUserId = null): array
    {
        $query = "SELECT s.* FROM spot_overview s WHERE s.status = 'pending'";
        $parameters = [];
        if ($excludeUserId !== null) {
            $query .= ' AND (s.user_id IS NULL OR s.user_id <> :exclude_user_id)';
            $parameters['exclude_user_id'] = $excludeUserId;
        }

        return $this->findSpots($query . ' ORDER BY s.created_at ASC', $parameters);
    }

    /** @return array<int, ImageContributionGroup> */
    public function findPendingImageContributionGroups(?int $excludeUserId = null): array
    {
        $query = 'SELECT s.*, si.id AS contribution_image_id, si.image_path AS contribution_image_path, '
            . 'si.status AS contribution_status, si.contributor_user_id, contributor.name AS contributor_name '
            . 'FROM spot_overview s JOIN spot_images si ON si.spot_id = s.id '
            . 'LEFT JOIN users contributor ON contributor.id = si.contributor_user_id '
            . 'WHERE si.status = \'pending\' AND s.status = \'approved\'';
        $parameters = [];
        if ($excludeUserId !== null) {
            $query .= ' AND (si.contributor_user_id IS NULL OR si.contributor_user_id <> :exclude_user_id)';
            $parameters['exclude_user_id'] = $excludeUserId;
        }
        $query .= ' ORDER BY s.created_at ASC, s.id ASC, si.created_at ASC, si.id ASC';
        $statement = $this->database->prepare($query);
        $statement->execute($parameters);

        return $this->groupContributionsBySpot($statement->fetchAll());
    }

    public function findPendingImageContribution(int $imageId): ?ImageContribution
    {
        $statement = $this->database->prepare(
            sprintf(self::IMAGE_CONTRIBUTION_SELECT, 'spot_images') . ' WHERE si.id = :id AND si.status = \'pending\' '
                . 'AND s.status = \'approved\'',
        );
        $statement->execute(['id' => $imageId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToImageContribution($row);
    }

    /** @param array<int, string> $imagePaths @return array<int, int> */
    public function addImageContribution(int $spotId, int $userId, array $imagePaths, string $status): array
    {
        return $this->transaction(function () use ($spotId, $userId, $imagePaths, $status): array {
            if (!$this->lockApprovedSpot($spotId)) {
                throw new DomainException('Nie można już dodawać zdjęć do tego spotu.');
            }
            // Blokada wiersza spotu sprawia, że dwa równoległe wysłania nie przekroczą razem limitu.
            if ($this->countOwnImages($spotId, $userId) + count($imagePaths) > SpotImage::MAX_OWN_IMAGES_PER_SPOT) {
                throw new DomainException(sprintf(
                    'Możesz mieć maksymalnie %d własnych zdjęć przy jednym spocie. '
                        . 'Usuń jedno ze swoich zdjęć, aby dodać kolejne.',
                    SpotImage::MAX_OWN_IMAGES_PER_SPOT,
                ));
            }

            $insert = $this->database->prepare(
                'INSERT INTO spot_images (spot_id, image_path, contributor_user_id, status) '
                . 'VALUES (:spot_id, :image_path, :user_id, :status) RETURNING id',
            );
            $imageIds = [];
            foreach ($imagePaths as $imagePath) {
                $insert->execute([
                    'spot_id' => $spotId,
                    'image_path' => $imagePath,
                    'user_id' => $userId,
                    'status' => $status,
                ]);
                $imageIds[] = (int) $insert->fetchColumn();
            }

            return $imageIds;
        });
    }

    public function moderateImageContribution(int $imageId, bool $approve): ?ImageContribution
    {
        // UPDATE w CTE zmienia status tylko oczekującego zdjęcia, a SELECT dołącza tytuł spotu
        // i nazwę autora, więc jedno zapytanie zwraca kompletny model.
        $statement = $this->database->prepare(
            'WITH updated AS (UPDATE spot_images SET status = :status WHERE id = :id AND status = \'pending\' '
            . 'RETURNING id, spot_id, image_path, status, contributor_user_id) '
            . sprintf(self::IMAGE_CONTRIBUTION_SELECT, 'updated'),
        );
        $statement->execute([
            'id' => $imageId,
            'status' => $approve ? ImageContribution::STATUS_APPROVED : ImageContribution::STATUS_REJECTED,
        ]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToImageContribution($row);
    }

    // Kolumnę updated_at w UPDATE spots ustawia wyzwalacz spots_set_updated_at (migracja 23).

    public function approve(int $spotId): bool
    {
        $statement = $this->database->prepare(
            "UPDATE spots SET status = 'approved', rejection_reason = NULL WHERE id = :id AND status = 'pending'",
        );
        $statement->execute(['id' => $spotId]);

        return $statement->rowCount() === 1;
    }

    public function reject(int $spotId, string $reason): bool
    {
        $statement = $this->database->prepare(
            "UPDATE spots SET status = 'rejected', rejection_reason = :reason WHERE id = :id AND status = 'pending'",
        );
        $statement->execute(['id' => $spotId, 'reason' => $reason]);

        return $statement->rowCount() === 1;
    }

    /** @param array<int, string> $imagePaths */
    public function saveAdditionalImages(int $spotId, array $imagePaths, int $authorUserId): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO spot_images (spot_id, image_path, contributor_user_id, status) '
            . 'VALUES (:spot_id, :image_path, :user_id, \'approved\')',
        );
        foreach ($imagePaths as $imagePath) {
            $statement->execute(['spot_id' => $spotId, 'image_path' => $imagePath, 'user_id' => $authorUserId]);
        }
    }

    /** @return array<int, SpotImage> */
    public function findGalleryImages(Spot $spot): array
    {
        $images = [];
        if ($spot->getImagePath() !== null) {
            $images[] = new SpotImage($spot->getImagePath(), $spot->getAuthorName(), $spot->getUserId());
        }
        $statement = $this->database->prepare(
            'SELECT si.id, si.image_path, si.contributor_user_id, u.name AS author_name FROM spot_images si '
            . 'LEFT JOIN users u ON u.id = si.contributor_user_id '
            . 'WHERE si.spot_id = :spot_id AND si.status = \'approved\' ORDER BY si.created_at ASC, si.id ASC',
        );
        $statement->execute(['spot_id' => $spot->getId()]);
        foreach ($statement->fetchAll() as $row) {
            $images[] = new SpotImage(
                (string) $row['image_path'],
                $row['author_name'] === null ? null : (string) $row['author_name'],
                $row['contributor_user_id'] === null ? null : (int) $row['contributor_user_id'],
                (int) $row['id'],
            );
        }

        return $images;
    }

    /** @return array<int, ImageContribution> */
    public function findOwnUnpublishedImages(int $spotId, int $userId): array
    {
        $statement = $this->database->prepare(
            sprintf(self::IMAGE_CONTRIBUTION_SELECT, 'spot_images') . ' WHERE si.spot_id = :spot_id '
                . 'AND si.contributor_user_id = :user_id AND si.status <> \'approved\' '
            . 'ORDER BY si.created_at ASC, si.id ASC',
        );
        $statement->execute(['spot_id' => $spotId, 'user_id' => $userId]);

        return array_map(
            fn (array $row): ImageContribution => $this->mapRowToImageContribution($row),
            $statement->fetchAll(),
        );
    }

    /** Własne zdjęcia użytkownika przy spocie: dodane do galerii (w każdym statusie) i zdjęcie główne jego spotu. */
    public function countOwnImages(int $spotId, int $userId): int
    {
        $statement = $this->database->prepare(
            'SELECT (SELECT COUNT(*) FROM spot_images WHERE spot_id = :images_spot_id '
            . 'AND contributor_user_id = :contributor_id) '
            . '+ CASE WHEN user_id = :author_id AND image_path IS NOT NULL THEN 1 ELSE 0 END '
            . 'FROM spots WHERE id = :spot_id',
        );
        $statement->execute([
            'images_spot_id' => $spotId,
            'contributor_id' => $userId,
            'author_id' => $userId,
            'spot_id' => $spotId,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function deleteOwnImage(int $imageId, int $userId): ?RemovedImage
    {
        $statement = $this->database->prepare(
            'DELETE FROM spot_images WHERE id = :image_id AND contributor_user_id = :user_id '
            . 'RETURNING spot_id, image_path, contributor_user_id AS author_id',
        );
        $statement->execute(['image_id' => $imageId, 'user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToRemovedImage($row);
    }

    public function imageExists(int $imageId): bool
    {
        $statement = $this->database->prepare('SELECT 1 FROM spot_images WHERE id = :image_id');
        $statement->execute(['image_id' => $imageId]);

        return $statement->fetchColumn() !== false;
    }

    public function deleteOwnCoverImage(int $spotId, int $userId): ?RemovedImage
    {
        return $this->removeCoverImage($spotId, $userId);
    }

    /** @return array<int, string> */
    public function findImagePaths(int $spotId, ?string $coverPath): array
    {
        $paths = $coverPath === null ? [] : [$coverPath];
        $statement = $this->database->prepare(
            'SELECT image_path FROM spot_images WHERE spot_id = :spot_id ORDER BY id',
        );
        $statement->execute(['spot_id' => $spotId]);
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $path) {
            $paths[] = (string) $path;
        }
        return $paths;
    }

    /** @param array<int, string> $categories */
    public function updateCategories(int $spotId, array $categories): bool
    {
        return $this->transaction(function () use ($spotId, $categories): bool {
            $statement = $this->database->prepare('SELECT id FROM spots WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $spotId]);
            if ($statement->fetchColumn() === false) {
                return false;
            }
            $this->saveCategories($spotId, $categories);

            return true;
        });
    }

    public function updateLocation(int $spotId, float $latitude, float $longitude): bool
    {
        $statement = $this->database->prepare(
            'UPDATE spots SET latitude = :latitude, longitude = :longitude WHERE id = :id',
        );
        $statement->execute(['id' => $spotId, 'latitude' => $latitude, 'longitude' => $longitude]);
        return $statement->rowCount() === 1;
    }

    /** @param array<int, string> $categories */
    public function updateMetadata(
        int $spotId,
        string $title,
        ?string $description,
        array $categories,
        float $latitude,
        float $longitude,
    ): bool {
        return $this->transaction(function () use (
            $spotId,
            $title,
            $description,
            $categories,
            $latitude,
            $longitude,
        ): bool {
            $statement = $this->database->prepare(
                'UPDATE spots '
                . 'SET title = :title, description = :description, latitude = :latitude, longitude = :longitude '
                . 'WHERE id = :id',
            );
            $statement->execute([
                'id' => $spotId,
                'title' => $title,
                'description' => $description,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ]);
            if ($statement->rowCount() !== 1) {
                return false;
            }
            $this->saveCategories($spotId, $categories);

            return true;
        });
    }

    public function deletePublishedPhoto(int $spotId, string $photoKey): ?RemovedImage
    {
        if ($photoKey === SpotImage::COVER_KEY) {
            return $this->removeCoverImage($spotId);
        }
        $imageId = SpotImage::imageIdFromKey($photoKey);
        if ($imageId === null) {
            return null;
        }
        $statement = $this->database->prepare(
            'DELETE FROM spot_images WHERE id = :image_id AND spot_id = :spot_id AND status = \'approved\' '
            . 'RETURNING spot_id, image_path, contributor_user_id AS author_id',
        );
        $statement->execute(['image_id' => $imageId, 'spot_id' => $spotId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToRemovedImage($row);
    }

    public function delete(int $id): void
    {
        $statement = $this->database->prepare('DELETE FROM spots WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function deleteOwnedByUser(int $spotId, int $userId): bool
    {
        $statement = $this->database->prepare('DELETE FROM spots WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $spotId, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    /**
     * Spoty z zapytania do widoku spot_overview (kolumny s.*).
     *
     * @param array<string, int|string> $parameters
     * @return array<int, Spot>
     */
    private function findSpots(string $query, array $parameters = []): array
    {
        $statement = $this->database->prepare($query);
        $statement->execute($parameters);

        return array_map(fn (array $row): Spot => $this->mapRowToSpot($row), $statement->fetchAll());
    }

    /**
     * Blokuje wiersz zatwierdzonego spotu do końca transakcji. false, gdy spot nie istnieje albo nie jest zatwierdzony.
     */
    private function lockApprovedSpot(int $spotId): bool
    {
        $statement = $this->database->prepare(
            "SELECT id FROM spots WHERE id = :spot_id AND status = 'approved' FOR UPDATE",
        );
        $statement->execute(['spot_id' => $spotId]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * Usuwa zdjęcie główne spotu (spots.image_path = NULL); z $ownerId tylko ze spotu tego użytkownika.
     * Treść zapytania jest stała: bez właściciela parametr any_owner wyłącza warunek autora.
     * RETURNING zwraca wartości po UPDATE (tu NULL), więc starą ścieżkę pliku bierzemy ze złączenia "old".
     */
    private function removeCoverImage(int $spotId, ?int $ownerId = null): ?RemovedImage
    {
        $statement = $this->database->prepare(
            'UPDATE spots s SET image_path = NULL '
            . 'FROM (SELECT id, image_path, user_id FROM spots WHERE id = :spot_id '
            . 'AND (CAST(:any_owner AS boolean) OR user_id = :user_id) AND image_path IS NOT NULL) old '
            . 'WHERE s.id = old.id RETURNING old.id AS spot_id, old.image_path, old.user_id AS author_id',
        );
        $statement->execute([
            'spot_id' => $spotId,
            'any_owner' => $ownerId === null ? 'true' : 'false',
            'user_id' => $ownerId,
        ]);
        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToRemovedImage($row);
    }

    /** @param array<string, mixed> $row Wiersz widoku spot_overview */
    private function mapRowToSpot(array $row): Spot
    {
        return new Spot(
            id: (int) $row['id'],
            title: (string) $row['title'],
            description: $row['description'] === null ? null : (string) $row['description'],
            status: (string) $row['status'],
            rejectionReason: $row['rejection_reason'] === null ? null : (string) $row['rejection_reason'],
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            latitude: $row['latitude'] === null ? null : (float) $row['latitude'],
            longitude: $row['longitude'] === null ? null : (float) $row['longitude'],
            categories: self::decodeStringList($row['categories']),
            imagePath: $row['image_path'] === null ? null : (string) $row['image_path'],
            previewImagePath: $row['preview_image_path'] === null ? null : (string) $row['preview_image_path'],
            userId: $row['user_id'] === null ? null : (int) $row['user_id'],
            authorName: $row['author_name'] === null ? null : (string) $row['author_name'],
            authorAvatarPath: $row['author_avatar_path'] === null ? null : (string) $row['author_avatar_path'],
            upvoteCount: (int) $row['upvote_count'],
        );
    }

    /**
     * Jeden wiersz to jedno oczekujące zdjęcie z danymi spotu, więc wiersze grupujemy po spocie
     * (zapytanie jest posortowane po spocie).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, ImageContributionGroup>
     */
    private function groupContributionsBySpot(array $rows): array
    {
        $spots = [];
        $contributions = [];
        foreach ($rows as $row) {
            $spotId = (int) $row['id'];
            $spots[$spotId] ??= $this->mapRowToSpot($row);
            $contributions[$spotId][] = new ImageContribution(
                id: (int) $row['contribution_image_id'],
                spotId: $spotId,
                spotTitle: (string) $row['title'],
                imagePath: (string) $row['contribution_image_path'],
                status: (string) $row['contribution_status'],
                contributorUserId: $row['contributor_user_id'] === null ? null : (int) $row['contributor_user_id'],
                contributorName: $row['contributor_name'] === null ? null : (string) $row['contributor_name'],
            );
        }

        return array_values(array_map(
            static fn (Spot $spot): ImageContributionGroup => new ImageContributionGroup(
                $spot,
                $contributions[$spot->getId()],
            ),
            $spots,
        ));
    }

    /** @param array<string, mixed> $row Kolumny wybierane przez IMAGE_CONTRIBUTION_SELECT. */
    private function mapRowToImageContribution(array $row): ImageContribution
    {
        return new ImageContribution(
            id: (int) $row['id'],
            spotId: (int) $row['spot_id'],
            spotTitle: (string) $row['spot_title'],
            imagePath: (string) $row['image_path'],
            status: (string) $row['status'],
            contributorUserId: $row['contributor_user_id'] === null ? null : (int) $row['contributor_user_id'],
            contributorName: $row['contributor_name'] === null ? null : (string) $row['contributor_name'],
        );
    }

    /** @param array<string, mixed> $row Kolumny spot_id, image_path, author_id z klauzuli RETURNING */
    private function mapRowToRemovedImage(array $row): RemovedImage
    {
        return new RemovedImage(
            spotId: (int) $row['spot_id'],
            imagePath: (string) $row['image_path'],
            authorId: $row['author_id'] === null ? null : (int) $row['author_id'],
        );
    }

    /**
     * Zapisuje kategorie spotu i, jeśli się zmieniły, nową datę modyfikacji spotu (touchSpot).
     *
     * @param array<int, string> $categories
     */
    private function saveCategories(int $spotId, array $categories): void
    {
        if ($this->replaceSpotCategories($spotId, $categories)) {
            $this->touchSpot($spotId);
        }
    }

    /**
     * Ustawia kategorie spotu. Usuwa i dodaje tylko różnicę między obecnymi a nowymi kategoriami,
     * więc zapis tych samych kategorii nie zmienia żadnego wiersza.
     *
     * @param array<int, string> $categories
     * @return bool czy kategorie spotu się zmieniły
     */
    private function replaceSpotCategories(int $spotId, array $categories): bool
    {
        // Lista nazw jako tablica JSON: jeden parametr zamiast osobnego zapytania dla każdej kategorii.
        $names = json_encode(array_values(array_unique(array_filter($categories, 'is_string'))), JSON_THROW_ON_ERROR);

        $this->database
            ->prepare(
                'INSERT INTO categories (name) SELECT json_array_elements_text(CAST(:names AS json)) '
                . 'ON CONFLICT (name) DO NOTHING',
            )
            ->execute(['names' => $names]);
        $delete = $this->database->prepare(
            'DELETE FROM spot_categories sc USING categories c WHERE sc.spot_id = :spot_id AND c.id = sc.category_id '
            . 'AND c.name NOT IN (SELECT json_array_elements_text(CAST(:names AS json)))',
        );
        $delete->execute(['spot_id' => $spotId, 'names' => $names]);
        $insert = $this->database->prepare(
            'INSERT INTO spot_categories (spot_id, category_id) SELECT CAST(:spot_id AS bigint), c.id '
            . 'FROM categories c '
            . 'WHERE c.name IN (SELECT json_array_elements_text(CAST(:names AS json))) ON CONFLICT DO NOTHING',
        );
        $insert->execute(['spot_id' => $spotId, 'names' => $names]);

        return $delete->rowCount() + $insert->rowCount() > 0;
    }

    /**
     * Kategorie są w osobnej tabeli, więc ich zmiana nie zmienia wiersza spotu i wyzwalacz
     * spots_set_updated_at by jej nie zauważył. Nowa wartość updated_at zmienia wiersz,
     * a wyzwalacz ustawia ją na czas bieżącej transakcji.
     */
    private function touchSpot(int $spotId): void
    {
        $statement = $this->database->prepare('UPDATE spots SET updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute(['id' => $spotId]);
    }
}
