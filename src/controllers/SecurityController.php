<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\EmailAlreadyRegisteredException;
use App\Exception\UsernameTakenException;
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

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Authenticator $authenticator,
        private readonly LoginThrottle $loginThrottle,
        private readonly MailerInterface $mailer,
        private readonly SpotRepositoryInterface $spots,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    /**
     * Formularz logowania i jego obsługa.
     *
     * Po udanym logowaniu przekierowuje na stronę z parametru `next` (np. tę, która wymagała
     * zalogowania), jeśli jest to bezpieczna ścieżka tej aplikacji, a w pozostałych przypadkach na Explore.
     *
     * Po kilku nieudanych próbach (LoginThrottle) logowanie jest czasowo blokowane: odpowiedź 429
     * z nagłówkiem Retry-After, bez sprawdzania hasła.
     */
    public function login(): void
    {
        // Adres powrotu: z linku (GET) albo z ukrytego pola formularza (POST); niebezpieczny jest pomijany.
        $next = $this->isPost() ? ($_POST['next'] ?? null) : ($_GET['next'] ?? null);
        $next = LoginRedirect::isSafe($next) ? $next : null;

        if ($this->currentUser() !== null) {
            $this->redirect($next ?? LoginRedirect::DEFAULT_TARGET);
        }

        $errors = [];
        $status = null;

        if ($this->isPost()) {
            $token = $this->submittedCsrfToken();
            $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $ipAddress = $this->clientIpAddress();

            if (!$this->isCsrfTokenValid($token)) {
                $status = 403;
                $errors['_form'] = 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. Spróbuj ponownie.';
            } elseif (mb_strlen($email) > self::MAX_IDENTIFIER_LENGTH || mb_strlen($password) > self::MAX_LOGIN_PASSWORD_LENGTH) {
                $status = 400;
                $errors['_form'] = 'Nazwa użytkownika lub e-mail może mieć najwyżej 255 znaków, a hasło 4096 znaków.';
            } elseif (($retryAfter = $this->loginThrottle->secondsUntilAllowed($email, $ipAddress)) !== null) {
                $status = 429;
                header('Retry-After: ' . $retryAfter);
                $errors['_form'] = sprintf('Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za %d min.', (int) ceil($retryAfter / 60));
            } else {
                $userId = $this->authenticator->authenticate($email, $password);

                // Wspólny komunikat dla nieznanego konta i złego hasła, żeby nie zdradzać, czy konto istnieje.
                if ($userId === null) {
                    $this->loginThrottle->recordFailure($email, $ipAddress);
                    $status = 401;
                    $errors['credentials'] = 'Nieprawidłowa nazwa użytkownika, adres e-mail lub hasło.';
                } else {
                    $this->loginThrottle->recordSuccess($email, $ipAddress);
                    $this->session->login($userId);
                    $this->redirect($next ?? LoginRedirect::DEFAULT_TARGET);
                }
            }
        }

        if ($status !== null) {
            http_response_code($status);
        }

        $mailStatus = $_GET['mail'] ?? null;
        $this->render('login', [
            'pageTitle' => 'Log In | SpotScout',
            'pageLang' => 'en',
            'errors' => $errors,
            'submitted' => ['email' => $email ?? ''],
            'next' => $next,
            'sessionExpiredNotice' => $this->session->pullExpiredNotice(),
            'loggedOut' => ($_GET['logged_out'] ?? null) === '1',
            'csrfToken' => $this->csrfToken(),
            'featuredSpot' => $this->spots->findFeaturedSpot(),
            'registrationMailStatus' => ($_GET['registered'] ?? null) === '1' && in_array($mailStatus, ['sent', 'failed'], true)
                ? $mailStatus
                : null,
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
        $csrfError = false;

        if ($this->isPost()) {
            $token = $this->submittedCsrfToken();
            $name = trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
            $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $passwordRepeat = is_string($_POST['password_repeat'] ?? null) ? $_POST['password_repeat'] : '';

            if (!$this->isCsrfTokenValid($token)) {
                $csrfError = true;
                $errors['_form'] = 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. Spróbuj ponownie.';
            } else {
                // Długości liczone w znakach (mb_strlen), tak jak atrybuty maxlength/minlength w formularzu.
                // Poprawność UTF-8 sprawdził wcześniej RequestGuard.
                if ($name === '' || mb_strlen($name) > 100) {
                    $errors['username'] = 'Nazwa musi mieć od 1 do 100 znaków.';
                }
                if (mb_strlen($email) > 100) {
                    $errors['email'] = 'Adres e-mail nie może przekraczać 100 znaków.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors['email'] = 'Podaj prawidłowy adres e-mail (maksymalnie 100 znaków).';
                }
                if (mb_strlen($password) < 8) {
                    $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
                } elseif (strlen($password) > self::MAX_PASSWORD_BYTES) {
                    $errors['password'] = 'Hasło może mieć najwyżej 72 bajty (litery spoza alfabetu łacińskiego, np. ą, ł, zajmują po 2).';
                }
                if ($password !== $passwordRepeat) {
                    $errors['password_repeat'] = 'Podane hasła nie są zgodne.';
                }
                // Atrybut required w formularzu można pominąć (np. wysyłając żądanie z pominięciem przeglądarki).
                if (!isset($_POST['terms'])) {
                    $errors['terms'] = 'Zaakceptuj zasady społeczności i regulamin.';
                }

                if ($errors === [] && $this->users->isNameTaken($name)) {
                    $errors['username'] = 'Ta nazwa użytkownika jest już zajęta.';
                }

                if ($errors === []) {
                    $passwordHash = $this->authenticator->hashPassword($password);
                    try {
                        $this->users->create($name, $email, $passwordHash);
                        $mailStatus = $this->sendRegistrationMail(fn () => $this->mailer->sendWelcomeEmail($email, $name));
                        $this->redirect('/login?registered=1&mail=' . $mailStatus);
                    } catch (EmailAlreadyRegisteredException) {
                        // Konto z tym adresem już istnieje: ta sama odpowiedź co po rejestracji,
                        // a informacja o próbie trafia tylko do skrzynki właściciela adresu.
                        $mailStatus = $this->sendRegistrationMail(fn () => $this->mailer->sendAccountExistsEmail($email));
                        $this->redirect('/login?registered=1&mail=' . $mailStatus);
                    } catch (UsernameTakenException) {
                        // Ktoś zajął nazwę między sprawdzeniem a zapisem.
                        $errors['username'] = 'Ta nazwa użytkownika jest już zajęta.';
                    }
                }
            }
        }

        if ($errors !== []) {
            http_response_code($csrfError ? 403 : 400);
        }

        $this->render('register', [
            'pageTitle' => 'Join SpotScout | Create an Account',
            'pageLang' => 'en',
            'errors' => $errors,
            // Po błędzie formularz zachowuje nazwę i e-mail (hasła celowo nie są odsyłane).
            'submitted' => ['username' => $name ?? '', 'email' => $email ?? ''],
            'csrfToken' => $this->csrfToken(),
            'featuredSpot' => $this->spots->findFeaturedSpot(),
        ]);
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
            error_log($exception->getMessage());

            return 'failed';
        }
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
