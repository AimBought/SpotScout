<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\UserRepository;

/**
 * Sesja zalogowanego użytkownika.
 *
 * Źródłem tożsamości jest tylko identyfikator zapisany w sesji. Dane użytkownika, w tym rola,
 * są przy każdym żądaniu wczytywane z bazy. Dzięki temu zmiana roli przez administratora
 * działa od razu, a sesja usuniętego konta przestaje być ważna.
 */
final class UserSession
{
    private ?User $currentUser = null;

    public function __construct(private UserRepository $users)
    {
    }

    public function start(bool $isHttps): void
    {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_start();
        $this->refreshFromDatabase();
    }

    public function currentUser(): ?User
    {
        return $this->currentUser;
    }

    /** Zapisuje tożsamość w sesji po poprawnym zweryfikowaniu hasła. */
    public function login(int $userId): void
    {
        // Nowy identyfikator sesji chroni przed atakiem session fixation.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        // Po zalogowaniu obowiązuje nowy token CSRF, który AppController wygeneruje przy pierwszym renderze.
        unset($_SESSION['csrf_token']);
        $this->refreshFromDatabase();
    }

    /** Czyści dane sesji, wygasza ciasteczko sesyjne i niszczy sesję po stronie serwera. */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        $this->currentUser = null;
    }

    private function refreshFromDatabase(): void
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        $user = $this->users->findById((int) $_SESSION['user_id']);
        if ($user === null) {
            unset($_SESSION['user_id'], $_SESSION['user_role']);
            session_regenerate_id(true);
            return;
        }

        $this->currentUser = $user;
        // Kontrolery sprawdzają uprawnienia na podstawie roli w sesji, więc jest ona tu nadpisywana wartością z bazy.
        $_SESSION['user_role'] = $user->getRole();
    }
}
