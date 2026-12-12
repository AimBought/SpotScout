<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\MailMessage;
use App\I18n\Translator;
use App\Service\MailService;
use App\Service\MailTransportInterface;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Treść e-maili: odbiorca, język, link do aplikacji i zabezpieczenie danych użytkownika w HTML. */
final class MailServiceTest extends TestCase
{
    public function testWelcomeMessageGreetsTheUserAndLinksToTheLoginPage(): void
    {
        $message = $this->sentMessage(
            static fn (MailService $mail) => $mail->sendWelcomeEmail('ola@example.com', 'Ola Nowak'),
        );

        self::assertSame('ola@example.com', $message->recipient);
        self::assertSame('Witamy w SpotScout — cieszymy się, że jesteś!', $message->subject);
        foreach ([$message->textBody, $message->htmlBody] as $body) {
            self::assertStringContainsString('Cześć Ola Nowak,', $body);
            self::assertStringContainsString('Twoje konto jest gotowe', $body);
            self::assertStringContainsString('Zaloguj się do SpotScout', $body);
            self::assertStringContainsString('https://spotscout.test/login', $body);
            self::assertStringContainsString('Do zobaczenia w terenie,', $body);
        }
        self::assertStringContainsString('<html lang="pl">', $message->htmlBody);
    }

    public function testMessageUsesTheLanguageOfTheTranslator(): void
    {
        $message = $this->sentMessage(
            static fn (MailService $mail) => $mail->sendWelcomeEmail('ola@example.com', 'Ola'),
            'en',
        );

        self::assertStringContainsString('Hi Ola,', $message->textBody);
        self::assertStringContainsString('Log in to SpotScout: https://spotscout.test/login', $message->textBody);
        self::assertStringContainsString('<html lang="en">', $message->htmlBody);
    }

    public function testAccountExistsMessageDoesNotWelcomeANewUser(): void
    {
        $message = $this->sentMessage(
            static fn (MailService $mail) => $mail->sendAccountExistsEmail('ola@example.com'),
        );

        self::assertSame('ola@example.com', $message->recipient);
        self::assertSame('SpotScout: próba rejestracji na Twój adres e-mail', $message->subject);
        self::assertStringContainsString('Konto z tym adresem już istnieje', $message->textBody);
        self::assertStringNotContainsString('Witamy', $message->textBody . $message->htmlBody);
    }

    public function testUserNameCannotAddHtmlToTheMessage(): void
    {
        $message = $this->sentMessage(
            static fn (MailService $mail) => $mail->sendWelcomeEmail('ola@example.com', '<a href="//zly.test">X</a>'),
        );

        self::assertStringNotContainsString('<a href="//zly.test">', $message->htmlBody);
        self::assertStringContainsString('&lt;a href=&quot;//zly.test&quot;&gt;X&lt;/a&gt;', $message->htmlBody);
    }

    public function testTrailingSlashInTheAppUrlDoesNotBreakTheLink(): void
    {
        $message = $this->sentMessage(
            static fn (MailService $mail) => $mail->sendAccountExistsEmail('ola@example.com'),
            'pl',
            'https://spotscout.test/',
        );

        self::assertStringContainsString('href="https://spotscout.test/login"', $message->htmlBody);
    }

    public function testSendingErrorReachesTheCaller(): void
    {
        $transport = $this->createStub(MailTransportInterface::class);
        $transport->method('send')->willThrowException(new RuntimeException('Serwer niedostępny'));
        $mail = new MailService(Translator::forLocale('pl'), $transport, 'https://spotscout.test');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Serwer niedostępny');

        $mail->sendWelcomeEmail('ola@example.com', 'Ola');
    }

    #[DataProvider('invalidAppUrlProvider')]
    public function testInvalidAppUrlIsRejected(string $appUrl): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('APP_URL');

        new MailService(Translator::forLocale('pl'), $this->createStub(MailTransportInterface::class), $appUrl);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAppUrlProvider(): iterable
    {
        yield 'pusty' => [''];
        yield 'bez protokołu' => ['spotscout.test'];
        yield 'inny protokół' => ['javascript://spotscout.test/%0Aalert(1)'];
    }

    /** @param callable(MailService): void $send */
    private function sentMessage(
        callable $send,
        string $locale = 'pl',
        string $appUrl = 'https://spotscout.test',
    ): MailMessage {
        $sent = null;
        $transport = $this->createMock(MailTransportInterface::class);
        $transport->expects(self::once())->method('send')
            ->willReturnCallback(static function (MailMessage $message) use (&$sent): void {
                $sent = $message;
            });
        $send(new MailService(Translator::forLocale($locale), $transport, $appUrl));
        self::assertInstanceOf(MailMessage::class, $sent);

        return $sent;
    }
}
