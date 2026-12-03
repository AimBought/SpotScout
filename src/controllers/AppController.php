<?php

declare(strict_types=1);

namespace App\Controller;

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

    protected function requireLogin(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');

        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Authentication required.'], JSON_THROW_ON_ERROR);
                exit;
            }

            $this->render('forbidden', [
                'pageTitle' => 'Logowanie wymagane | SpotScout',
                'statusCode' => 401,
                'errorHeading' => 'Zaloguj się, aby kontynuować',
                'errorMessage' => 'Ta funkcja jest dostępna po zalogowaniu.',
                'homeUrl' => '/login',
                'homeLabel' => 'Zaloguj się',
                'secondaryUrl' => '/register',
                'secondaryLabel' => 'Utwórz konto',
            ]);
            exit;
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
            http_response_code(403);
            $this->render('forbidden', ['pageTitle' => 'Brak dostępu · SpotScout']);
            exit;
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
     * @return array{searchQuery: string, selectedSearchCategories: array<int, string>, spotCategories: array<int, string>, currentRequestUri: string}
     */
    private function layoutViewData(): array
    {
        $selectedCategories = $_GET['categories'] ?? [];

        return [
            'searchQuery' => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
            'selectedSearchCategories' => is_array($selectedCategories) ? array_values(array_filter($selectedCategories, 'is_string')) : [],
            'spotCategories' => SpotCategory::values(),
            'currentRequestUri' => is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/explore',
        ];
    }
}
