<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\EmailAlreadyRegisteredException;
use App\Exception\UsernameTakenException;
use App\Repository\SpotRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\Authenticator;
use App\Service\LoginRedirect;
use App\Service\MailerInterface;
use App\Service\UserSession;
use RuntimeException;

/**
 * Kontroler odpowiedzialny za uwierzytelnianie:
 * logowanie, rejestrację i wylogowanie użytkownika.
 */
final class SecurityController extends AppController
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Authenticator $authenticator,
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
        $csrfError = false;

        if ($this->isPost()) {
            $token = $this->submittedCsrfToken();
            $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

            if (!$this->isCsrfTokenValid($token)) {
                $csrfError = true;
                $errors['_form'] = 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy. Spróbuj ponownie.';
            } else {
                $userId = $this->authenticator->authenticate($email, $password);

                // Wspólny komunikat dla nieznanego konta i złego hasła, żeby nie zdradzać, czy konto istnieje.
                if ($userId === null) {
                    $errors['credentials'] = 'Nieprawidłowa nazwa użytkownika, adres e-mail lub hasło.';
                } else {
                    $this->session->login($userId);
                    $this->redirect($next ?? LoginRedirect::DEFAULT_TARGET);
                }
            }
        }

        if ($errors !== []) {
            http_response_code($csrfError ? 403 : 401);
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
     * Wyświetla formularz rejestracji nowego konta.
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
                }
                if ($password !== $passwordRepeat) {
                    $errors['password_repeat'] = 'Podane hasła nie są zgodne.';
                }
                // Atrybut required w formularzu można pominąć (np. wysyłając żądanie z pominięciem przeglądarki).
                if (!isset($_POST['terms'])) {
                    $errors['terms'] = 'Zaakceptuj zasady społeczności i regulamin.';
                }

                if ($errors === []) {
                    try {
                        $this->users->create($name, $email, $this->authenticator->hashPassword($password));
                        try {
                            $this->mailer->sendWelcomeEmail($email, $name);
                            $this->redirect('/login?registered=1&mail=sent');
                        } catch (RuntimeException $exception) {
                            error_log($exception->getMessage());
                            $this->redirect('/login?registered=1&mail=failed');
                        }
                    } catch (EmailAlreadyRegisteredException) {
                        $errors['email'] = 'Konto z tym adresem e-mail już istnieje.';
                    } catch (UsernameTakenException) {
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
