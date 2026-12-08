<?php

declare(strict_types=1);

namespace App\Repository;

use App\I18n\Message;
use App\Model\Notification;
use DateTimeImmutable;

/**
 * Powiadomienia zapisują klucz tekstu z katalogu tłumaczeń i parametry (kolumny message_key
 * i message_params), a nie gotowe zdanie, więc każdy czyta je w swoim języku.
 */
final class NotificationRepository extends Repository implements NotificationRepositoryInterface
{
    public function create(int $userId, Message $message): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message_key, message_params) '
            . 'VALUES (:user_id, :message_key, CAST(:message_params AS jsonb)) RETURNING id',
        );
        $statement->execute(['user_id' => $userId] + self::messageColumns($message));

        return (int) $statement->fetchColumn();
    }

    public function notifyModeratorsAboutPendingSpot(int $spotId, string $title, int $authorId): void
    {
        $this->notifyStaffExcept(
            new Message('notification.pending_spot', ['title' => $title, 'id' => $spotId]),
            $authorId,
        );
    }

    public function notifyAdmins(Message $message): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message_key, message_params) '
            . 'SELECT id, :message_key, CAST(:message_params AS jsonb) FROM users WHERE role = \'admin\'',
        );
        $statement->execute(self::messageColumns($message));
    }

    public function notifyModeratorsAboutReport(int $reportId, string $spotTitle, int $reporterId): void
    {
        $this->notifyStaffExcept(
            new Message('notification.pending_report', ['title' => $spotTitle, 'id' => $reportId]),
            $reporterId,
        );
    }

    public function notifyModeratorsAboutPendingImage(int $imageId, string $spotTitle, int $contributorId): void
    {
        $this->notifyStaffExcept(
            new Message('notification.pending_photo', ['title' => $spotTitle, 'id' => $imageId]),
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
     * (autora spotu, autora zdjęcia, zgłaszającego). To samo powiadomienie (klucz i parametry)
     * nie trafia do nikogo drugi raz.
     */
    private function notifyStaffExcept(Message $message, int $excludedUserId): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO notifications (user_id, message_key, message_params) '
            . 'SELECT u.id, :message_key, CAST(:message_params AS jsonb) FROM users u '
            . 'WHERE u.role IN (\'moderator\', \'admin\') AND u.id <> :excluded_user_id '
            . 'AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.user_id = u.id '
            . 'AND n.message_key = :key_check AND n.message_params = CAST(:params_check AS jsonb))',
        );
        $columns = self::messageColumns($message);
        $statement->execute($columns + [
            'key_check' => $columns['message_key'],
            'params_check' => $columns['message_params'],
            'excluded_user_id' => $excludedUserId,
        ]);
    }

    /**
     * Wartości kolumn message_key i message_params. Parametry są zawsze obiektem JSON, także puste ({}).
     *
     * @return array{message_key: string, message_params: string}
     */
    private static function messageColumns(Message $message): array
    {
        return [
            'message_key' => $message->key,
            'message_params' => json_encode((object) $message->params, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * Powiadomienia użytkownika od najnowszych, wszystkie albo tylko nieprzeczytane.
     *
     * @return array<int, Notification>
     */
    private function findByUserId(int $userId, bool $unreadOnly): array
    {
        $statement = $this->database->prepare(
            'SELECT id, user_id, message_key, message_params, is_read, created_at FROM notifications '
            . 'WHERE user_id = :user_id AND (is_read = FALSE OR CAST(:include_read AS boolean)) '
            . 'ORDER BY created_at DESC, id DESC',
        );
        $statement->execute(['user_id' => $userId, 'include_read' => $unreadOnly ? 'false' : 'true']);

        return array_map(static fn (array $row): Notification => new Notification(
            (int) $row['id'],
            (int) $row['user_id'],
            new Message((string) $row['message_key'], self::decodeParams((string) $row['message_params'])),
            in_array($row['is_read'], [true, 1, '1', 't'], true),
            new DateTimeImmutable((string) $row['created_at']),
        ), $statement->fetchAll());
    }

    /** @return array<string, string|int> */
    private static function decodeParams(string $json): array
    {
        $params = json_decode($json, true, 4, JSON_THROW_ON_ERROR);

        return is_array($params) ? array_filter($params, static fn (mixed $value): bool => is_scalar($value)) : [];
    }
}
