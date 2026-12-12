<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\MailMessage;
use App\DTO\SmtpSettings;
use ErrorException;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use RuntimeException;

/**
 * Wysyłka przez SMTP biblioteką PHPMailer. Lokalnie serwerem jest Mailpit, a inny serwer
 * (z logowaniem i szyfrowaniem) wystarczy podać w zmiennych środowiskowych MAIL_*.
 */
final class SmtpMailTransport implements MailTransportInterface
{
    /**
     * Limit czekania na połączenie i na każdą odpowiedź serwera. Użytkownik czeka na wynik rejestracji,
     * a domyślny limit PHPMailera to 300 sekund.
     */
    private const TIMEOUT_SECONDS = 10;

    /** @param ?SMTP $connection Połączenie z serwerem; null: PHPMailer tworzy własne (test podaje atrapę) */
    public function __construct(
        private readonly SmtpSettings $settings,
        private readonly ?SMTP $connection = null,
    ) {
    }

    public function send(MailMessage $message): void
    {
        try {
            $mailer = $this->configuredMailer();
            $mailer->addAddress($message->recipient);
            $mailer->isHTML();
            $mailer->Subject = $message->subject;
            $mailer->Body = $message->htmlBody;
            $mailer->AltBody = $message->textBody;
            $mailer->send();
        } catch (MailerException | ErrorException $exception) {
            // ErrorException: ostrzeżenie PHP z wnętrza biblioteki, które ErrorHandler zamienia na wyjątek.
            // Dla wywołującego to zwykły błąd wysyłki, jak odmowa serwera.
            // Odpowiedź serwera i błędy OpenSSL bywają wieloliniowe, a wpis w logu ma zostać jedną linią.
            $reason = trim((string) preg_replace('/\s+/', ' ', $exception->getMessage()));

            throw new RuntimeException('Błąd wysyłki SMTP: ' . $reason, 0, $exception);
        }
    }

    /** @throws MailerException */
    private function configuredMailer(): PHPMailer
    {
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        if ($this->connection !== null) {
            $mailer->setSMTPInstance($this->connection);
        }
        $mailer->Host = $this->settings->host;
        $mailer->Port = $this->settings->port;
        $mailer->SMTPSecure = $this->phpMailerEncryption();
        // O szyfrowaniu decyduje wyłącznie MAIL_ENCRYPTION, a nie to, co zaproponuje serwer.
        $mailer->SMTPAutoTLS = false;
        $mailer->SMTPAuth = $this->settings->usesAuthentication();
        $mailer->Username = $this->settings->username;
        $mailer->Password = $this->settings->password;
        $mailer->Timeout = self::TIMEOUT_SECONDS;
        $mailer->getSMTPInstance()->Timelimit = self::TIMEOUT_SECONDS;

        $mailer->Hostname = $this->settings->senderDomain();
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->Encoding = PHPMailer::ENCODING_QUOTED_PRINTABLE;
        // Spacja wyłącza nagłówek X-Mailer z nazwą i wersją biblioteki.
        $mailer->XMailer = ' ';
        $mailer->addCustomHeader('Auto-Submitted', 'auto-generated');
        $mailer->setFrom($this->settings->fromAddress, $this->settings->fromName);

        return $mailer;
    }

    /**
     * Metoda, a nie stała klasy: wartości stałej PHP wylicza przy tworzeniu obiektu, więc biblioteka
     * ładowałaby się przy każdym żądaniu, a nie tylko przy wysyłce.
     */
    private function phpMailerEncryption(): string
    {
        return match ($this->settings->encryption) {
            SmtpSettings::ENCRYPTION_STARTTLS => PHPMailer::ENCRYPTION_STARTTLS,
            SmtpSettings::ENCRYPTION_TLS => PHPMailer::ENCRYPTION_SMTPS,
            default => '',
        };
    }
}
