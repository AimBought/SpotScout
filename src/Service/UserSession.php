<?php

declare(strict_types=1);

namespace App\Service;

use App\I18n\Message;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

/**
 * Jedyne miejsce w aplikacji, które czyta i zapisuje $_SESSION.
 *
 * Przechowuje tożsamość zalogowanego użytkownika, token CSRF i jednorazowe komunikaty (flash).
 * W sesji zapisany jest tylko identyfikator użytkownika i czasy zalogowania oraz ostatniego żądania.
 * Dane użytkownika, w tym rola, są przy każdym żądaniu wczytywane z bazy, więc zmiana roli przez
 * administratora działa od razu, a sesja usuniętego konta przestaje być ważna. Dane od klienta
 * nie są źródłem uprawnień.
 *
 * Zalogowanie wygasa po IDLE_TIMEOUT sekund bez żądań albo po ABSOLUTE_TIMEOUT sekund od zalogowania.
 */
final class UserSession
{
    /** Bezczynność, po której trzeba zalogować się ponownie (60 minut). */
    public const IDLE_TIMEOUT = 3600;
    /** Najdłuższy czas od zalogowania, niezależnie od aktywności (12 godzin). */
    public const ABSOLUTE_TIMEOUT = 43200;

    /** Nazwa ciasteczka sesji przez HTTP. Nie zdradza technologii, jak domyślne PHPSESSID. */
    public const COOKIE_NAME = 'spotscout_session';
    /**
     * Nazwa przez HTTPS. Prefiks __Host- sprawia, że przeglądarka przyjmie ciasteczko tylko z Secure,
     * Path=/ i bez Domain, więc nie da się go podłożyć z innej subdomeny ani przez HTTP.
     */
    public const SECURE_COOKIE_NAME = '__Host-spotscout_session';

    private const USER_ID = 'user_id';
    private const LOGGED_IN_AT = 'logged_in_at';
    private const LAST_ACTIVITY = 'last_activity';
    private const CSRF_TOKEN = 'csrf_token';
    private const FLASH = 'flash';
    private const EXPIRED_FLASH = 'session_expired';
    /** Znaki i długość, które PHP akceptuje w identyfikatorze sesji. */
    private const SESSION_ID_PATTERN = '/^[A-Za-z0-9,-]{1,256}$/';

    private ?User $currentUser = null;

    /** Komunikat, gdy w tym żądaniu zalogowanie wygasło (bezczynność albo limit od zalogowania). */
    private ?Message $expiredMessage = null;

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function start(bool $isHttps): void
    {
        // Tryb ścisły: PHP nie przyjmuje identyfikatora sesji, którego sam nie utworzył (np. narzuconego
        // przez atakującego w ciasteczku), tylko nadaje nowy.
        ini_set('session.use_strict_mode', '1');
        // Pliki sesji usuwane przez PHP najwcześniej po czasie bezczynności. O samym wygaśnięciu
        // decyduje expireIfNeeded(), bo PHP sprząta stare sesje tylko losowo.
        ini_set('session.gc_maxlifetime', (string) self::IDLE_TIMEOUT);
        session_name($isHttps ? self::SECURE_COOKIE_NAME : self::COOKIE_NAME);
        // Ciasteczko sesyjne (bez daty wygaśnięcia), dla całej witryny, tylko dla tego hosta (bez Domain),
        // niedostępne dla JavaScriptu i niewysyłane przy żądaniach z innych witryn (poza zwykłymi linkami).
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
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
        $this->expireIfNeeded();
        $this->refreshFromDatabase();
    }

    /** Komunikat o wygaśnięciu zalogowania w tym żądaniu albo null. */
    public function expiredMessage(): ?Message
    {
        return $this->expiredMessage;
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
        $_SESSION[self::LOGGED_IN_AT] = time();
        $_SESSION[self::LAST_ACTIVITY] = time();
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
     * @param string|array<array-key, mixed> $message
     */
    public function flash(string $key, string|array $message): void
    {
        $_SESSION[self::FLASH][$key] = $message;
    }

    /**
     * Zwraca komunikat zapisany przez flash() i usuwa go, żeby pokazał się tylko raz.
     *
     * @return string|array<array-key, mixed>|null
     */
    public function pullFlash(string $key): string|array|null
    {
        $message = $_SESSION[self::FLASH][$key] ?? null;
        unset($_SESSION[self::FLASH][$key]);

        return is_string($message) || is_array($message) ? $message : null;
    }

    /**
     * Wylogowuje, gdy minął czas bezczynności albo całkowity limit od zalogowania; w przeciwnym razie
     * zapisuje czas bieżącego żądania. Po wygaśnięciu sesja dostaje nowy identyfikator, a komunikat
     * trafia do strony 401 (expiredMessage()) i jako flash do formularza logowania.
     */
    private function expireIfNeeded(): void
    {
        if (!isset($_SESSION[self::USER_ID])) {
            return;
        }

        $now = time();
        // Sesje sprzed wprowadzenia limitów nie mają znaczników czasu: liczą się od tego żądania.
        $loggedInAt = is_int($_SESSION[self::LOGGED_IN_AT] ?? null) ? $_SESSION[self::LOGGED_IN_AT] : $now;
        $lastActivity = is_int($_SESSION[self::LAST_ACTIVITY] ?? null) ? $_SESSION[self::LAST_ACTIVITY] : $now;
        $message = self::expirationMessage($now - $loggedInAt, $now - $lastActivity);
        if ($message === null) {
            $_SESSION[self::LOGGED_IN_AT] = $loggedInAt;
            $_SESSION[self::LAST_ACTIVITY] = $now;

            return;
        }

        unset(
            $_SESSION[self::USER_ID],
            $_SESSION[self::LOGGED_IN_AT],
            $_SESSION[self::LAST_ACTIVITY],
            $_SESSION[self::CSRF_TOKEN],
        );
        session_regenerate_id(true);
        $this->expiredMessage = $message;
        $this->flash(self::EXPIRED_FLASH, ['key' => $message->key, 'params' => $message->params]);
    }

    /** Komunikat o wygaśnięciu sesji albo null, gdy nie minął żaden z limitów czasu (wartości w sekundach). */
    private static function expirationMessage(int $sessionAge, int $idleTime): ?Message
    {
        return match (true) {
            $sessionAge > self::ABSOLUTE_TIMEOUT => new Message(
                'auth.session_expired_absolute',
                ['hours' => intdiv(self::ABSOLUTE_TIMEOUT, 3600)],
            ),
            $idleTime > self::IDLE_TIMEOUT => new Message(
                'auth.session_expired_idle',
                ['minutes' => intdiv(self::IDLE_TIMEOUT, 60)],
            ),
            default => null,
        };
    }

    /** Komunikat o wygasłej sesji do pokazania w formularzu logowania (tylko raz). */
    public function pullExpiredNotice(): ?Message
    {
        $message = $this->pullFlash(self::EXPIRED_FLASH);

        return is_array($message) && is_string($message['key'] ?? null) && is_array($message['params'] ?? null)
            ? new Message($message['key'], $message['params'])
            : null;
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
