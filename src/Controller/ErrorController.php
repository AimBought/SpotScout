<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;

/**
 * Odpowiedź na błąd HTTP z routera albo kontrolera (400–429): JSON dla żądań Fetch API,
 * w pozostałych przypadkach strona błędu z odpowiednim kodem i linkami dalej.
 * Nagłówek i komunikat są w języku użytkownika (klucze tłumaczeń).
 */
final class ErrorController extends AppController
{
    /** @var array<int, array{0: string, 1: string}> Kod HTTP => [klucz nagłówka, klucz domyślnego komunikatu] */
    private const ERROR_PAGES = [
        400 => ['error.400.heading', 'error.400.message'],
        401 => ['error.401.heading', 'error.401.message'],
        403 => ['error.403.heading', 'error.403.message'],
        404 => ['error.404.heading', 'error.404.message'],
        405 => ['error.405.heading', 'error.405.message'],
        409 => ['error.409.heading', 'error.409.message'],
        429 => ['error.429.heading', 'error.429.message'],
    ];

    public function show(HttpException $exception): void
    {
        $statusCode = $exception->getStatusCode();
        [$headingKey, $defaultMessageKey] = self::ERROR_PAGES[$statusCode] ?? self::ERROR_PAGES[400];
        $userMessage = $exception->getUserMessage();
        $message = $userMessage !== null ? $this->translator->message($userMessage) : $this->text($defaultMessageKey);

        foreach ($exception->getHeaders() as $name => $value) {
            header($name . ': ' . $value);
        }

        if (self::wantsJson()) {
            $this->json(['error' => $message], $statusCode);
            return;
        }

        http_response_code($statusCode);
        $heading = $this->text($headingKey);
        [$primaryLink, $secondaryLink] = $this->nextStepLinks($statusCode);
        $this->render('error', [
            'pageTitle' => $this->text('error.page_title', ['code' => $statusCode, 'heading' => $heading]),
            'statusCode' => $statusCode,
            'errorHeading' => $heading,
            'errorMessage' => $message,
            'primaryLink' => $primaryLink,
            'secondaryLink' => $secondaryLink,
        ]);
    }

    /**
     * Dwa linki pod komunikatem błędu: [adres, etykieta] dla przycisku głównego i drugiego.
     *
     * @return array{0: array{0: string, 1: string}, 1: array{0: string, 1: string}}
     */
    private function nextStepLinks(int $statusCode): array
    {
        return match (true) {
            // Po zalogowaniu użytkownik wraca na stronę, która tego wymagała.
            $statusCode === 401 => [
                [$this->loginUrlForCurrentPage(), $this->text('nav.log_in')],
                ['/register', $this->text('error.link.register')],
            ],
            $this->currentUser() !== null => [
                ['/explore', $this->text('error.link.explore')],
                ['/profile', $this->text('error.link.profile')],
            ],
            default => [['/', $this->text('error.link.home')], ['/login', $this->text('nav.log_in')]],
        };
    }
}
