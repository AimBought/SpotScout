<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/** Wysyłka wiadomości e-mail do użytkowników. */
interface MailerInterface
{
    /** @throws RuntimeException Gdy adres jest nieprawidłowy albo serwer pocztowy odrzuci wiadomość */
    public function sendWelcomeEmail(string $to, string $fullName): void;

    /**
     * Informuje właściciela adresu, że ktoś próbował założyć konto na adres, który już ma konto.
     * Rejestracja nie pokazuje tego na stronie, żeby nie zdradzać, czy konto istnieje.
     *
     * @throws RuntimeException Gdy adres jest nieprawidłowy albo serwer pocztowy odrzuci wiadomość
     */
    public function sendAccountExistsEmail(string $to): void;
}
