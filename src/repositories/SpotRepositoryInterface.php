<?php

declare(strict_types=1);

namespace App\Repository;

use App\DTO\SpotInputDTO;
use App\Model\Spot;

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
    public function updateMetadata(int $spotId, string $title, ?string $description, array $categories, float $latitude, float $longitude): bool;

    /** @param array<int, string> $categories */
    public function updateCategory(int $spotId, array $categories): bool;

    public function updateLocation(int $spotId, float $latitude, float $longitude): bool;

    public function delete(int $id): void;

    /** @return bool false, gdy spot nie istnieje albo nie należy do użytkownika */
    public function deleteOwnedByUser(int $spotId, int $userId): bool;

    // Zdjęcia

    /** @return array<int, string> Ścieżki wszystkich plików spotu: zdjęcia głównego i galerii */
    public function findImagePaths(int $spotId, ?string $coverPath): array;

    /** @param array<int, string> $imagePaths */
    public function saveAdditionalImages(int $spotId, array $imagePaths, int $authorUserId): void;

    /** @return array<int, array{path:string, author_name:?string, image_id:?int, contributor_user_id:?int, is_cover:bool}> */
    public function findGalleryImages(Spot $spot): array;

    /** @return array<int, array{id:int, path:string, status:string, author_name:?string}> */
    public function findOwnUnpublishedImages(int $spotId, int $userId): array;

    public function countOwnImages(int $spotId, int $userId): int;

    /**
     * Dodaje zdjęcia użytkownika do galerii spotu.
     *
     * @param array<int, string> $imagePaths
     *
     * @return array<int, int> Identyfikatory dodanych zdjęć
     *
     * @throws \DomainException Gdy spot nie przyjmuje zdjęć albo użytkownik przekroczyłby limit 5 zdjęć
     */
    public function addImageContribution(int $spotId, int $userId, array $imagePaths, string $status): array;

    /** @return array<int, array{id:int, spot_id:int, image_path:string, spot_title:string, contributor_user_id:?int, contributor_name:?string}> */
    public function findPendingImageContributions(?int $excludeUserId = null): array;

    /** @return array<int, array{spot:Spot, images:array<int, array{id:int, image_path:string, contributor_user_id:?int, contributor_name:?string}>}> */
    public function findPendingImageContributionGroups(?int $excludeUserId = null): array;

    /** @return array{id:int, spot_id:int, image_path:string, spot_title:string, contributor_user_id:?int, contributor_name:?string}|null */
    public function findPendingImageContribution(int $imageId): ?array;

    /** @return array{contributor_user_id:?int, spot_id:int}|null null, gdy zdjęcie nie czeka już na moderację */
    public function moderateImageContribution(int $imageId, bool $approve): ?array;

    /** @return array{spot_id:int, image_path:string}|null */
    public function deleteOwnImage(int $imageId, int $userId): ?array;

    /** @return array{spot_id:int, image_path:string}|null */
    public function deleteOwnCoverImage(int $spotId, int $userId): ?array;

    /**
     * @param string $photoKey 'cover' dla zdjęcia głównego albo identyfikator zdjęcia z galerii
     *
     * @return array{spot_id:int, image_path:string, author_id:?int}|null
     */
    public function deletePhotoForModeration(int $spotId, string $photoKey): ?array;

    /** @return array{spot_id:int, author_id:?int}|null */
    public function findPhotoOwnership(int $spotId, string $photoKey): ?array;

    /** Usuwa zdjęcie wskazane w zgłoszeniu i zwraca ścieżkę jego pliku. */
    public function deleteReportedPhoto(int $spotId, string $photoKey): ?string;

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
