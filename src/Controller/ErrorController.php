<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;

/**
 * Odpowiedź na błąd HTTP z routera albo kontrolera (400–409): JSON dla żądań Fetch API,
 * w pozostałych przypadkach strona błędu z odpowiednim kodem i linkami dalej.
 */
final class ErrorController extends AppController
{
    /** @var array<int, array{0: string, 1: string}> Kod HTTP => [nagłówek, domyślny komunikat] */
    private const ERROR_PAGES = [
        400 => ['Nieprawidłowe żądanie', 'Adres albo przesłane dane są nieprawidłowe.'],
        401 => ['Zaloguj się, aby kontynuować', 'Ta funkcja jest dostępna po zalogowaniu.'],
        403 => ['Brak dostępu', 'Nie masz uprawnień do wykonania tej operacji.'],
        404 => ['Nie znaleziono', 'Szukana strona lub lokacja nie istnieje w bazie SpotScout.'],
        405 => ['Niedozwolona metoda', 'Ten adres nie obsługuje użytej metody HTTP.'],
        409 => ['Konflikt danych', 'Dane zmieniły się w międzyczasie. Odśwież stronę i spróbuj ponownie.'],
    ];

    public function show(HttpException $exception): void
    {
        $statusCode = $exception->getStatusCode();
        [$heading, $defaultMessage] = self::ERROR_PAGES[$statusCode] ?? self::ERROR_PAGES[400];
        $message = $exception->getMessage() !== '' ? $exception->getMessage() : $defaultMessage;

        foreach ($exception->getHeaders() as $name => $value) {
            header($name . ': ' . $value);
        }

        if (self::wantsJson()) {
            $this->json(['error' => $message], $statusCode);
            return;
        }

        http_response_code($statusCode);
        [$primaryLink, $secondaryLink] = $this->nextStepLinks($statusCode);
        $this->render('error', [
            'pageTitle' => $statusCode . ' – ' . $heading . ' | SpotScout',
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
            $statusCode === 401 => [[$this->loginUrlForCurrentPage(), 'Zaloguj się'], ['/register', 'Utwórz konto']],
            $this->currentUser() !== null => [['/explore', 'Wróć do Explore'], ['/profile', 'Przejdź do profilu']],
            default => [['/', 'Strona główna'], ['/login', 'Zaloguj się']],
        };
    }
}
