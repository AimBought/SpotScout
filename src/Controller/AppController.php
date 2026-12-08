<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\I18n\Message;
use App\I18n\Translator;
use App\Model\SpotCategory;
use App\Model\User;
use App\Service\LoginRedirect;
use App\Service\UserSession;
use App\View\FormErrors;
use App\View\Json;

/**
 * Bazowy kontroler aplikacji SpotScout.
 *
 * Dostarcza wspólne metody pomocnicze dla wszystkich kontrolerów: renderowanie widoków,
 * odpowiedzi JSON i błędy HTTP, odczyt i walidację danych formularza, a także dostęp
 * do zalogowanego użytkownika i tokenu CSRF przez UserSession (kontrolery nie czytają
 * $_SESSION ani bezpośrednio nie sprawdzają tokenu). Teksty dla użytkownika kontrolery
 * pobierają z katalogu tłumaczeń przez text(), a błędy HTTP zgłaszają z kluczem komunikatu.
 */
abstract class AppController
{
    private const SEARCH_QUERY_MAX_LENGTH = 100;

    /**
     * Najdłuższy powód lub wiadomość, którą moderacja wysyła autorowi (odrzucenie, edycja,
     * usunięcie, rozpatrzenie zgłoszenia). Widoki dostają limit jako $reasonMaxLength (atrybut maxlength),
     * a walidacja w przeglądarce czyta go z tego atrybutu.
     */
    protected const REASON_MAX_LENGTH = 1000;

    /** Klucz jednego komunikatu dla każdego formularza wysłanego bez prawidłowego tokenu CSRF. */
    protected const CSRF_ERROR = 'error.csrf';

    protected const SPOT_NOT_FOUND = 'error.spot_not_found';
    protected const USER_NOT_FOUND = 'error.user_not_found';

    /**
     * @param array{
     *     unreadNotifications: array,
     *     unreadNotificationCount: int,
     * } $sharedViewData Dane wspólne dla każdego widoku
     */
    public function __construct(
        protected readonly UserSession $session,
        protected readonly Translator $translator,
        private readonly array $sharedViewData,
    ) {
    }

    /**
     * Tekst dla użytkownika z katalogu tłumaczeń w języku bieżącego żądania.
     *
     * @param array<string, string|int> $params
     */
    protected function text(string $key, array $params = []): string
    {
        return $this->translator->translate($key, $params);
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
     * @param string|Message $message Klucz tłumaczenia (bez parametrów) albo komunikat z parametrami;
     *                                pusty klucz oznacza domyślny komunikat dla kodu HTTP
     *
     * @throws HttpException
     */
    protected function abort(int $statusCode, string|Message $message = ''): never
    {
        if (is_string($message)) {
            $message = $message === '' ? null : new Message($message);
        }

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
        echo Json::encode($data);
    }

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
        return $this->currentUser() ?? $this->abort(
            401,
            $this->session->expiredMessage() ?? 'error.401.message',
        );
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
            $this->abort(403, 'error.role_forbidden');
        }

        return $user;
    }

    /** Odrzuca żądanie POST bez prawidłowego tokenu CSRF (403). */
    protected function requireCsrfToken(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->abort(403, self::CSRF_ERROR);
        }
    }

    /**
     * Czy formularz przesłał prawidłowy token w polu `_csrf_token`. Formularze, które po błędzie
     * pokazują się ponownie z komunikatem (zamiast strony 403), sprawdzają token tą metodą.
     */
    protected function hasValidCsrfToken(): bool
    {
        $token = $_POST['_csrf_token'] ?? null;

        return is_string($token) && $this->session->isCsrfTokenValid($token);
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

    /** Przycięty tekst z pola formularza (POST). Brak pola albo tablica zamiast tekstu dają pusty tekst. */
    protected function postString(string $field): string
    {
        $value = $_POST[$field] ?? null;

        return is_string($value) ? trim($value) : '';
    }

    /**
     * Teksty z pola tablicowego formularza (np. categories[]) bez powtórzeń. Pomija wartości,
     * które nie są tekstem (np. zagnieżdżone tablice z ręcznie przygotowanego żądania).
     *
     * @return array<int, string>
     */
    protected function postStringList(string $field): array
    {
        $values = $_POST[$field] ?? [];

        return is_array($values) ? array_values(array_unique(array_filter($values, 'is_string'))) : [];
    }

    /** Liczba z pola formularza albo null, gdy pole jest puste lub nie jest liczbą. */
    protected function postFloat(string $field): ?float
    {
        $value = filter_var($_POST[$field] ?? null, FILTER_VALIDATE_FLOAT);

        return $value === false ? null : $value;
    }

    /** Dodatni identyfikator albo null (brak wartości, tekst, zero, liczba ujemna, tablica). */
    protected static function positiveInt(mixed $value): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $number === false ? null : $number;
    }

    /** Identyfikator z pola formularza. Nieprawidłowy kończy żądanie kodem 400 z komunikatem o podanym kluczu. */
    protected function requirePostId(string $field, string $error): int
    {
        return self::positiveInt($_POST[$field] ?? null) ?? $this->abort(400, $error);
    }

    /** Czy przycięty powód lub wiadomość dla autora ma od 1 do REASON_MAX_LENGTH znaków. */
    protected static function isValidReason(string $reason): bool
    {
        return $reason !== '' && mb_strlen($reason) <= self::REASON_MAX_LENGTH;
    }

    /**
     * Powód z pola formularza. Pusty albo za długi kończy żądanie kodem 400 z komunikatem o podanym kluczu
     * (tekst komunikatu dostaje limit długości jako parametr {max}).
     */
    protected function requireReason(string $field, string $errorKey): string
    {
        $reason = $this->postString($field);

        return self::isValidReason($reason)
            ? $reason
            : $this->abort(400, new Message($errorKey, ['max' => self::REASON_MAX_LENGTH]));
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
        $variables['formErrors'] ??= new FormErrors(is_array($variables['errors'] ?? null) ? $variables['errors'] : []);
        $variables['reasonMaxLength'] ??= self::REASON_MAX_LENGTH;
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
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return '/login';
        }

        return LoginRedirect::loginUrl($_SERVER['REQUEST_URI'] ?? null);
    }

    /**
     * Dane wspólnego nagłówka odczytane z bieżącego żądania, żeby widoki nie sięgały do superglobali.
     *
     * Query parametry wyszukiwarki (`?q=...&categories[]=...`) pozwalają udostępnić link do wyników.
     * Fraza jest przycinana do 100 znaków, a nieznane kategorie są pomijane.
     *
     * @return array{
     *     searchQuery: string,
     *     selectedSearchCategories: array<int, string>,
     *     spotCategories: array<int, string>,
     *     currentRequestUri: string,
     *     loginUrl: string,
     * }
     */
    private function layoutViewData(): array
    {
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $categories = $_GET['categories'] ?? null;
        // array_filter odrzuca zagnieżdżone tablice, np. ?categories[a][]=x, które psułyby porównanie.
        $selectedCategories = is_array($categories) ? array_filter($categories, 'is_string') : [];

        return [
            'searchQuery' => mb_substr($query, 0, self::SEARCH_QUERY_MAX_LENGTH),
            'selectedSearchCategories' => array_values(array_intersect(SpotCategory::values(), $selectedCategories)),
            'spotCategories' => SpotCategory::values(),
            'currentRequestUri' => is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/explore',
            'loginUrl' => $this->loginUrlForCurrentPage(),
        ];
    }
}
