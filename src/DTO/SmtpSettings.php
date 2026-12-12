<?php

declare(strict_types=1);

namespace App\DTO;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Dane serwera pocztowego ze zmiennych środowiskowych MAIL_* (config.php). Błędna wartość kończy się
 * wyjątkiem z nazwą zmiennej, a nie nieudaną wysyłką dopiero przy rejestracji użytkownika.
 */
final readonly class SmtpSettings
{
    public const ENCRYPTION_NONE = 'none';
    /** Połączenie zaczyna się jawnie i przechodzi na TLS poleceniem STARTTLS (zwykle port 587). */
    public const ENCRYPTION_STARTTLS = 'starttls';
    /** Połączenie szyfrowane od początku (zwykle port 465). */
    public const ENCRYPTION_TLS = 'tls';

    private const ENCRYPTIONS = [self::ENCRYPTION_NONE, self::ENCRYPTION_STARTTLS, self::ENCRYPTION_TLS];

    /** @throws InvalidArgumentException Gdy ustawienia są nieprawidłowe */
    public function __construct(
        public string $host,
        public int $port,
        public string $encryption,
        public string $username,
        #[SensitiveParameter]
        public string $password,
        public string $fromAddress,
        public string $fromName,
    ) {
        $this->assertValid();
    }

    public function usesAuthentication(): bool
    {
        return $this->username !== '';
    }

    /** Domena nadawcy: nazwa, którą aplikacja przedstawia się serwerowi (EHLO) i podpisuje Message-ID. */
    public function senderDomain(): string
    {
        return substr($this->fromAddress, (int) strrpos($this->fromAddress, '@') + 1);
    }

    /** Komunikaty celowo nie zawierają hasła: trafiają do logu. */
    private function assertValid(): void
    {
        $hasUsername = $this->username !== '';
        $hasPassword = $this->password !== '';

        match (true) {
            // PHPMailer przyjmuje też „tls://host” i „host1;host2”, co pozwoliłoby obejść MAIL_ENCRYPTION.
            !$this->isHostName($this->host) => throw new InvalidArgumentException(
                'MAIL_HOST musi być nazwą albo adresem IP jednego serwera, bez protokołu i portu.',
            ),
            !in_array($this->encryption, self::ENCRYPTIONS, true) => throw new InvalidArgumentException(
                'MAIL_ENCRYPTION musi mieć jedną z wartości: ' . implode(', ', self::ENCRYPTIONS) . '.',
            ),
            $hasUsername !== $hasPassword => throw new InvalidArgumentException(
                'MAIL_USERNAME i MAIL_PASSWORD trzeba podać razem albo oba zostawić puste.',
            ),
            // Bez szyfrowania login i hasło szłyby przez sieć otwartym tekstem.
            $hasUsername && $this->encryption === self::ENCRYPTION_NONE => throw new InvalidArgumentException(
                'Logowanie do serwera pocztowego (MAIL_USERNAME) wymaga MAIL_ENCRYPTION=starttls albo tls.',
            ),
            filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) === false => throw new InvalidArgumentException(
                'MAIL_FROM_ADDRESS musi być poprawnym adresem e-mail.',
            ),
            default => null,
        };
    }

    private function isHostName(string $host): bool
    {
        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            || filter_var($host, FILTER_VALIDATE_IP) !== false;
    }
}
