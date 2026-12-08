<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\NotificationRepositoryInterface;

/** Dane powiadomień wyświetlanych w nagłówku każdej strony. */
final class NotificationViewDataProvider
{
    public function __construct(private NotificationRepositoryInterface $notifications)
    {
    }

    /** @return array{unreadNotifications: array, unreadNotificationCount: int} */
    public function forUser(?int $userId): array
    {
        if ($userId === null) {
            return ['unreadNotifications' => [], 'unreadNotificationCount' => 0];
        }

        return [
            'unreadNotifications' => $this->notifications->findUnreadByUserId($userId),
            'unreadNotificationCount' => $this->notifications->countUnreadByUserId($userId),
        ];
    }
}
