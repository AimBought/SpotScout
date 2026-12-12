<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\MailMessage;
use App\DTO\SmtpSettings;
use App\Service\SmtpMailTransport;
use ErrorException;
use PHPMailer\PHPMailer\SMTP;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Wysyłka przez PHPMailer. Klasę połączenia (SMTP) zastępuje atrapa, więc test sprawdza prawdziwą bibliotekę
 * razem z ustawieniami transportu, ale nie łączy się z żadnym serwerem.
 */
final class SmtpMailTransportTest extends TestCase
{
    private const PASSWORD = 'haslo-smtp-123';

    public function testMessageIsSentInHtmlAndPlainTextFromTheConfiguredAddress(): void
    {
        $connection = $this->createMock(SMTP::class);
        $connection->expects(self::once())->method('connect')->with('mailpit', 1025)->willReturn(true);
        $connection->expects(self::once())->method('mail')->with('noreply@spotscout.test')->willReturn(true);
        $connection->expects(self::once())->method('recipient')->with('ola@example.com')->willReturn(true);
        $connection->expects(self::never())->method('authenticate');
        $connection->expects(self::never())->method('startTLS');
        $sent = '';
        $connection->expects(self::once())->method('data')
            ->willReturnCallback(static function (string $data) use (&$sent): bool {
                $sent = $data;

                return true;
            });

        (new SmtpMailTransport(self::settings(), $connection))->send(self::message());

        self::assertStringContainsString('From: SpotScout <noreply@spotscout.test>', $sent);
        self::assertStringContainsString('To: ola@example.com', $sent);
        self::assertStringContainsString('Auto-Submitted: auto-generated', $sent);
        self::assertMatchesRegularExpression('/^Date: .+$/m', $sent);
        self::assertMatchesRegularExpression('/^Message-ID: <[^>]+@spotscout\.test>/m', $sent);
        self::assertStringNotContainsString('X-Mailer', $sent);
        $decoded = quoted_printable_decode($sent);
        self::assertStringContainsString('Content-Type: text/plain; charset=utf-8', $decoded);
        self::assertStringContainsString('Cześć, Zażółć!', $decoded);
        self::assertStringContainsString('Content-Type: text/html; charset=utf-8', $decoded);
        self::assertStringContainsString('<p>Cześć, <b>Zażółć</b>!</p>', $decoded);
    }

    public function testStartTlsIsNegotiatedBeforeLogin(): void
    {
        $steps = [];
        $connection = $this->createMock(SMTP::class);
        $connection->expects(self::once())->method('connect')->with('smtp.example.com', 587)->willReturn(true);
        $connection->expects(self::once())->method('startTLS')
            ->willReturnCallback(static function () use (&$steps): bool {
                $steps[] = 'starttls';

                return true;
            });
        $connection->expects(self::once())->method('authenticate')->with('spotscout', self::PASSWORD)
            ->willReturnCallback(static function () use (&$steps): bool {
                $steps[] = 'login';

                return true;
            });
        $connection->method('mail')->willReturn(true);
        $connection->method('recipient')->willReturn(true);
        $connection->expects(self::once())->method('data')->willReturn(true);

        (new SmtpMailTransport(self::securedSettings('starttls', 587), $connection))->send(self::message());

        self::assertSame(['starttls', 'login'], $steps);
    }

    public function testTlsConnectionIsEncryptedFromTheStart(): void
    {
        $connection = $this->createMock(SMTP::class);
        $connection->expects(self::once())->method('connect')->with('ssl://smtp.example.com', 465)->willReturn(true);
        $connection->expects(self::never())->method('startTLS');
        $connection->method('authenticate')->willReturn(true);
        $connection->method('mail')->willReturn(true);
        $connection->method('recipient')->willReturn(true);
        $connection->expects(self::once())->method('data')->willReturn(true);

        (new SmtpMailTransport(self::securedSettings('tls', 465), $connection))->send(self::message());
    }

    /** @param array<string, bool> $results Wyniki kolejnych kroków rozmowy z serwerem */
    #[DataProvider('serverFailureProvider')]
    public function testServerFailureIsReportedWithoutThePassword(array $results, string $reason): void
    {
        $connection = $this->createStub(SMTP::class);
        foreach ($results as $method => $result) {
            $connection->method($method)->willReturn($result);
        }
        $connection->method('getError')->willReturn(
            ['error' => $reason, 'detail' => 'opis serwera', 'smtp_code' => '', 'smtp_code_ex' => ''],
        );

        try {
            (new SmtpMailTransport(self::securedSettings('starttls', 587), $connection))->send(self::message());
            self::fail('Oczekiwano RuntimeException');
        } catch (RuntimeException $exception) {
            self::assertStringStartsWith('Błąd wysyłki SMTP: ', $exception->getMessage());
            self::assertStringContainsString('opis serwera', $exception->getMessage());
            self::assertStringNotContainsString(self::PASSWORD, (string) $exception);
        }
    }

    /** @return iterable<string, array{array<string, bool>, string}> */
    public static function serverFailureProvider(): iterable
    {
        $encrypted = ['connect' => true, 'startTLS' => true];
        $loggedIn = $encrypted + ['authenticate' => true];
        yield 'serwer niedostępny' => [['connect' => false], 'Failed to connect to server'];
        yield 'serwer bez STARTTLS' => [['connect' => true, 'startTLS' => false], 'STARTTLS not supported'];
        yield 'złe dane logowania' => [$encrypted + ['authenticate' => false], 'Authentication failed'];
        yield 'odrzucony nadawca' => [$loggedIn + ['mail' => false], 'MAIL FROM command failed'];
        yield 'odrzucony odbiorca' => [$loggedIn + ['mail' => true, 'recipient' => false], 'RCPT TO command failed'];
    }

    public function testPhpWarningInsideTheLibraryIsReportedAsASendingError(): void
    {
        $connection = $this->createStub(SMTP::class);
        $connection->method('connect')->willThrowException(new ErrorException('Broken pipe'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Błąd wysyłki SMTP: Broken pipe');

        (new SmtpMailTransport(self::settings(), $connection))->send(self::message());
    }

    public function testMultiLineServerErrorBecomesASingleLogLine(): void
    {
        $connection = $this->createStub(SMTP::class);
        $connection->method('connect')->willThrowException(
            new ErrorException("SSL operation failed.\r\nOpenSSL Error messages:\nverify failed\n"),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches(
            '/^Błąd wysyłki SMTP: SSL operation failed\. OpenSSL Error messages: verify failed$/D',
        );

        (new SmtpMailTransport(self::settings(), $connection))->send(self::message());
    }

    public function testInvalidRecipientIsRejectedBeforeConnecting(): void
    {
        $connection = $this->createMock(SMTP::class);
        $connection->expects(self::never())->method('connect');

        $this->expectException(RuntimeException::class);

        (new SmtpMailTransport(self::settings(), $connection))->send(self::message("ola@example.com\r\nBcc: x@y.pl"));
    }

    public function testWaitingForTheServerIsLimitedToTenSeconds(): void
    {
        $connection = $this->createMock(SMTP::class);
        $connection->expects(self::once())->method('setTimeout')->with(10);
        $connection->method('connect')->willReturn(false);
        $connection->method('getError')->willReturn(
            ['error' => 'timed out', 'detail' => '', 'smtp_code' => '', 'smtp_code_ex' => ''],
        );

        try {
            (new SmtpMailTransport(self::settings(), $connection))->send(self::message());
            self::fail('Oczekiwano RuntimeException');
        } catch (RuntimeException) {
            self::assertSame(10, $connection->Timelimit);
        }
    }

    private static function message(string $recipient = 'ola@example.com'): MailMessage
    {
        return new MailMessage($recipient, 'Temat', '<p>Cześć, <b>Zażółć</b>!</p>', 'Cześć, Zażółć!');
    }

    /** Ustawienia jak dla Mailpit: bez szyfrowania i logowania. */
    private static function settings(): SmtpSettings
    {
        return new SmtpSettings('mailpit', 1025, 'none', '', '', 'noreply@spotscout.test', 'SpotScout');
    }

    private static function securedSettings(string $encryption, int $port): SmtpSettings
    {
        return new SmtpSettings(
            'smtp.example.com',
            $port,
            $encryption,
            'spotscout',
            self::PASSWORD,
            'noreply@spotscout.test',
            'SpotScout',
        );
    }
}
