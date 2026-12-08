<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\SpotInputDTO;
use App\Exception\UserFacingException;
use App\I18n\Message;
use App\Model\Spot;
use App\Model\User;
use App\Repository\NotificationRepositoryInterface;
use App\Repository\ReportRepositoryInterface;
use App\Repository\SpotRepositoryInterface;
use InvalidArgumentException;

/**
 * Reguły biznesowe spotów: kto publikuje od razu, a kto czeka na moderację, kogo powiadomić
 * i kiedy usunąć pliki zdjęć.
 *
 * Serwis nie zna HTTP ani sesji. Kontroler sprawdza uprawnienia i dane wejściowe,
 * a następnie przekazuje tu gotowe wartości.
 */
final class SpotService
{
    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        private readonly NotificationRepositoryInterface $notifications,
        private readonly ReportRepositoryInterface $reports,
        private readonly ImageStorageInterface $images,
    ) {
    }

    /**
     * Zapisuje nowy spot. Spot administratora jest publikowany od razu, pozostałe czekają na moderację.
     *
     * @param array<int, string> $categories
     * @param array<int, string> $imagePaths Zapisane zdjęcia, pierwsze staje się zdjęciem głównym
     *
     * @return bool true, gdy spot jest od razu opublikowany
     */
    public function create(
        User $author,
        string $title,
        ?string $description,
        array $categories,
        float $latitude,
        float $longitude,
        array $imagePaths,
    ): bool {
        if ($imagePaths === []) {
            throw new InvalidArgumentException('Spot wymaga co najmniej jednego zdjęcia.');
        }

        $status = $author->isAdmin() ? Spot::STATUS_APPROVED : Spot::STATUS_PENDING;
        $spotId = $this->spots->save(new SpotInputDTO(
            $title,
            $status,
            $latitude,
            $longitude,
            $categories,
            $imagePaths[0],
            $author->getId(),
            $description,
        ));
        $this->spots->saveAdditionalImages($spotId, array_slice($imagePaths, 1), $author->getId());

        if ($status === Spot::STATUS_PENDING) {
            $this->notifications->notifyModeratorsAboutPendingSpot($spotId, $title, $author->getId());
        }

        return $status === Spot::STATUS_APPROVED;
    }

    /**
     * Dodaje zdjęcia do galerii spotu. Zdjęcia administratora są publikowane od razu,
     * pozostałe czekają na moderację.
     *
     * @param array<int, string> $imagePaths
     *
     * @return bool true, gdy zdjęcia są od razu opublikowane
     *
     * @throws UserFacingException Gdy spot nie przyjmuje zdjęć albo przekroczono limit (zapisane pliki są usuwane)
     */
    public function contributeImages(Spot $spot, User $contributor, array $imagePaths): bool
    {
        $status = $contributor->isAdmin() ? Spot::STATUS_APPROVED : Spot::STATUS_PENDING;
        try {
            $imageIds = $this->spots->addImageContribution($spot->getId(), $contributor->getId(), $imagePaths, $status);
        } catch (UserFacingException $exception) {
            $this->images->deleteAll($imagePaths);
            throw $exception;
        }

        if ($status === Spot::STATUS_PENDING) {
            foreach ($imageIds as $imageId) {
                $this->notifications->notifyModeratorsAboutPendingImage(
                    $imageId,
                    $spot->getTitle(),
                    $contributor->getId(),
                );
            }
        }

        return $status === Spot::STATUS_APPROVED;
    }

    /**
     * Zapisuje nazwę, opis, kategorie i lokalizację. Gdy cudzy spot edytuje moderacja,
     * autor dostaje powiadomienie z powodem.
     *
     * @param array<int, string> $categories
     *
     * @return bool false, gdy spot w międzyczasie zniknął
     */
    public function updateMetadata(
        Spot $spot,
        User $editor,
        string $title,
        ?string $description,
        array $categories,
        float $latitude,
        float $longitude,
        string $reason,
    ): bool {
        if (!$this->spots->updateMetadata($spot->getId(), $title, $description, $categories, $latitude, $longitude)) {
            return false;
        }

        $ownerId = $spot->getUserId();
        if ($ownerId !== null && $ownerId !== $editor->getId() && $editor->isStaff()) {
            $this->notifications->create(
                $ownerId,
                new Message('notification.spot_updated_by_moderation', ['title' => $title, 'reason' => $reason]),
            );
        }

        return true;
    }

    /**
     * Usuwa zdjęcie główne ('cover') albo zdjęcie z galerii razem z plikiem. Jeśli zdjęcie dodał
     * ktoś inny, jego autor dostaje powiadomienie.
     *
     * @param string $reason Powód podany przez moderację (pusty, gdy niewymagany)
     *
     * @return bool false, gdy zdjęcie zostało już usunięte
     */
    public function deletePhoto(Spot $spot, string $photoKey, User $actor, string $reason = ''): bool
    {
        $deleted = $this->spots->deletePublishedPhoto($spot->getId(), $photoKey);
        if ($deleted === null) {
            return false;
        }
        $this->images->delete($deleted->getImagePath());

        $authorId = $deleted->getAuthorId();
        if ($authorId !== null && $authorId !== $actor->getId()) {
            $message = match (true) {
                $reason !== '' => new Message(
                    'notification.photo_deleted_with_reason',
                    ['title' => $spot->getTitle(), 'reason' => $reason],
                ),
                $actor->isStaff() => new Message(
                    'notification.photo_deleted_by_moderation',
                    ['title' => $spot->getTitle()],
                ),
                default => new Message('notification.photo_deleted', ['title' => $spot->getTitle()]),
            };
            $this->notifications->create($authorId, $message);
        }

        return true;
    }

    /**
     * Usuwa zdjęcie z galerii dodane przez użytkownika.
     *
     * @return int|null Identyfikator spotu albo null, gdy zdjęcie nie istnieje lub nie należy do użytkownika
     */
    public function deleteOwnImage(User $user, int $imageId): ?int
    {
        $deleted = $this->spots->deleteOwnImage($imageId, $user->getId());
        if ($deleted === null) {
            return null;
        }
        $this->images->delete($deleted->getImagePath());

        return $deleted->getSpotId();
    }

    /**
     * Usuwa zdjęcie główne z własnego spotu użytkownika.
     *
     * @return bool false, gdy spot nie należy do użytkownika albo nie ma zdjęcia głównego
     */
    public function deleteOwnCoverImage(User $user, int $spotId): bool
    {
        $deleted = $this->spots->deleteOwnCoverImage($spotId, $user->getId());
        if ($deleted === null) {
            return false;
        }
        $this->images->delete($deleted->getImagePath());

        return true;
    }

    /** Moderator nie usuwa cudzego spotu sam, tylko przekazuje go administratorowi z powodem. */
    public function requestDeletion(Spot $spot, User $moderator, string $reason): void
    {
        $this->reports->createEscalatedDelete($spot->getId(), $moderator->getId(), $reason);
        $this->notifications->notifyAdmins(
            new Message('notification.spot_flagged_for_deletion', ['title' => $spot->getTitle(), 'reason' => $reason]),
        );
    }

    /**
     * Usuwa spot razem z plikami zdjęć. Gdy usuwa go ktoś inny niż autor (administrator),
     * autor dostaje powiadomienie z powodem.
     *
     * @return bool false, gdy spot został już usunięty
     */
    public function delete(Spot $spot, User $actor, string $reason = ''): bool
    {
        $imagePaths = $this->spots->findImagePaths($spot->getId(), $spot->getImagePath());

        if ($spot->isOwnedBy($actor->getId())) {
            if (!$this->spots->deleteOwnedByUser($spot->getId(), $actor->getId())) {
                return false;
            }
        } else {
            $this->spots->delete($spot->getId());
            if ($spot->getUserId() !== null) {
                $this->notifications->create(
                    $spot->getUserId(),
                    new Message(
                        'notification.spot_deleted_by_admin',
                        ['title' => $spot->getTitle(), 'reason' => $reason],
                    ),
                );
            }
        }

        $this->images->deleteAll($imagePaths);

        return true;
    }

    /**
     * Zapisuje zgłoszenie użytkownika (kategoria, lokalizacja, zdjęcia albo usunięcie) i powiadamia moderację.
     *
     * @param array<int, string> $proposedPhotoKeys
     */
    public function report(
        Spot $spot,
        User $reporter,
        string $type,
        string $description,
        ?float $proposedLatitude,
        ?float $proposedLongitude,
        array $proposedPhotoKeys,
    ): void {
        $reportId = $this->reports->create(
            $spot->getId(),
            $reporter->getId(),
            $type,
            $description,
            $proposedLatitude,
            $proposedLongitude,
            $proposedPhotoKeys,
        );
        $this->notifications->notifyModeratorsAboutReport($reportId, $spot->getTitle(), $reporter->getId());
    }
}
