<?php

declare(strict_types=1);

namespace App\Model;

use App\I18n\Message;
use DateTimeImmutable;

/**
 * Powiadomienie dla użytkownika. Treść jest kluczem tłumaczenia z parametrami (Message),
 * więc wyświetla się w języku osoby, która je czyta.
 */
final class Notification
{
    public function __construct(
        private int $id,
        private int $userId,
        private Message $message,
        private bool $isRead,
        private DateTimeImmutable $createdAt,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }
    public function getUserId(): int
    {
        return $this->userId;
    }
    public function getMessage(): Message
    {
        return $this->message;
    }
    public function isRead(): bool
    {
        return $this->isRead;
    }
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
