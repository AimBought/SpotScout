<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\MailMessage;
use App\I18n\Translator;
use App\View\EmailTemplate;
use InvalidArgumentException;

/**
 * Układa treść e-maili do użytkowników i przekazuje je do wysyłki. Teksty pochodzą z katalogu tłumaczeń,
 * w języku interfejsu osoby, która się rejestruje, a wygląd z szablonu public/views/emails/message.html.php.
 */
final class MailService implements MailerInterface
{
    private readonly string $appUrl;

    /**
     * @param string $appUrl Publiczny adres aplikacji do linków (APP_URL). Nie pochodzi z nagłówka Host żądania,
     *     bo ten może podać każdy: link w wiadomości prowadziłby wtedy na obcą stronę.
     * @throws InvalidArgumentException Gdy adres aplikacji nie jest adresem http(s)
     */
    public function __construct(
        private readonly Translator $translator,
        private readonly MailTransportInterface $transport,
        string $appUrl,
    ) {
        $scheme = parse_url($appUrl, PHP_URL_SCHEME);
        if (filter_var($appUrl, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('APP_URL musi być pełnym adresem http albo https.');
        }
        $this->appUrl = rtrim($appUrl, '/');
    }

    public function sendWelcomeEmail(string $to, string $fullName): void
    {
        $this->sendMessage($to, $this->text('mail.welcome.subject'), [
            'greeting' => $this->text('mail.welcome.greeting', ['name' => $fullName]),
            'paragraphs' => [$this->text('mail.welcome.body'), $this->text('mail.welcome.login_hint')],
            'signature' => [$this->text('mail.welcome.closing'), $this->text('mail.signature')],
        ]);
    }

    public function sendAccountExistsEmail(string $to): void
    {
        $this->sendMessage($to, $this->text('mail.account_exists.subject'), [
            'greeting' => $this->text('mail.account_exists.greeting'),
            'paragraphs' => [$this->text('mail.account_exists.body'), $this->text('mail.account_exists.hint')],
            'signature' => [$this->text('mail.signature')],
        ]);
    }

    /**
     * Uzupełnia treść o części wspólne (przycisk logowania, stopka) i wysyła ją w HTML i jako zwykły tekst.
     *
     * @param array{greeting: string, paragraphs: list<string>, signature: list<string>} $content
     */
    private function sendMessage(string $to, string $subject, array $content): void
    {
        $actionLabel = $this->text('mail.login_action');
        $actionUrl = $this->appUrl . '/login';
        $footer = $this->text('mail.footer');

        $htmlBody = EmailTemplate::render('message', $content + [
            'locale' => $this->translator->locale(),
            'subject' => $subject,
            'actionLabel' => $actionLabel,
            'actionUrl' => $actionUrl,
            'footer' => $footer,
        ]);
        $textBody = implode("\n\n", [
            $content['greeting'],
            ...$content['paragraphs'],
            $actionLabel . ': ' . $actionUrl,
            implode("\n", $content['signature']),
            $footer,
        ]);

        $this->transport->send(new MailMessage($to, $subject, $htmlBody, $textBody));
    }

    /** @param array<string, string|int> $params */
    private function text(string $key, array $params = []): string
    {
        return $this->translator->translate($key, $params);
    }
}
