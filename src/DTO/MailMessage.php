<?php

declare(strict_types=1);

namespace App\DTO;

/** Gotowa wiadomość e-mail: ta sama treść w HTML i jako zwykły tekst dla programów bez HTML. */
final readonly class MailMessage
{
    public function __construct(
        public string $recipient,
        public string $subject,
        public string $htmlBody,
        public string $textBody,
    ) {
    }
}
