<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/** Wysyłka wiadomości e-mail do użytkowników. */
interface MailerInterface
{
    /** @throws RuntimeException Gdy adres jest nieprawidłowy albo serwer pocztowy odrzuci wiadomość */
    public function sendWelcomeEmail(string $to, string $fullName): void;
}
