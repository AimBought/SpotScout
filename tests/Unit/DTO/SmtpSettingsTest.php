<?php

declare(strict_types=1);

namespace App\Tests\Unit\DTO;

use App\DTO\SmtpSettings;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Sprawdzanie danych serwera pocztowego ze zmiennych środowiskowych MAIL_*. */
final class SmtpSettingsTest extends TestCase
{
    private const VALID = [
        'host' => 'smtp.example.com',
        'port' => 587,
        'encryption' => 'starttls',
        'username' => 'spotscout',
        'password' => 'haslo-smtp-123',
        'fromAddress' => 'noreply@spotscout.test',
        'fromName' => 'SpotScout',
    ];

    /** @param array<string, string> $changes */
    #[DataProvider('validSettingsProvider')]
    public function testValidSettingsAreAccepted(array $changes, bool $usesAuthentication): void
    {
        $settings = new SmtpSettings(...array_replace(self::VALID, $changes));

        self::assertSame($usesAuthentication, $settings->usesAuthentication());
        self::assertSame('spotscout.test', $settings->senderDomain());
    }

    /** @return iterable<string, array{array<string, string>, bool}> */
    public static function validSettingsProvider(): iterable
    {
        $anonymous = ['username' => '', 'password' => ''];
        yield 'zewnętrzny serwer: STARTTLS i logowanie' => [[], true];
        yield 'zewnętrzny serwer: TLS i logowanie' => [['encryption' => 'tls'], true];
        yield 'Mailpit: bez szyfrowania i logowania' => [
            ['host' => 'mailpit', 'encryption' => 'none'] + $anonymous,
            false,
        ];
        yield 'adres IP serwera' => [['host' => '192.0.2.10'] + $anonymous, false];
    }

    /** @param array<string, string> $changes */
    #[DataProvider('invalidSettingsProvider')]
    public function testInvalidSettingsAreRejectedWithTheVariableNameAndWithoutThePassword(
        array $changes,
        string $variable,
    ): void {
        try {
            new SmtpSettings(...array_replace(self::VALID, $changes));
            self::fail('Oczekiwano InvalidArgumentException');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString($variable, $exception->getMessage());
            self::assertStringNotContainsString(self::VALID['password'], (string) $exception);
        }
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function invalidSettingsProvider(): iterable
    {
        yield 'protokół w nazwie serwera' => [['host' => 'tls://smtp.example.com'], 'MAIL_HOST'];
        yield 'port w nazwie serwera' => [['host' => 'smtp.example.com:587'], 'MAIL_HOST'];
        yield 'lista serwerów' => [['host' => 'a.example.com;b.example.com'], 'MAIL_HOST'];
        yield 'nieznane szyfrowanie' => [['encryption' => 'ssl'], 'MAIL_ENCRYPTION'];
        yield 'login bez hasła' => [['password' => ''], 'MAIL_PASSWORD'];
        yield 'hasło bez loginu' => [['username' => ''], 'MAIL_USERNAME'];
        yield 'logowanie bez szyfrowania' => [['encryption' => 'none'], 'MAIL_ENCRYPTION'];
        yield 'nieprawidłowy adres nadawcy' => [['fromAddress' => 'SpotScout'], 'MAIL_FROM_ADDRESS'];
    }
}
