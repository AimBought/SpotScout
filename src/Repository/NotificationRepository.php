<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Notification;
use DateTimeImmutable;

final class NotificationRepository extends Repository implements NotificationRepositoryInterface
{
    public function create(int $userId, string $message): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message) VALUES (:user_id, :message) RETURNING id',
        );
        $statement->execute(['user_id' => $userId, 'message' => $message]);

        return (int) $statement->fetchColumn();
    }

    public function notifyModeratorsAboutPendingSpot(int $spotId, string $title, int $authorId): void
    {
        $this->notifyStaffExcept('New spot "' . $title . '" is awaiting moderation. (#' . $spotId . ')', $authorId);
    }

    public function notifyAdmins(string $message): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message) SELECT id, :message FROM users WHERE role = \'admin\'',
        );
        $statement->execute(['message' => $message]);
    }

    public function notifyModeratorsAboutReport(int $reportId, string $spotTitle, int $reporterId): void
    {
        $this->notifyStaffExcept(
            'New report for spot "' . $spotTitle . '" is awaiting moderation. (#' . $reportId . ')',
            $reporterId,
        );
    }

    public function notifyModeratorsAboutPendingImage(int $imageId, string $spotTitle, int $contributorId): void
    {
        $this->notifyStaffExcept(
            'New photo for "' . $spotTitle . '" is awaiting moderation. (#' . $imageId . ')',
            $contributorId,
        );
    }

    /** @return array<int, Notification> */
    public function findUnreadByUserId(int $userId): array
    {
        return $this->findByUserId($userId, true);
    }

    /** @return array<int, Notification> */
    public function findAllByUserId(int $userId): array
    {
        return $this->findByUserId($userId, false);
    }

    public function countUnreadByUserId(int $userId): int
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = FALSE',
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    public function markAsRead(int $notificationId, int $userId): bool
    {
        $statement = $this->database->prepare(
            'UPDATE notifications SET is_read = TRUE WHERE id = :id AND user_id = :user_id AND is_read = FALSE',
        );
        $statement->execute(['id' => $notificationId, 'user_id' => $userId]);

        return $statement->rowCount() > 0;
    }

    /**
     * Powiadamia moderatorów i administratorów oprócz osoby, która spowodowała zdarzenie
     * (autora spotu, autora zdjęcia, zgłaszającego). Ta sama wiadomość nie trafia do nikogo drugi raz.
     */
    private function notifyStaffExcept(string $message, int $excludedUserId): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message) '
            . 'SELECT u.id, :message_insert FROM users u '
            . 'WHERE u.role IN (\'moderator\', \'admin\') AND u.id <> :excluded_user_id '
            . 'AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.user_id = u.id AND n.message = :message_check)',
        );
        $statement->execute([
            'message_insert' => $message,
            'message_check' => $message,
            'excluded_user_id' => $excludedUserId,
        ]);
    }

    /**
     * Powiadomienia użytkownika od najnowszych, wszystkie albo tylko nieprzeczytane.
     *
     * @return array<int, Notification>
     */
    private function findByUserId(int $userId, bool $unreadOnly): array
    {
        $statement = $this->database->prepare(
            'SELECT id, user_id, message, is_read, created_at FROM notifications '
            . 'WHERE user_id = :user_id AND (is_read = FALSE OR CAST(:include_read AS boolean)) '
            . 'ORDER BY created_at DESC, id DESC',
        );
        $statement->execute(['user_id' => $userId, 'include_read' => $unreadOnly ? 'false' : 'true']);

        return array_map(static fn (array $row): Notification => new Notification(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['message'],
            in_array($row['is_read'], [true, 1, '1', 't'], true),
            new DateTimeImmutable((string) $row['created_at']),
        ), $statement->fetchAll());
    }
}
