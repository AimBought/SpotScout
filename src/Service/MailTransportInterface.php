<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\MailMessage;
use RuntimeException;

/** Dostarczenie gotowej wiadomości do serwera pocztowego. */
interface MailTransportInterface
{
    /** @throws RuntimeException Gdy adres jest nieprawidłowy albo serwer pocztowy nie przyjmie wiadomości */
    public function send(MailMessage $message): void;
}
