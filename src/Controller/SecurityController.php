<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\EmailAlreadyRegisteredException;
use App\Exception\UsernameTakenException;
use App\I18n\Translator;
use App\Repository\SpotRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\Authenticator;
use App\Service\LoginRedirect;
use App\Service\LoginThrottle;
use App\Service\MailerInterface;
use App\Service\UserSession;
use RuntimeException;

/**
 * Kontroler odpowiedzialny za uwierzytelnianie:
 * logowanie, rejestrację i wylogowanie użytkownika.
 */
final class SecurityController extends AppController
{
    /** Najdłuższy identyfikator przy logowaniu: długość kolumny users.email. */
    private const MAX_IDENTIFIER_LENGTH = 255;

    /** Górny limit hasła przy logowaniu (ochrona przed bardzo długimi danymi). */
    private const MAX_LOGIN_PASSWORD_LENGTH = 4096;

    /** bcrypt bierze pod uwagę tylko pierwsze 72 bajty hasła, więc dłuższego nie przyjmujemy przy rejestracji. */
    private const MAX_PASSWORD_BYTES = 72;

    /** Limity pól formularza rejestracji (w znakach), te same co atrybuty maxlength i minlength. */
    private const MAX_NAME_LENGTH = 100;
    private const MAX_EMAIL_LENGTH = 100;
    private const MIN_PASSWORD_LENGTH = 8;

    private const USERNAME_TAKEN = 'validation.username_taken';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Authenticator $authenticator,
        private readonly LoginThrottle $loginThrottle,
        private readonly MailerInterface $mailer,
        private readonly SpotRepositoryInterface $spots,
        UserSession $session,
        Translator $translator,
        array $sharedViewData,
    ) {
        parent::__construct($session, $translator, $sharedViewData);
    }

    /**
     * Formularz logowania i jego obsługa.
     *
     * Po udanym logowaniu przekierowuje na stronę z parametru `next` (np. tę, która wymagała
     * zalogowania), jeśli jest to bezpieczna ścieżka tej aplikacji, a w pozostałych przypadkach na Explore.
     */
    public function login(): void
    {
        $next = $this->safeNextPath();
        if ($this->currentUser() !== null) {
            $this->redirect($next ?? LoginRedirect::DEFAULT_TARGET);
        }

        $errors = [];
        $email = '';
        if ($this->isPost()) {
            $email = $this->postString('email');
            [$status, $errors] = $this->attemptLogin($email, $this->postPassword('password'), $next);
            http_response_code($status);
        }

        $mailStatus = $_GET['mail'] ?? null;
        $showsMailStatus = ($_GET['registered'] ?? null) === '1' && in_array($mailStatus, ['sent', 'failed'], true);
        $expiredNotice = $this->session->pullExpiredNotice();
        $this->render('login', [
            'pageTitle' => $this->text('auth.login_page_title'),
            'errors' => $errors,
            'submitted' => ['email' => $email],
            'next' => $next,
            'sessionExpiredNotice' => $expiredNotice === null ? null : $this->translator->message($expiredNotice),
            'loggedOut' => ($_GET['logged_out'] ?? null) === '1',
            'featuredSpot' => $this->spots->findFeaturedSpot(),
            'registrationMailStatus' => $showsMailStatus ? $mailStatus : null,
        ]);
    }

    /**
     * Formularz rejestracji i jego obsługa.
     *
     * Rejestracja nie zdradza, czy konto z podanym adresem e-mail istnieje. Przy zajętym adresie
     * odpowiedź jest taka sama jak po założeniu konta (to samo przekierowanie i komunikat, podobny czas:
     * hash hasła, próba zapisu, wysyłka e-maila), a właściciel adresu dostaje wiadomość o próbie
     * rejestracji. Zajęta nazwa użytkownika jest zgłaszana wprost, bo nazwy są publiczne (profile,
     * autorzy spotów). Nazwa jest sprawdzana przed zapisem, więc ten komunikat nie zależy od e-maila.
     */
    public function register(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/explore');
        }

        $errors = [];
        // Po błędzie formularz zachowuje nazwę i e-mail (hasła celowo nie są odsyłane).
        $submitted = ['username' => '', 'email' => ''];
        if ($this->isPost()) {
            $submitted = ['username' => $this->postString('username'), 'email' => $this->postString('email')];
            [$status, $errors] = $this->attemptRegistration($submitted['username'], $submitted['email']);
            http_response_code($status);
        }

        $this->render('register', [
            'pageTitle' => $this->text('auth.register_page_title'),
            'errors' => $errors,
            'submitted' => $submitted,
            'featuredSpot' => $this->spots->findFeaturedSpot(),
        ]);
    }

    /** Adres powrotu po zalogowaniu z linku (GET) albo ukrytego pola formularza (POST). Niebezpieczny jest pomijany. */
    private function safeNextPath(): ?string
    {
        $next = $this->isPost() ? ($_POST['next'] ?? null) : ($_GET['next'] ?? null);

        return LoginRedirect::isSafe($next) ? $next : null;
    }

    /**
     * Sprawdza formularz logowania i loguje użytkownika. Udane logowanie kończy się przekierowaniem,
     * więc metoda zwraca tylko nieudaną próbę: kod HTTP i błędy formularza.
     *
     * Po kilku nieudanych próbach (LoginThrottle) logowanie jest czasowo blokowane: odpowiedź 429
     * z nagłówkiem Retry-After, bez sprawdzania hasła.
     *
     * @return array{0: int, 1: array<string, string>}
     */
    private function attemptLogin(string $email, string $password, ?string $next): array
    {
        if (!$this->hasValidCsrfToken()) {
            return [403, ['_form' => $this->text(self::CSRF_ERROR)]];
        }
        if (mb_strlen($email) > self::MAX_IDENTIFIER_LENGTH || mb_strlen($password) > self::MAX_LOGIN_PASSWORD_LENGTH) {
            return [400, ['_form' => $this->text('auth.login_input_too_long', [
                'max_identifier' => self::MAX_IDENTIFIER_LENGTH,
                'max_password' => self::MAX_LOGIN_PASSWORD_LENGTH,
            ])]];
        }

        $ipAddress = $this->clientIpAddress();
        $retryAfter = $this->loginThrottle->secondsUntilAllowed($email, $ipAddress);
        if ($retryAfter !== null) {
            return $this->loginBlocked($retryAfter);
        }

        $userId = $this->authenticator->authenticate($email, $password);
        if ($userId === null) {
            // Wspólny komunikat dla nieznanego konta i złego hasła, żeby nie zdradzać, czy konto istnieje.
            $this->loginThrottle->recordFailure($email, $ipAddress);

            return [401, ['credentials' => $this->text('auth.invalid_credentials')]];
        }

        $this->loginThrottle->recordSuccess($email, $ipAddress);
        $this->session->login($userId);
        $this->redirect($next ?? LoginRedirect::DEFAULT_TARGET);
    }

    /**
     * Odpowiedź 429 dla zablokowanego logowania: nagłówek Retry-After w sekundach i komunikat w minutach.
     *
     * @return array{0: int, 1: array<string, string>}
     */
    private function loginBlocked(int $retryAfter): array
    {
        header('Retry-After: ' . $retryAfter);
        $minutes = (int) ceil($retryAfter / 60);

        return [429, ['_form' => $this->text('auth.login_blocked', ['minutes' => $minutes])]];
    }

    /**
     * Sprawdza formularz rejestracji i zakłada konto. Udana rejestracja kończy się przekierowaniem,
     * więc metoda zwraca tylko nieudaną próbę: kod HTTP i błędy formularza.
     *
     * @return array{0: int, 1: array<string, string>}
     */
    private function attemptRegistration(string $name, string $email): array
    {
        if (!$this->hasValidCsrfToken()) {
            return [403, ['_form' => $this->text(self::CSRF_ERROR)]];
        }

        $password = $this->postPassword('password');
        $errors = $this->registrationErrors($name, $email, $password, $this->postPassword('password_repeat'));
        if ($errors === [] && $this->users->isNameTaken($name)) {
            $errors['username'] = $this->text(self::USERNAME_TAKEN);
        }
        if ($errors === [] && !$this->createAccount($name, $email, $password)) {
            // Ktoś zajął nazwę między sprawdzeniem a zapisem.
            $errors['username'] = $this->text(self::USERNAME_TAKEN);
        }

        return [400, $errors];
    }

    /**
     * Błędy pól formularza rejestracji (pole => komunikat). Długości liczone w znakach (mb_strlen),
     * tak jak atrybuty maxlength i minlength w formularzu; poprawność UTF-8 sprawdził wcześniej RequestGuard.
     *
     * @return array<string, string>
     */
    private function registrationErrors(string $name, string $email, string $password, string $passwordRepeat): array
    {
        $errors = [];
        if ($name === '' || mb_strlen($name) > self::MAX_NAME_LENGTH) {
            $errors['username'] = $this->text('validation.username_length', ['max' => self::MAX_NAME_LENGTH]);
        }
        if (mb_strlen($email) > self::MAX_EMAIL_LENGTH) {
            $errors['email'] = $this->text('validation.email_too_long', ['max' => self::MAX_EMAIL_LENGTH]);
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = $this->text('validation.email_invalid', ['max' => self::MAX_EMAIL_LENGTH]);
        }
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors['password'] = $this->text('validation.password_too_short', ['min' => self::MIN_PASSWORD_LENGTH]);
        } elseif (strlen($password) > self::MAX_PASSWORD_BYTES) {
            $errors['password'] = $this->text('validation.password_too_long', ['max' => self::MAX_PASSWORD_BYTES]);
        }
        if ($password !== $passwordRepeat) {
            $errors['password_repeat'] = $this->text('validation.passwords_mismatch');
        }
        // Atrybut required w formularzu można pominąć (np. wysyłając żądanie z pominięciem przeglądarki).
        if (!isset($_POST['terms'])) {
            $errors['terms'] = $this->text('validation.terms_required');
        }

        return $errors;
    }

    /**
     * Zakłada konto i przekierowuje do logowania z informacją o wysłanej wiadomości. Gdy konto z tym
     * adresem już istnieje, odpowiedź jest taka sama, a wiadomość o próbie rejestracji dostaje właściciel adresu.
     *
     * @return false Gdy nazwę zajęto między sprawdzeniem a zapisem (w pozostałych przypadkach metoda przekierowuje)
     */
    private function createAccount(string $name, string $email, string $password): bool
    {
        $passwordHash = $this->authenticator->hashPassword($password);
        try {
            $this->users->create($name, $email, $passwordHash);
            $sendMail = fn () => $this->mailer->sendWelcomeEmail($email, $name);
        } catch (EmailAlreadyRegisteredException) {
            $sendMail = fn () => $this->mailer->sendAccountExistsEmail($email);
        } catch (UsernameTakenException) {
            return false;
        }

        $this->redirect('/login?registered=1&mail=' . $this->sendRegistrationMail($sendMail));
    }

    /**
     * Wysyła wiadomość po rejestracji. Błąd serwera pocztowego trafia do logu, a użytkownik
     * dostaje komunikat, że wiadomości nie udało się wysłać.
     *
     * @param callable(): void $send
     * @return 'sent'|'failed'
     */
    private function sendRegistrationMail(callable $send): string
    {
        try {
            $send();

            return 'sent';
        } catch (RuntimeException $exception) {
            error_log('[SpotScout] Wiadomość po rejestracji nie została wysłana: ' . $exception->getMessage());

            return 'failed';
        }
    }

    /** Hasło z formularza bez przycinania: spacje na początku i na końcu są częścią hasła. */
    private function postPassword(string $field): string
    {
        $value = $_POST[$field] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * Adres IP klienta do limitu prób logowania. W Dockerze nginx przekazuje adres połączenia
     * (REMOTE_ADDR). Za dodatkowym serwerem proxy trzeba w nginx ustawić moduł real_ip.
     */
    private function clientIpAddress(): string
    {
        $address = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($address) && filter_var($address, FILTER_VALIDATE_IP) !== false ? $address : '0.0.0.0';
    }

    /**
     * Wylogowanie. Zalogowany użytkownik musi przesłać token CSRF, więc obca strona nie wyloguje go po cichu.
     *
     * Gdy nikt nie jest zalogowany (sesja wygasła, drugie kliknięcie, stara karta po wylogowaniu w innej),
     * nie ma czego wylogować: zamiast błędu 403 serwer przekierowuje do logowania, gdzie widać ewentualny
     * komunikat o wygaśnięciu sesji.
     */
    public function logout(): void
    {
        if ($this->currentUser() === null) {
            $this->redirect('/login');
        }

        $this->requireCsrfToken();
        $this->session->logout();
        // Przeglądarka usuwa zapamiętane odpowiedzi tej witryny (jeśli obsługuje nagłówek, także strony
        // trzymane dla przycisku Wstecz). Bez "cookies" i "storage": ciasteczko sesji wygasza logout(),
        // a usunięcie wszystkich danych skasowałoby też zapisany motyw i ciasteczka innych aplikacji na tym hoście.
        header('Clear-Site-Data: "cache"');
        // Komunikat w adresie, a nie w sesji: odpowiedź wylogowania nie ustawia nowego ciasteczka sesji.
        $this->redirect('/login?logged_out=1');
    }
}
