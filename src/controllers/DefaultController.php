<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\Repository\SpotRepositoryInterface;
use App\Service\UserSession;

/**
 * Kontroler strony głównej i stron błędów HTTP.
 */
final class DefaultController extends AppController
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

    public function __construct(
        private readonly SpotRepositoryInterface $spots,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    /**
     * Wyświetla stronę główną (Welcome / Landing Page) z wyróżnioną lokacją.
     */
    public function index(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/explore');
        }

        $this->render('home', [
            'pageTitle' => 'SpotScout – Discover Photography & Video Locations',
            'pageLang' => 'en',
            'featuredSpot' => $this->spots->findFeaturedSpot(),
        ]);
    }

    /**
     * Zamienia błąd HTTP z routera lub kontrolera na odpowiedź: JSON dla żądań Fetch API,
     * w pozostałych przypadkach stronę błędu z odpowiednim kodem.
     */
    public function error(HttpException $exception): void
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
        [$primaryLink, $secondaryLink] = match (true) {
            // Po zalogowaniu użytkownik wraca na stronę, która tego wymagała.
            $statusCode === 401 => [[$this->loginUrlForCurrentPage(), 'Zaloguj się'], ['/register', 'Utwórz konto']],
            $this->currentUser() !== null => [['/explore', 'Wróć do Explore'], ['/profile', 'Przejdź do profilu']],
            default => [['/', 'Strona główna'], ['/login', 'Zaloguj się']],
        };

        $this->render('error', [
            'pageTitle' => $statusCode . ' – ' . $heading . ' | SpotScout',
            'statusCode' => $statusCode,
            'errorHeading' => $heading,
            'errorMessage' => $message,
            'primaryLink' => $primaryLink,
            'secondaryLink' => $secondaryLink,
        ]);
    }
}
