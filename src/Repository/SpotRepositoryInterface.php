<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\SpotInputDTO;
use App\Model\ImageContribution;
use App\Model\ImageContributionGroup;
use App\Model\RemovedImage;
use App\Model\Spot;
use App\Model\SpotImage;

/**
 * Dostęp do spotów, ich zdjęć, zakładek i głosów.
 *
 * Kontrolery i serwisy zależą od tego kontraktu, a nie od implementacji PDO,
 * więc w testach można podstawić implementację bez bazy danych.
 */
interface SpotRepositoryInterface
{
    // Odczyt spotów

    /** @return array<int, Spot> Zatwierdzone spoty widoczne w Explore */
    public function findAll(): array;

    public function find(int $id): ?Spot;

    /** Zatwierdzony spot z największą liczbą głosów (panel na stronie startowej). */
    public function findFeaturedSpot(): ?Spot;

    /** @return array<int, Spot> Wszystkie spoty autora, także oczekujące i odrzucone */
    public function findByUserId(int $userId): array;

    /** @return array<int, Spot> Zatwierdzone spoty autora (profil publiczny) */
    public function findApprovedByUserId(int $userId): array;

    /** @return array<int, Spot> Spoty czekające na moderację, z pominięciem spotów podanego użytkownika */
    public function findPendingSpots(?int $excludeUserId = null): array;

    // Zapis i moderacja spotów

    /** Zapisuje nowy spot razem z kategoriami i zwraca jego identyfikator. */
    public function save(SpotInputDTO $input): int;

    /** @return bool false, gdy spot nie czeka już na moderację */
    public function approve(int $spotId): bool;

    /** @return bool false, gdy spot nie czeka już na moderację */
    public function reject(int $spotId, string $reason): bool;

    /** @param array<int, string> $categories */
    public function updateMetadata(
        int $spotId,
        string $title,
        ?string $description,
        array $categories,
        float $latitude,
        float $longitude,
    ): bool;

    /** @param array<int, string> $categories */
    public function updateCategories(int $spotId, array $categories): bool;

    public function updateLocation(int $spotId, float $latitude, float $longitude): bool;

    public function delete(int $id): void;

    /** @return bool false, gdy spot nie istnieje albo nie należy do użytkownika */
    public function deleteOwnedByUser(int $spotId, int $userId): bool;

    // Zdjęcia

    /** @return array<int, string> Ścieżki wszystkich plików spotu: zdjęcia głównego i galerii */
    public function findImagePaths(int $spotId, ?string $coverPath): array;

    /** @param array<int, string> $imagePaths */
    public function saveAdditionalImages(int $spotId, array $imagePaths, int $authorUserId): void;

    /** @return array<int, SpotImage> Zdjęcie główne i zatwierdzone zdjęcia z galerii */
    public function findGalleryImages(Spot $spot): array;

    /** @return array<int, ImageContribution> Zdjęcia użytkownika oczekujące na moderację albo odrzucone */
    public function findOwnUnpublishedImages(int $spotId, int $userId): array;

    public function countOwnImages(int $spotId, int $userId): int;

    /**
     * Dodaje zdjęcia użytkownika do galerii spotu.
     *
     * @param array<int, string> $imagePaths
     *
     * @return array<int, int> Identyfikatory dodanych zdjęć
     *
     * @throws \App\Exception\UserFacingException Gdy spot nie przyjmuje zdjęć albo przekroczono limit
     *                                            SpotImage::MAX_OWN_IMAGES_PER_SPOT
     */
    public function addImageContribution(int $spotId, int $userId, array $imagePaths, string $status): array;

    /**
     * Oczekujące zdjęcia pogrupowane po spocie, z pominięciem zdjęć podanego użytkownika.
     *
     * @return array<int, ImageContributionGroup>
     */
    public function findPendingImageContributionGroups(?int $excludeUserId = null): array;

    public function findPendingImageContribution(int $imageId): ?ImageContribution;

    /** @return ImageContribution|null Zdjęcie z nowym statusem albo null, gdy nie czeka już na moderację */
    public function moderateImageContribution(int $imageId, bool $approve): ?ImageContribution;

    /** @return RemovedImage|null null, gdy zdjęcie nie istnieje albo nie należy do użytkownika */
    public function deleteOwnImage(int $imageId, int $userId): ?RemovedImage;

    /** Czy zdjęcie z galerii (dodatkowe, nie główne) o tym identyfikatorze istnieje, bez względu na autora. */
    public function imageExists(int $imageId): bool;

    /** @return RemovedImage|null null, gdy spot nie należy do użytkownika albo nie ma zdjęcia głównego */
    public function deleteOwnCoverImage(int $spotId, int $userId): ?RemovedImage;

    /**
     * Usuwa zdjęcie główne albo zatwierdzone zdjęcie z galerii (moderacja, właściciel spotu, rozpatrzenie zgłoszenia).
     *
     * @param string $photoKey 'cover' dla zdjęcia głównego albo identyfikator zdjęcia z galerii
     * @return RemovedImage|null null, gdy zdjęcia już nie ma
     */
    public function deletePublishedPhoto(int $spotId, string $photoKey): ?RemovedImage;

    // Zakładki i głosy

    /** @return array<int, Spot> */
    public function findBookmarkedByUserId(int $userId): array;

    /** @return array<int, int> */
    public function findBookmarkedIdsByUserId(int $userId): array;

    public function isBookmarkedByUser(int $userId, int $spotId): bool;

    /** @return bool true, gdy spot jest zapisany po wykonaniu operacji */
    public function toggleBookmark(int $userId, int $spotId): bool;

    /** @return array<int, int> */
    public function findUpvotedIdsByUserId(int $userId): array;

    public function hasUpvoted(int $userId, int $spotId): bool;

    public function countUpvotes(int $spotId): int;

    /**
     * @return bool true, gdy po operacji głos jest oddany
     *
     * @throws \DomainException Gdy spot nie jest zatwierdzony
     */
    public function toggleUpvote(int $userId, int $spotId): bool;
}
