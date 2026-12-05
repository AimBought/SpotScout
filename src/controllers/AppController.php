<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\Model\SpotCategory;
use App\Model\User;
use App\Service\LoginRedirect;
use App\Service\UserSession;
use App\View\FormErrors;

/**
 * Bazowy kontroler aplikacji SpotScout.
 *
 * Dostarcza wspólne metody pomocnicze dla wszystkich kontrolerów: renderowanie widoków,
 * odpowiedzi JSON i błędy HTTP, a także dostęp do zalogowanego użytkownika i tokenu CSRF
 * przez UserSession (kontrolery nie czytają $_SESSION bezpośrednio).
 */
abstract class AppController
{
    private const SEARCH_QUERY_MAX_LENGTH = 100;

    /** @param array{unreadNotifications: array, unreadNotificationCount: int} $sharedViewData Dane wspólne dla każdego widoku */
    public function __construct(
        protected readonly UserSession $session,
        private readonly array $sharedViewData,
    ) {
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }

    /**
     * Przerywa obsługę żądania błędem HTTP. Front Controller pokaże stronę błędu
     * albo, dla żądań Fetch API, zwróci JSON `{"error": "..."}`.
     *
     * @throws HttpException
     */
    protected function abort(int $statusCode, string $message = ''): never
    {
        throw new HttpException($statusCode, $message);
    }

    /**
     * Czy klient oczekuje odpowiedzi JSON (żądania Fetch API wysyłają nagłówek Accept: application/json).
     * Metoda jest statyczna, bo korzysta z niej także obsługa błędu 500 w public/index.php.
     */
    public static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    /** Zalogowany użytkownik albo null dla gościa. */
    protected function currentUser(): ?User
    {
        return $this->session->currentUser();
    }

    /**
     * Zwraca zalogowanego użytkownika. Gościa zatrzymuje kodem 401.
     * Strony chronione nie trafiają do cache przeglądarki, więc przycisk Wstecz po wylogowaniu ich nie pokaże.
     */
    protected function requireLogin(): User
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        // Po wygaśnięciu sesji komunikat mówi, dlaczego trzeba zalogować się ponownie.
        return $this->currentUser() ?? $this->abort(401, $this->session->expiredMessage() ?? 'Ta funkcja jest dostępna po zalogowaniu.');
    }

    /** @param string|array<int, string> $roles */
    protected function hasRole(string|array $roles): bool
    {
        return $this->currentUser()?->hasRole(...(array) $roles) ?? false;
    }

    /**
     * Zwraca zalogowanego użytkownika z jedną z podanych ról. W przeciwnym razie zatrzymuje żądanie kodem 401 albo 403.
     *
     * @param string|array<int, string> $roles
     */
    protected function requireRole(string|array $roles): User
    {
        $user = $this->requireLogin();
        if (!$user->hasRole(...(array) $roles)) {
            $this->abort(403, 'Twoja rola nie pozwala na wykonanie tej operacji.');
        }

        return $user;
    }

    /** Odrzuca żądanie POST bez prawidłowego tokenu CSRF (403). */
    protected function requireCsrfToken(): void
    {
        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            $this->abort(403, 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.');
        }
    }

    /** Token wysłany w polu `_csrf_token` formularza. */
    protected function submittedCsrfToken(): string
    {
        return is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '';
    }

    protected function csrfToken(): string
    {
        return $this->session->csrfToken();
    }

    /** Jednorazowy komunikat tekstowy zapisany przed przekierowaniem (albo null). */
    protected function pullFlashMessage(string $key): ?string
    {
        $message = $this->session->pullFlash($key);

        return is_string($message) ? $message : null;
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        return $this->session->isCsrfTokenValid($token);
    }

    /**
     * Renderuje szablon widoku, przekazując do niego zmienne.
     *
     * Metoda buduje ścieżkę do pliku `.html.php` w katalogu `public/views/`,
     * rozpakowuje tablicę zmiennych do lokalnego scope'u i dołącza szablon
     * za pomocą `require`.
     *
     * @param string               $template  Nazwa szablonu (bez rozszerzenia), np. 'home'
     * @param array<string, mixed> $variables Tablica zmiennych przekazywanych do widoku
     *
     * @throws \RuntimeException Gdy plik szablonu nie istnieje
     */
    protected function render(string $template, array $variables = []): void
    {
        $variables['csrfToken'] ??= $this->csrfToken();
        $variables['currentUser'] ??= $this->currentUser();
        // Język dokumentu (<html lang>) ustawiany w jednym miejscu; kontroler może go nadpisać.
        $variables['pageLang'] ??= 'pl';
        $variables['formErrors'] ??= new FormErrors(is_array($variables['errors'] ?? null) ? $variables['errors'] : []);
        $variables += $this->sharedViewData + $this->layoutViewData();

        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    /**
     * Link do logowania, po którym użytkownik wróci na bieżącą stronę. Tylko dla żądań GET:
     * adresu akcji wysłanej formularzem (POST) nie da się po prostu otworzyć ponownie.
     */
    protected function loginUrlForCurrentPage(): string
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' ? LoginRedirect::loginUrl($_SERVER['REQUEST_URI'] ?? null) : '/login';
    }

    /**
     * Dane wspólnego nagłówka odczytane z bieżącego żądania, żeby widoki nie sięgały do superglobali.
     *
     * Query parametry wyszukiwarki (`?q=...&categories[]=...`) pozwalają udostępnić link do wyników.
     * Fraza jest przycinana do 100 znaków, a nieznane kategorie są pomijane.
     *
     * @return array{searchQuery: string, selectedSearchCategories: array<int, string>, spotCategories: array<int, string>, currentRequestUri: string, loginUrl: string}
     */
    private function layoutViewData(): array
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        // array_filter odrzuca zagnieżdżone tablice, np. ?categories[a][]=x, które psułyby porównanie.
        $selectedCategories = is_array($_GET['categories'] ?? null) ? array_filter($_GET['categories'], 'is_string') : [];

        return [
            'searchQuery' => mb_substr($query, 0, self::SEARCH_QUERY_MAX_LENGTH),
            'selectedSearchCategories' => array_values(array_intersect(SpotCategory::values(), $selectedCategories)),
            'spotCategories' => SpotCategory::values(),
            'currentRequestUri' => is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/explore',
            'loginUrl' => $this->loginUrlForCurrentPage(),
        ];
    }
}
