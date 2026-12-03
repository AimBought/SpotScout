<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\Model\SpotCategory;
use App\Model\User;

/**
 * Bazowy kontroler aplikacji SpotScout.
 *
 * Dostarcza wspólne metody pomocnicze (np. renderowanie widoków)
 * dla wszystkich kontrolerów dziedziczących po tej klasie.
 */
abstract class AppController
{
    private const SEARCH_QUERY_MAX_LENGTH = 100;

    /** @param array{unreadNotifications: array, unreadNotificationCount: int, currentUser: ?User} $sharedViewData */
    public function __construct(protected array $sharedViewData)
    {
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

    /** Czy klient oczekuje odpowiedzi JSON (żądania Fetch API wysyłają nagłówek Accept: application/json). */
    protected function wantsJson(): bool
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

    protected function requireLogin(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        if (!isset($_SESSION['user_id'])) {
            $this->abort(401, 'Ta funkcja jest dostępna po zalogowaniu.');
        }
    }

    /** @param string|array<int, string> $roles */
    protected function hasRole(string|array $roles): bool
    {
        $allowedRoles = is_array($roles) ? $roles : [$roles];
        $userRole = $_SESSION['user_role'] ?? null;

        return is_string($userRole) && in_array($userRole, $allowedRoles, true);
    }

    /** @param string|array<int, string> $roles */
    protected function requireRole(string|array $roles): void
    {
        $this->requireLogin();
        if (!$this->hasRole($roles)) {
            $this->abort(403, 'Twoja rola nie pozwala na wykonanie tej operacji.');
        }
    }

    /** Odrzuca żądanie POST bez prawidłowego tokenu CSRF (403). */
    protected function requireCsrfToken(): void
    {
        $token = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : '';
        if (!$this->isCsrfTokenValid($token)) {
            $this->abort(403, 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.');
        }
    }

    protected function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        return isset($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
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
        $variables += $this->sharedViewData + $this->layoutViewData();

        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);
        require $templatePath;
    }

    /**
     * Dane wspólnego nagłówka odczytane z bieżącego żądania, żeby widoki nie sięgały do superglobali.
     *
     * Query parametry wyszukiwarki (`?q=...&categories[]=...`) pozwalają udostępnić link do wyników.
     * Fraza jest przycinana do 100 znaków, a nieznane kategorie są pomijane.
     *
     * @return array{searchQuery: string, selectedSearchCategories: array<int, string>, spotCategories: array<int, string>, currentRequestUri: string}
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
        ];
    }
}
