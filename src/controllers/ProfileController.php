<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\SpotRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\ImageStorageInterface;
use App\Service\UserSession;
use RuntimeException;

/** Profil zalogowanego użytkownika (opis, awatar, spoty, zakładki) i profile publiczne. */
final class ProfileController extends AppController
{
    private const FLASH_ERRORS = 'profile_errors';

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly SpotRepositoryInterface $spots,
        private readonly ImageStorageInterface $images,
        UserSession $session,
        array $sharedViewData,
    ) {
        parent::__construct($session, $sharedViewData);
    }

    public function index(): void
    {
        $user = $this->requireLogin();
        $errors = $this->session->pullFlash(self::FLASH_ERRORS);

        $this->renderProfile($user, is_array($errors) ? $errors : []);
    }

    public function publicProfile(int $id): void
    {
        if ($this->currentUser()?->getId() === $id) {
            $this->redirect('/profile');
        }

        $user = $this->users->findById($id) ?? $this->abort(404, 'Użytkownik o tym identyfikatorze nie istnieje.');

        $this->render('public-profile', [
            'pageTitle' => $user->getName() . ' | Profil SpotScout',
            'user' => $user,
            'spots' => $this->spots->findApprovedByUserId($id),
        ]);
    }

    public function updateBio(): void
    {
        $user = $this->requireLogin();
        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            $this->session->flash(self::FLASH_ERRORS, ['Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy.']);
            $this->redirect('/profile');
        }

        $bio = trim(is_string($_POST['bio'] ?? null) ? $_POST['bio'] : '');
        if (mb_strlen($bio) > 500) {
            $this->session->flash(self::FLASH_ERRORS, ['Opis może mieć maksymalnie 500 znaków.']);
            $this->redirect('/profile');
        }

        $this->users->updateBio($user->getId(), $bio === '' ? null : $bio);
        $this->redirect('/profile?bio=updated');
    }

    public function uploadAvatar(): void
    {
        $user = $this->requireLogin();
        $errors = [];
        if (!$this->isCsrfTokenValid($this->submittedCsrfToken())) {
            http_response_code(403);
            $errors[] = 'Formularz wygasł lub token bezpieczeństwa jest nieprawidłowy.';
        } else {
            try {
                $avatarPath = $this->images->storeAvatar($_FILES['avatar'] ?? null);
            } catch (RuntimeException $exception) {
                // Nieprawidłowy plik (typ, rozmiar, treść) to błąd danych od klienta.
                http_response_code(400);
                $errors[] = $exception->getMessage();
            }
        }

        if ($errors === []) {
            $this->users->updateAvatar($user->getId(), $avatarPath);
            $this->redirect('/profile?avatar=updated');
        }
        $this->renderProfile($user, $errors);
    }

    /** @param array<int, string> $errors */
    private function renderProfile(User $user, array $errors): void
    {
        $this->render('profile', [
            'pageTitle' => $user->getName() . ' | SpotScout',
            'user' => $user,
            'spots' => $this->spots->findByUserId($user->getId()),
            'bookmarkedSpots' => $this->spots->findBookmarkedByUserId($user->getId()),
            'errors' => $errors,
            'avatarUpdated' => ($_GET['avatar'] ?? null) === 'updated',
            'bioUpdated' => ($_GET['bio'] ?? null) === 'updated',
            'spotPending' => ($_GET['spot'] ?? null) === 'pending',
        ]);
    }
}
