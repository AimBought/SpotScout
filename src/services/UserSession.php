<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\UserRepositoryInterface;

/**
 * Jedyne miejsce w aplikacji, które czyta i zapisuje $_SESSION.
 *
 * Przechowuje tożsamość zalogowanego użytkownika, token CSRF i jednorazowe komunikaty (flash).
 * W sesji zapisany jest tylko identyfikator użytkownika. Jego dane, w tym rola, są przy każdym
 * żądaniu wczytywane z bazy, więc zmiana roli przez administratora działa od razu, a sesja
 * usuniętego konta przestaje być ważna. Dane od klienta nie są źródłem uprawnień.
 */
final class UserSession
{
    private const USER_ID = 'user_id';
    private const CSRF_TOKEN = 'csrf_token';
    private const FLASH = 'flash';
    /** Znaki i długość, które PHP akceptuje w identyfikatorze sesji. */
    private const SESSION_ID_PATTERN = '/^[A-Za-z0-9,-]{1,256}$/';

    private ?User $currentUser = null;

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function start(bool $isHttps): void
    {
        // Tryb ścisły: PHP nie przyjmuje identyfikatora sesji, którego sam nie utworzył (np. narzuconego
        // przez atakującego w ciasteczku), tylko nadaje nowy.
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        // Ciasteczko sesji z niedozwolonymi znakami (np. podrobione) powodowałoby ostrzeżenie
        // w session_start(). Takie ciasteczko jest pomijane i powstaje nowa, pusta sesja.
        $sessionId = $_COOKIE[session_name()] ?? null;
        if ($sessionId !== null && (!is_string($sessionId) || preg_match(self::SESSION_ID_PATTERN, $sessionId) !== 1)) {
            unset($_COOKIE[session_name()]);
        }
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
        $_SESSION[self::USER_ID] = $userId;
        // Po zalogowaniu obowiązuje nowy token CSRF, generowany przy pierwszym renderze formularza.
        unset($_SESSION[self::CSRF_TOKEN]);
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

    /** Token CSRF tej sesji; tworzony przy pierwszym użyciu. */
    public function csrfToken(): string
    {
        if (!is_string($_SESSION[self::CSRF_TOKEN] ?? null)) {
            $_SESSION[self::CSRF_TOKEN] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_TOKEN];
    }

    public function isCsrfTokenValid(string $token): bool
    {
        $expected = $_SESSION[self::CSRF_TOKEN] ?? null;

        return is_string($expected) && hash_equals($expected, $token);
    }

    /**
     * Zapamiętuje komunikat do pokazania po przekierowaniu (wzorzec Post/Redirect/Get).
     *
     * @param string|array<int, string> $message
     */
    public function flash(string $key, string|array $message): void
    {
        $_SESSION[self::FLASH][$key] = $message;
    }

    /**
     * Zwraca komunikat zapisany przez flash() i usuwa go, żeby pokazał się tylko raz.
     *
     * @return string|array<int, string>|null
     */
    public function pullFlash(string $key): string|array|null
    {
        $message = $_SESSION[self::FLASH][$key] ?? null;
        unset($_SESSION[self::FLASH][$key]);

        return is_string($message) || is_array($message) ? $message : null;
    }

    private function refreshFromDatabase(): void
    {
        if (!isset($_SESSION[self::USER_ID])) {
            return;
        }

        $this->currentUser = $this->users->findById((int) $_SESSION[self::USER_ID]);
        if ($this->currentUser === null) {
            unset($_SESSION[self::USER_ID]);
            session_regenerate_id(true);
        }
    }
}
