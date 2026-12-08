<?php

declare(strict_types=1);

namespace App\Repository;

use App\I18n\Message;
use App\Model\Notification;

/** Powiadomienia wyświetlane użytkownikom w aplikacji, zapisane jako klucz tłumaczenia z parametrami. */
interface NotificationRepositoryInterface
{
    public function create(int $userId, Message $message): int;

    public function notifyAdmins(Message $message): void;

    /** Powiadamia moderatorów i administratorów (poza autorem) o spocie czekającym na moderację. */
    public function notifyModeratorsAboutPendingSpot(int $spotId, string $title, int $authorId): void;

    /** Powiadamia moderatorów i administratorów (poza zgłaszającym) o nowym zgłoszeniu. */
    public function notifyModeratorsAboutReport(int $reportId, string $spotTitle, int $reporterId): void;

    /** Powiadamia moderatorów i administratorów (poza autorem zdjęcia) o zdjęciu czekającym na moderację. */
    public function notifyModeratorsAboutPendingImage(int $imageId, string $spotTitle, int $contributorId): void;

    /** @return array<int, Notification> */
    public function findUnreadByUserId(int $userId): array;

    /** @return array<int, Notification> */
    public function findAllByUserId(int $userId): array;

    public function countUnreadByUserId(int $userId): int;

    /**
     * Oznacza powiadomienie jako przeczytane, o ile należy do użytkownika.
     *
     * @return bool true, gdy powiadomienie było nieprzeczytane i zostało oznaczone
     */
    public function markAsRead(int $notificationId, int $userId): bool;
}
